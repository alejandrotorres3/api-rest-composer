-- =====================================================================
-- Proyecto 6: Sistema de gestión de una lavandería industrial (Grupo 6)
-- Base de datos UNIDA de los 5 módulos: lavanderia_bd
--   Módulo 1: Seguridad, Auth JWT y Datos Maestros (Viviana Carazo)
--   Módulo 2: Recolección, Boleta Digital y Firma (Melany Murillo)
--   Módulo 3: Lotes de Lavado y Control de Producción (Maria Rosaura Escobar)
--   Módulo 4: Rutas, Entregas y Conciliación (Maria Hilda Perez)
--   Módulo 5: Reclamos, Facturación, Portal y KPIs (Alejandro Torres)
--
-- Importar en phpMyAdmin: pestaña Importar -> elegir este archivo -> Importar.
-- OJO: borra la base lavanderia_bd si ya existe y la crea de nuevo
-- (asi no quedan tablas viejas con otra estructura).
--
-- Borrado lógico (regla 6): los DELETE no borran. En catálogos y maestros
-- ponen activo = 0; en facturas y reclamos cambian el estado a Anulada/Anulado.
--
-- Orden del archivo:
--   Parte 1: tablas (ordenadas por dependencias)
--   Parte 2: datos de prueba
--   Parte 3: procedimientos almacenados
-- =====================================================================

SET NAMES utf8mb4; -- para que los acentos (Sábana, Dañada) se guarden bien
DROP DATABASE IF EXISTS lavanderia_bd;
CREATE DATABASE lavanderia_bd CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE lavanderia_bd;

-- =====================================================================
-- PARTE 1: TABLAS
-- =====================================================================

-- ---------------------------------------------------------------------
-- MÓDULO 1: Seguridad y datos maestros
-- ---------------------------------------------------------------------

-- Catálogo de los roles del sistema
CREATE TABLE roles (
    rol_id       INT          NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(40)  NOT NULL,
    descripcion  VARCHAR(150) NULL,
    PRIMARY KEY (rol_id),
    UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB;

-- Clientes: hoteles, restaurantes y balnearios (versión de Viviana: RTN único y campos obligatorios)
CREATE TABLE clientes (
    cliente_id    INT          NOT NULL AUTO_INCREMENT,
    nombre        VARCHAR(100) NOT NULL,
    tipo_cliente  VARCHAR(20)  NOT NULL,   -- Hotel, Restaurante o Balneario
    rtn           VARCHAR(20)  NOT NULL,
    direccion     VARCHAR(200) NOT NULL,
    zona          VARCHAR(50)  NOT NULL,
    telefono      VARCHAR(20)  NOT NULL,
    correo        VARCHAR(100) NOT NULL,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (cliente_id),
    UNIQUE KEY uq_clientes_rtn (rtn)
) ENGINE=InnoDB;

-- Usuarios que entran al sistema (va después de clientes por la FK cliente_id)
CREATE TABLE usuarios (
    usuario_id         INT          NOT NULL AUTO_INCREMENT,
    rol_id             INT          NOT NULL,
    cliente_id         INT          NULL,     -- solo si el usuario es de tipo cliente
    nombre_usuario     VARCHAR(50)  NOT NULL,
    nombre_completo    VARCHAR(100) NOT NULL,
    correo             VARCHAR(100) NOT NULL,
    contrasena_hash    VARCHAR(255) NOT NULL,
    activo             TINYINT(1)   NOT NULL DEFAULT 1,
    intentos_fallidos  INT          NOT NULL DEFAULT 0,
    fecha_creacion     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id),
    UNIQUE KEY uq_usuarios_nombre_usuario (nombre_usuario),
    CONSTRAINT fk_usuarios_roles    FOREIGN KEY (rol_id)     REFERENCES roles (rol_id),
    CONSTRAINT fk_usuarios_clientes FOREIGN KEY (cliente_id) REFERENCES clientes (cliente_id)
) ENGINE=InnoDB;

-- Bitácora de acciones (la usa el Módulo 2 para firmas, anulaciones y rechazos)
CREATE TABLE bitacora (
    bitacora_id     INT          NOT NULL AUTO_INCREMENT,
    usuario_id      INT          NULL,
    accion          VARCHAR(100) NOT NULL,
    tabla_afectada  VARCHAR(50)  NULL,
    fecha_hora      DATETIME     NOT NULL,
    PRIMARY KEY (bitacora_id),
    CONSTRAINT fk_bitacora_usuarios FOREIGN KEY (usuario_id) REFERENCES usuarios (usuario_id)
) ENGINE=InnoDB;

-- Catálogo de prendas
CREATE TABLE tipos_prenda (
    tipo_prenda_id    INT           NOT NULL AUTO_INCREMENT,
    nombre            VARCHAR(50)   NOT NULL,
    peso_promedio_kg  DECIMAL(6,3)  NOT NULL,
    tratamiento       VARCHAR(100)  NULL,
    tarifa_especial   DECIMAL(10,2) NULL,     -- tarifa especial por pieza (opcional, pantalla P04)
    activo            TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (tipo_prenda_id),
    UNIQUE KEY uq_tipos_prenda_nombre (nombre)
) ENGINE=InnoDB;

-- Contratos de cada cliente
CREATE TABLE contratos (
    contrato_id             INT            NOT NULL AUTO_INCREMENT,
    cliente_id              INT            NOT NULL,
    tipo_tarifa             VARCHAR(15)    NOT NULL,   -- Por kilogramo o Por pieza
    tarifa_base             DECIMAL(10,2)  NOT NULL,
    frecuencia_recoleccion  VARCHAR(30)    NULL,
    horario_recoleccion     VARCHAR(30)    NULL,
    dias_credito            INT            NOT NULL DEFAULT 0,
    fecha_inicio            DATE           NOT NULL,
    fecha_fin               DATE           NULL,
    estado                  VARCHAR(15)    NOT NULL DEFAULT 'Activo', -- Activo, Vencido o Cancelado
    activo                  TINYINT(1)     NOT NULL DEFAULT 1,        -- 0 = eliminado (borrado lógico)
    PRIMARY KEY (contrato_id),
    CONSTRAINT fk_contratos_clientes FOREIGN KEY (cliente_id) REFERENCES clientes (cliente_id)
) ENGINE=InnoDB;

-- Tarifas por prenda de cada contrato (CU03)
-- El precio es por kilogramo o por pieza, según el tipo_tarifa del contrato
CREATE TABLE tarifas_prenda (
    tarifa_id        INT            NOT NULL AUTO_INCREMENT,
    contrato_id      INT            NOT NULL,
    tipo_prenda_id   INT            NOT NULL,
    precio           DECIMAL(10,2)  NOT NULL,
    activo           TINYINT(1)     NOT NULL DEFAULT 1,
    PRIMARY KEY (tarifa_id),
    UNIQUE KEY uq_tarifas_contrato_prenda (contrato_id, tipo_prenda_id),
    CONSTRAINT fk_tarifas_contratos FOREIGN KEY (contrato_id)    REFERENCES contratos (contrato_id),
    CONSTRAINT fk_tarifas_prendas   FOREIGN KEY (tipo_prenda_id) REFERENCES tipos_prenda (tipo_prenda_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MÓDULO 4 (parte 1): vehículos, conductores y rutas
-- Van antes del Módulo 2 porque la boleta de recolección usa paradas_ruta
-- ---------------------------------------------------------------------

CREATE TABLE vehiculos (
    vehiculo_id   INT           NOT NULL AUTO_INCREMENT,
    placa         VARCHAR(15)   NOT NULL,
    tipo          VARCHAR(30)   NOT NULL,
    capacidad_kg  DECIMAL(8,2)  NOT NULL,
    activo        TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (vehiculo_id),
    UNIQUE KEY uq_vehiculos_placa (placa)
) ENGINE=InnoDB;

CREATE TABLE conductores (
    conductor_id  INT          NOT NULL AUTO_INCREMENT,
    usuario_id    INT          NOT NULL,
    licencia      VARCHAR(20)  NULL,
    telefono      VARCHAR(20)  NULL,
    PRIMARY KEY (conductor_id),
    UNIQUE KEY uq_conductores_usuario (usuario_id),
    CONSTRAINT fk_conductores_usuarios FOREIGN KEY (usuario_id) REFERENCES usuarios (usuario_id)
) ENGINE=InnoDB;

CREATE TABLE rutas (
    ruta_id       INT          NOT NULL AUTO_INCREMENT,
    nombre_ruta   VARCHAR(30)  NOT NULL,
    fecha         DATE         NOT NULL,
    hora_inicio   TIME         NOT NULL,
    hora_fin      TIME         NOT NULL,
    zona          VARCHAR(50)  NOT NULL,
    vehiculo_id   INT          NOT NULL,
    conductor_id  INT          NOT NULL,
    estado        VARCHAR(15)  NOT NULL DEFAULT 'Planificada', -- Planificada, En curso o Finalizada
    PRIMARY KEY (ruta_id),
    UNIQUE KEY uq_rutas_nombre_fecha (nombre_ruta, fecha),
    KEY idx_rutas_fecha (fecha),
    CONSTRAINT fk_rutas_vehiculos   FOREIGN KEY (vehiculo_id)  REFERENCES vehiculos (vehiculo_id),
    CONSTRAINT fk_rutas_conductores FOREIGN KEY (conductor_id) REFERENCES conductores (conductor_id)
) ENGINE=InnoDB;

-- La FK de orden_id hacia ordenes_trabajo se agrega más abajo (ordenes_trabajo se crea después)
CREATE TABLE paradas_ruta (
    parada_id          INT           NOT NULL AUTO_INCREMENT,
    ruta_id            INT           NOT NULL,
    cliente_id         INT           NOT NULL,
    orden_id           INT           NULL,     -- solo en paradas de entrega
    orden_visita       INT           NOT NULL,
    tipo_parada        VARCHAR(15)   NOT NULL, -- Recolección o Entrega
    hora_estimada      TIME          NULL,
    hora_real          TIME          NULL,
    estado             VARCHAR(15)   NOT NULL DEFAULT 'Pendiente', -- Pendiente, Recolectada, Completada o No realizada
    motivo_no_entrega  VARCHAR(30)   NULL,
    observacion        VARCHAR(255)  NULL,
    PRIMARY KEY (parada_id),
    UNIQUE KEY uq_paradas_ruta_orden_visita (ruta_id, orden_visita),
    KEY idx_paradas_orden (orden_id),
    CONSTRAINT fk_paradas_rutas    FOREIGN KEY (ruta_id)    REFERENCES rutas (ruta_id),
    CONSTRAINT fk_paradas_clientes FOREIGN KEY (cliente_id) REFERENCES clientes (cliente_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MÓDULO 2: Recolección, boleta digital y firma
-- ---------------------------------------------------------------------

-- Boleta digital de recolección (estado VARCHAR(20) porque 'Pendiente de firma' no cabe en 15)
CREATE TABLE boletas_recoleccion (
    boleta_rec_id    INT            NOT NULL AUTO_INCREMENT,
    cliente_id       INT            NOT NULL,
    parada_id        INT            NULL,
    conductor_id     INT            NOT NULL,
    fecha_hora       DATETIME       NOT NULL,
    peso_total_kg    DECIMAL(8,2)   NOT NULL DEFAULT 0,
    total_piezas     INT            NOT NULL DEFAULT 0,
    observaciones    VARCHAR(255)   NULL,
    firma_cliente    MEDIUMBLOB     NULL,
    fecha_firma      DATETIME       NULL,
    nombre_firmante  VARCHAR(100)   NULL,
    firma_hash       CHAR(64)       NULL,
    estado           VARCHAR(20)    NOT NULL DEFAULT 'Pendiente de firma', -- Pendiente de firma, Firmada o Anulada
    PRIMARY KEY (boleta_rec_id),
    KEY idx_boletas_rec_estado (estado),
    CONSTRAINT fk_boletas_rec_clientes    FOREIGN KEY (cliente_id)   REFERENCES clientes (cliente_id),
    CONSTRAINT fk_boletas_rec_paradas     FOREIGN KEY (parada_id)    REFERENCES paradas_ruta (parada_id),
    CONSTRAINT fk_boletas_rec_conductores FOREIGN KEY (conductor_id) REFERENCES conductores (conductor_id)
) ENGINE=InnoDB;

-- Detalle de la boleta: una fila por tipo de prenda
CREATE TABLE detalle_recoleccion (
    detalle_rec_id  INT           NOT NULL AUTO_INCREMENT,
    boleta_rec_id   INT           NOT NULL,
    tipo_prenda_id  INT           NOT NULL,
    cantidad        INT           NOT NULL,
    peso_kg         DECIMAL(8,2)  NOT NULL,
    PRIMARY KEY (detalle_rec_id),
    UNIQUE KEY uq_detalle_rec_boleta_prenda (boleta_rec_id, tipo_prenda_id),
    CONSTRAINT fk_detalle_rec_boletas FOREIGN KEY (boleta_rec_id)  REFERENCES boletas_recoleccion (boleta_rec_id),
    CONSTRAINT fk_detalle_rec_prendas FOREIGN KEY (tipo_prenda_id) REFERENCES tipos_prenda (tipo_prenda_id)
) ENGINE=InnoDB;

-- Orden de trabajo: se crea cuando el cliente firma la boleta (regla 4.15.1)
-- La usan los módulos 2, 3, 4 y 5. Versión de Melany.
CREATE TABLE ordenes_trabajo (
    orden_id           INT          NOT NULL AUTO_INCREMENT,
    boleta_rec_id      INT          NOT NULL,
    fecha_creacion     DATETIME     NOT NULL,
    fecha_compromiso   DATE         NULL,
    prioridad          VARCHAR(10)  NOT NULL DEFAULT 'Normal',    -- Normal o Urgente
    estado             VARCHAR(20)  NOT NULL DEFAULT 'Pendiente', -- Pendiente, En proceso, Terminada o Entregada
    PRIMARY KEY (orden_id),
    UNIQUE KEY uq_ordenes_boleta (boleta_rec_id),
    CONSTRAINT fk_ordenes_boletas FOREIGN KEY (boleta_rec_id) REFERENCES boletas_recoleccion (boleta_rec_id)
) ENGINE=InnoDB;

-- Ahora que existe ordenes_trabajo agregamos la FK de las paradas de entrega
ALTER TABLE paradas_ruta
    ADD CONSTRAINT fk_paradas_ordenes FOREIGN KEY (orden_id) REFERENCES ordenes_trabajo (orden_id);

-- ---------------------------------------------------------------------
-- MÓDULO 3: Lotes de lavado y control de producción
-- (columnas renombradas a maquina_id, lote_id, etapa_id como el resto del proyecto)
-- ---------------------------------------------------------------------

CREATE TABLE maquinas (
    maquina_id      INT            NOT NULL AUTO_INCREMENT,
    codigo_maquina  VARCHAR(30)    NOT NULL,
    nombre          VARCHAR(100)   NOT NULL,
    capacidad_kg    DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    estado          VARCHAR(30)    NOT NULL DEFAULT 'disponible', -- disponible, en_uso o en_mantenimiento
    horas_uso          DECIMAL(10,2) NOT NULL DEFAULT 0.00,   -- horas trabajadas desde el ultimo mantenimiento
    limite_horas_mant  DECIMAL(10,2) NOT NULL DEFAULT 200.00, -- al llegar a este limite pasa a mantenimiento (regla 4)
    PRIMARY KEY (maquina_id),
    UNIQUE KEY uq_maquinas_codigo (codigo_maquina)
) ENGINE=InnoDB;

-- Mantenimientos de las maquinas (diccionario de datos, Modulo 5)
-- El DELETE no borra: pasa el estado a Cancelado
CREATE TABLE mantenimientos (
    mantenimiento_id      INT            NOT NULL AUTO_INCREMENT,
    maquina_id            INT            NOT NULL,
    tipo                  VARCHAR(15)    NOT NULL,                     -- Preventivo o Correctivo
    fecha_programada      DATE           NOT NULL,
    fecha_realizada       DATE           NULL,
    horas_uso_al_momento  DECIMAL(10,2)  NULL,
    descripcion           VARCHAR(255)   NOT NULL,
    responsable           VARCHAR(100)   NULL,
    estado                VARCHAR(15)    NOT NULL DEFAULT 'Programado', -- Programado, Realizado o Cancelado
    PRIMARY KEY (mantenimiento_id),
    KEY idx_mantenimientos_maquina (maquina_id),
    CONSTRAINT fk_mantenimientos_maquinas FOREIGN KEY (maquina_id) REFERENCES maquinas (maquina_id)
) ENGINE=InnoDB;

CREATE TABLE lotes_lavado (
    lote_id              INT            NOT NULL AUTO_INCREMENT,
    codigo_lote          VARCHAR(30)    NOT NULL,
    maquina_id           INT            NOT NULL,
    estado               VARCHAR(30)    NOT NULL DEFAULT 'en_proceso', -- en_proceso o terminado
    consumo_agua_litros  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    consumo_energia_kwh  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    costo_insumos        DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    costo_total          DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    fecha_inicio         DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_fin            DATETIME       NULL,
    programa             VARCHAR(50)    NULL,   -- programa de lavado (pantalla P07)
    duracion_min         INT            NULL,   -- duracion del ciclo en minutos
    quimicos_cantidad    DECIMAL(10,2)  NULL,   -- cantidad de quimicos usados
    quimicos_unidad      VARCHAR(5)     NULL,   -- ml, l o g
    PRIMARY KEY (lote_id),
    UNIQUE KEY uq_lotes_codigo (codigo_lote),
    CONSTRAINT fk_lotes_maquinas FOREIGN KEY (maquina_id) REFERENCES maquinas (maquina_id)
) ENGINE=InnoDB;

-- Órdenes asignadas a cada lote (CU09)
CREATE TABLE detalle_lote_ordenes (
    detalle_lote_id   INT            NOT NULL AUTO_INCREMENT,
    lote_id           INT            NOT NULL,
    orden_id          INT            NOT NULL,
    peso_kg           DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    fecha_asignacion  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (detalle_lote_id),
    UNIQUE KEY uq_lote_orden (lote_id, orden_id),
    CONSTRAINT fk_det_lote_lotes   FOREIGN KEY (lote_id)  REFERENCES lotes_lavado (lote_id),
    CONSTRAINT fk_det_lote_ordenes FOREIGN KEY (orden_id) REFERENCES ordenes_trabajo (orden_id)
) ENGINE=InnoDB;

-- Etapas de producción y reprocesos de cada lote (CU11)
CREATE TABLE etapas_produccion (
    etapa_id          INT           NOT NULL AUTO_INCREMENT,
    lote_id           INT           NOT NULL,
    nombre_etapa      VARCHAR(60)   NOT NULL,
    estado            VARCHAR(30)   NOT NULL DEFAULT 'pendiente', -- pendiente, en_proceso, completada o reproceso
    es_reproceso      BOOLEAN       NOT NULL DEFAULT 0,
    motivo_reproceso  VARCHAR(255)  NULL,
    fecha_registro    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    activo            TINYINT(1)    NOT NULL DEFAULT 1, -- 0 = eliminada (borrado lógico)
    operador_id       INT           NULL,     -- usuario de planta responsable (pantalla P08)
    hora_inicio       DATETIME      NULL,     -- se llena sola al iniciar la etapa
    hora_fin          DATETIME      NULL,     -- se llena sola al finalizar la etapa
    PRIMARY KEY (etapa_id),
    CONSTRAINT fk_etapas_lotes     FOREIGN KEY (lote_id)     REFERENCES lotes_lavado (lote_id),
    CONSTRAINT fk_etapas_operador  FOREIGN KEY (operador_id) REFERENCES usuarios (usuario_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MÓDULO 4 (parte 2): entregas y conciliación
-- ---------------------------------------------------------------------

-- Boleta de entrega (versión de Maria Hilda: parada y conductor obligatorios)
CREATE TABLE boletas_entrega (
    boleta_ent_id  INT          NOT NULL AUTO_INCREMENT,
    orden_id       INT          NOT NULL,
    parada_id      INT          NOT NULL,
    conductor_id   INT          NOT NULL,
    fecha_hora     DATETIME     NOT NULL,
    total_piezas   INT          NOT NULL DEFAULT 0,
    firma_cliente  BLOB         NULL,
    estado         VARCHAR(15)  NOT NULL DEFAULT 'Emitida', -- Emitida, Firmada o Anulada
    PRIMARY KEY (boleta_ent_id),
    KEY idx_boletas_entrega_orden (orden_id),
    CONSTRAINT fk_boletas_entrega_ordenes     FOREIGN KEY (orden_id)     REFERENCES ordenes_trabajo (orden_id),
    CONSTRAINT fk_boletas_entrega_paradas     FOREIGN KEY (parada_id)    REFERENCES paradas_ruta (parada_id),
    CONSTRAINT fk_boletas_entrega_conductores FOREIGN KEY (conductor_id) REFERENCES conductores (conductor_id)
) ENGINE=InnoDB;

CREATE TABLE detalle_entrega (
    detalle_ent_id  INT  NOT NULL AUTO_INCREMENT,
    boleta_ent_id   INT  NOT NULL,
    tipo_prenda_id  INT  NOT NULL,
    cantidad        INT  NOT NULL,
    PRIMARY KEY (detalle_ent_id),
    UNIQUE KEY uq_detalle_entrega_tipo (boleta_ent_id, tipo_prenda_id),
    CONSTRAINT fk_detalle_entrega_boletas FOREIGN KEY (boleta_ent_id)  REFERENCES boletas_entrega (boleta_ent_id),
    CONSTRAINT fk_detalle_entrega_tipos   FOREIGN KEY (tipo_prenda_id) REFERENCES tipos_prenda (tipo_prenda_id)
) ENGINE=InnoDB;

-- Conciliación: piezas recibidas contra piezas entregadas (CU14)
CREATE TABLE conciliaciones (
    conciliacion_id  INT          NOT NULL AUTO_INCREMENT,
    orden_id         INT          NOT NULL,
    tipo_prenda_id   INT          NOT NULL,
    cant_recibida    INT          NOT NULL,
    cant_entregada   INT          NOT NULL,
    diferencia       INT          NOT NULL,
    fecha            DATETIME     NOT NULL,
    estado           VARCHAR(15)  NOT NULL, -- Conciliado o Diferencia
    PRIMARY KEY (conciliacion_id),
    UNIQUE KEY uq_conciliaciones_orden_tipo (orden_id, tipo_prenda_id),
    CONSTRAINT fk_conciliaciones_ordenes FOREIGN KEY (orden_id)       REFERENCES ordenes_trabajo (orden_id),
    CONSTRAINT fk_conciliaciones_tipos   FOREIGN KEY (tipo_prenda_id) REFERENCES tipos_prenda (tipo_prenda_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MÓDULO 5: Reclamos y facturación
-- ---------------------------------------------------------------------

-- Liquidación mensual por cliente
CREATE TABLE facturas (
    factura_id          INT            NOT NULL AUTO_INCREMENT,
    cliente_id          INT            NOT NULL,
    contrato_id         INT            NOT NULL,
    periodo_mes         INT            NOT NULL,
    periodo_anio        INT            NOT NULL,
    subtotal            DECIMAL(12,2)  NOT NULL DEFAULT 0,
    descuento_reclamos  DECIMAL(12,2)  NOT NULL DEFAULT 0,
    impuesto            DECIMAL(12,2)  NOT NULL DEFAULT 0,
    total               DECIMAL(12,2)  NOT NULL DEFAULT 0,
    fecha_emision       DATE           NOT NULL,
    fecha_vencimiento   DATE           NULL,
    estado              VARCHAR(15)    NOT NULL DEFAULT 'Emitida',  -- Emitida, Pagada, Vencida o Anulada
    -- columna calculada: vale 1 si la factura no esta anulada y NULL si esta anulada.
    -- Asi el UNIQUE no deja dos facturas del mismo periodo, pero si se puede volver a emitir una anulada.
    periodo_activo      TINYINT(1)     AS (IF(estado = 'Anulada', NULL, 1)) PERSISTENT,
    PRIMARY KEY (factura_id),
    UNIQUE KEY uq_facturas_periodo (cliente_id, periodo_mes, periodo_anio, periodo_activo),
    CONSTRAINT fk_facturas_clientes  FOREIGN KEY (cliente_id)  REFERENCES clientes (cliente_id),
    CONSTRAINT fk_facturas_contratos FOREIGN KEY (contrato_id) REFERENCES contratos (contrato_id)
) ENGINE=InnoDB;

-- Lo que se cobra en cada factura
CREATE TABLE detalle_factura (
    detalle_fac_id   INT            NOT NULL AUTO_INCREMENT,
    factura_id       INT            NOT NULL,
    boleta_ent_id    INT            NOT NULL,
    tipo_prenda_id   INT            NOT NULL,
    cantidad         INT            NOT NULL,
    peso_kg          DECIMAL(8,2)   NOT NULL,
    tarifa_aplicada  DECIMAL(10,2)  NOT NULL,
    monto            DECIMAL(12,2)  NOT NULL,
    activo           TINYINT(1)     NOT NULL DEFAULT 1, -- 0 = eliminado (borrado lógico)
    PRIMARY KEY (detalle_fac_id),
    CONSTRAINT fk_detalle_fac_facturas FOREIGN KEY (factura_id)     REFERENCES facturas (factura_id),
    CONSTRAINT fk_detalle_fac_boletas  FOREIGN KEY (boleta_ent_id)  REFERENCES boletas_entrega (boleta_ent_id),
    CONSTRAINT fk_detalle_fac_prendas  FOREIGN KEY (tipo_prenda_id) REFERENCES tipos_prenda (tipo_prenda_id)
) ENGINE=InnoDB;

-- Reclamos de los clientes con evidencia
CREATE TABLE reclamos (
    reclamo_id          INT            NOT NULL AUTO_INCREMENT,
    cliente_id          INT            NOT NULL,
    boleta_ent_id       INT            NULL,      -- puede quedar nula si el reclamo es antes de la entrega
    orden_id            INT            NOT NULL,
    tipo_prenda_id      INT            NOT NULL,
    tipo_reclamo        VARCHAR(20)    NOT NULL,  -- Dañada, Manchada o Perdida
    cantidad            INT            NOT NULL,
    descripcion         VARCHAR(255)   NOT NULL,
    evidencia           VARCHAR(255)   NULL,      -- 'Sin evidencia' si no se adjunta
    fecha_registro      DATETIME       NOT NULL,
    resolucion          VARCHAR(255)   NULL,
    fecha_resolucion    DATETIME       NULL,
    monto_compensacion  DECIMAL(10,2)  NOT NULL DEFAULT 0,
    factura_id          INT            NULL,      -- factura donde se aplicó el descuento
    estado              VARCHAR(15)    NOT NULL DEFAULT 'Abierto',  -- Abierto, En revisión, Cerrado o Anulado
    PRIMARY KEY (reclamo_id),
    CONSTRAINT fk_reclamos_clientes FOREIGN KEY (cliente_id)     REFERENCES clientes (cliente_id),
    CONSTRAINT fk_reclamos_boletas  FOREIGN KEY (boleta_ent_id)  REFERENCES boletas_entrega (boleta_ent_id),
    CONSTRAINT fk_reclamos_ordenes  FOREIGN KEY (orden_id)       REFERENCES ordenes_trabajo (orden_id),
    CONSTRAINT fk_reclamos_prendas  FOREIGN KEY (tipo_prenda_id) REFERENCES tipos_prenda (tipo_prenda_id),
    CONSTRAINT fk_reclamos_facturas FOREIGN KEY (factura_id)     REFERENCES facturas (factura_id)
) ENGINE=InnoDB;

-- =====================================================================
-- PARTE 2: DATOS DE PRUEBA
-- Usuarios y claves:
--   admin / Admin123 (o admin@correo.com)   conductor1 / Conductor123
--   supervisor1 / Supervisor123             hotel_demo / Hotel123 (cliente 1)
--   planta1 / Planta123                     facturacion1 / Factura123
--   plaza_colonial / Plaza123 (cliente 2)
--
-- Octubre 2026 es un mes completo de historial (recoleccion, lotes, entregas,
-- reclamos y facturas) para que el portal del cliente y los KPIs tengan datos.
-- =====================================================================

INSERT INTO roles (rol_id, nombre, descripcion) VALUES
(1, 'Administrador del sistema',   'Registra y mantiene clientes, contratos, tarifas, catálogo de prendas, usuarios y permisos.'),
(2, 'Conductor/recolector',        'Recoge y entrega la ropa en ruta, registra boletas digitales y obtiene la firma del cliente.'),
(3, 'Personal de planta',          'Asigna órdenes a lotes, registra consumos y etapas de producción.'),
(4, 'Supervisor de la lavandería', 'Planifica rutas, revisa conciliaciones, da seguimiento a reclamos y consulta indicadores.'),
(5, 'Personal de facturación',     'Genera la liquidación mensual y aplica compensaciones por reclamos.'),
(6, 'Cliente',                     'Firma boletas y consulta su estado de cuenta en el portal.');

-- Cliente 1 lo usan las pruebas de todos los módulos. Los clientes 2 y 3 vienen del Módulo 1.
INSERT INTO clientes (cliente_id, nombre, tipo_cliente, rtn, direccion, zona, telefono, correo) VALUES
(1, 'Hotel Demo',           'Hotel',       '08011999000001', 'Col. Palmira, Tegucigalpa',    'Centro',      '22220000', 'contacto@hoteldemo.com'),
(2, 'Hotel Plaza Colonial', 'Hotel',       '08011999123456', 'Bulevar Morazan, Tegucigalpa', 'Zona Centro', '22324500', 'compras@plazacolonial.hn'),
(3, 'Restaurante El Fogon', 'Restaurante', '08011985654321', 'Colonia Palmira, Tegucigalpa', 'Zona Norte',  '22367788', 'admin@elfogon.hn');

INSERT INTO usuarios (usuario_id, rol_id, cliente_id, nombre_usuario, nombre_completo, correo, contrasena_hash, fecha_creacion) VALUES
(1, 1, NULL, 'admin',        'Administrador',         'admin@correo.com',            '$2y$10$7Y6uSu8N3lbcKBjRh3BZx.f1fu59xy4xGQwXOeWUqZvLGse/FYt.6', '2026-11-01 08:00:00'),
(2, 2, NULL, 'conductor1',   'Juan Pérez',            'conductor1@lavanderia.hn',    '$2y$10$7XBKjGB0caT51QkRMbWZ1.uvGGsNmGJsTtZLoRpPebM6cz4TTf3Py', '2026-11-01 08:00:00'),
(3, 4, NULL, 'supervisor1',  'Supervisor Lavandería', 'supervisor1@lavanderia.hn',   '$2y$10$JM9qbjy3o4AO9mq3kmQOTu4R4OhACiUtMNqxGcJHmPmLnScc.0Kw6', '2026-11-01 08:00:00'),
(4, 6, 1,    'hotel_demo',   'Carlos Mendoza',        'contacto@hoteldemo.com',      '$2y$10$z5qJK06oxO08Dmafa82X1eupvjC.vyK3z.e5jTe7yDDAzlITevZBS', '2026-11-01 08:00:00'),
(5, 3, NULL, 'planta1',      'Personal de Planta',    'planta1@lavanderia.hn',       '$2y$10$OyZy3bRX5jQGSOjqnN1YsegivBD/exSf7gnOWsLWbhuksJK5QK7IS', '2026-11-01 08:00:00'),
(6, 5, NULL, 'facturacion1', 'Personal Facturación',  'facturacion1@lavanderia.hn',  '$2y$10$4b4gBP.h0s7XNKHKvEpeDuR.8SkptQkqeCWObfyvDpYq7miOgj5QO', '2026-11-01 08:00:00'),
(7, 6, 2,    'plaza_colonial', 'Laura Pineda',        'compras@plazacolonial.hn',    '$2y$10$ywL7okg1vuATpW3un2Dr2OG/HLeTisygeEE5MVpI9vwzmgUVKoLSq', '2026-11-01 08:00:00');

INSERT INTO tipos_prenda (tipo_prenda_id, nombre, peso_promedio_kg, tratamiento, tarifa_especial) VALUES
(1, 'Sábana',   0.700, 'Lavado a 60°C con blanqueador', NULL),
(2, 'Toalla',   0.500, 'Lavado a 60°C y suavizante',    NULL),
(3, 'Mantel',   0.600, 'Desmanchado y planchado',       NULL),
(4, 'Uniforme', 0.400, 'Lavado delicado y planchado',   20.00);

-- Contrato 1: el de las pruebas del Módulo 5 (Por kilogramo, 35.00, 30 días de crédito)
-- Contrato 2: para probar la tarifa Por pieza
INSERT INTO contratos (contrato_id, cliente_id, tipo_tarifa, tarifa_base, frecuencia_recoleccion, horario_recoleccion, dias_credito, fecha_inicio, fecha_fin, estado) VALUES
(1, 1, 'Por kilogramo', 35.00, 'Diaria',  '06:00 - 08:00', 30, '2026-01-01', '2030-12-31', 'Activo'),
(2, 2, 'Por pieza',     12.00, 'Semanal', '07:00 - 09:00', 15, '2026-01-01', NULL,         'Activo');

INSERT INTO tarifas_prenda (contrato_id, tipo_prenda_id, precio) VALUES
(1, 1, 35.00), (1, 2, 35.00), (1, 3, 35.00), (1, 4, 35.00),
(2, 1, 15.00), (2, 2, 10.00), (2, 3, 12.00), (2, 4, 18.00);

INSERT INTO vehiculos (vehiculo_id, placa, tipo, capacidad_kg) VALUES
(1, 'HCM-4521', 'Camión', 1500.00);

INSERT INTO conductores (conductor_id, usuario_id, licencia, telefono) VALUES
(1, 2, 'LIC-0104', '9327-2347');

-- Rutas 1 y 2: historial de noviembre. Ruta 3: la de HOY (fecha del día en que se importa)
INSERT INTO rutas (ruta_id, nombre_ruta, fecha, hora_inicio, hora_fin, zona, vehiculo_id, conductor_id, estado) VALUES
(1, 'RUTA-CENTRO-01',  '2026-11-02', '06:00:00', '10:00:00', 'Centro', 1, 1, 'Finalizada'),
(2, 'RUTA-CENTRO-02',  '2026-11-04', '09:00:00', '12:00:00', 'Centro', 1, 1, 'Finalizada'),
(3, 'RUTA-CENTRO-HOY', CURDATE(),    '06:00:00', '12:00:00', 'Centro', 1, 1, 'Planificada'),
-- Octubre: ruta 4 recoleccion, ruta 5 entrega
(4, 'RUTA-CENTRO-OCT1', '2026-10-05', '06:00:00', '10:00:00', 'Centro', 1, 1, 'Finalizada'),
(5, 'RUTA-CENTRO-OCT2', '2026-10-07', '08:00:00', '12:00:00', 'Centro', 1, 1, 'Finalizada');

-- Parada 3: recolección pendiente de hoy (Módulo 2). Parada 4: entrega pendiente de la orden 2 (Módulo 4)
-- Las paradas de entrega se guardan sin orden_id y se les pone despues de crear las ordenes (abajo)
INSERT INTO paradas_ruta (parada_id, ruta_id, cliente_id, orden_id, orden_visita, tipo_parada, hora_estimada, hora_real, estado) VALUES
(1, 1, 1, NULL, 1, 'Recolección', '07:00:00', '07:20:00', 'Recolectada'),
(2, 2, 1, NULL, 1, 'Entrega',     '10:00:00', '10:30:00', 'Completada'),
(3, 3, 1, NULL, 1, 'Recolección', '08:30:00', NULL,       'Pendiente'),
(4, 3, 1, NULL, 2, 'Entrega',     '10:00:00', NULL,       'Pendiente'),
(5, 4, 1, NULL, 1, 'Recolección', '07:00:00', '07:10:00', 'Recolectada'),
(6, 4, 2, NULL, 2, 'Recolección', '08:00:00', '08:15:00', 'Recolectada'),
(7, 5, 1, NULL, 1, 'Entrega',     '09:00:00', '09:20:00', 'Completada'),
(8, 5, 2, NULL, 2, 'Entrega',     '10:00:00', '10:05:00', 'Completada');

INSERT INTO boletas_recoleccion (boleta_rec_id, cliente_id, parada_id, conductor_id, fecha_hora, peso_total_kg, total_piezas, fecha_firma, nombre_firmante, estado) VALUES
(1, 1, 1,    1, '2026-11-02 07:20:00', 74.00, 120, '2026-11-02 07:25:00', 'Carlos Mendoza', 'Firmada'),
(2, 1, NULL, 1, '2026-11-20 07:15:00', 52.50,  75, '2026-11-20 07:20:00', 'Carlos Mendoza', 'Firmada'),
(3, 1, NULL, 1, '2026-11-28 07:10:00', 20.00,  40, '2026-11-28 07:15:00', 'Carlos Mendoza', 'Firmada'),
(6, 2, NULL, 1, '2026-11-30 07:30:00', 42.00,  80, '2026-11-30 07:35:00', 'Laura Pineda',   'Firmada'),
(4, 1, 5,    1, '2026-10-05 07:10:00', 124.00, 200, '2026-10-05 07:15:00', 'Carlos Mendoza', 'Firmada'),
(5, 2, 6,    1, '2026-10-05 08:15:00', 52.00,  100, '2026-10-05 08:20:00', 'Laura Pineda',   'Firmada');

INSERT INTO detalle_recoleccion (boleta_rec_id, tipo_prenda_id, cantidad, peso_kg) VALUES
(1, 1, 70, 49.00), (1, 2, 50, 25.00),
(2, 1, 45, 31.50), (2, 3, 30, 21.00),
(3, 2, 40, 20.00),
(4, 1, 120, 84.00), (4, 2, 80, 40.00),
(5, 3, 60, 36.00),  (5, 4, 40, 16.00),
(6, 3, 50, 30.00),  (6, 4, 30, 12.00);

-- Orden 1: ya entregada (la usan las pruebas del Módulo 5)
-- Orden 2: Terminada, lista para entregar en la parada 4 (Módulo 4)
-- Orden 3: Pendiente, para asignarla a un lote (Módulo 3)
INSERT INTO ordenes_trabajo (orden_id, boleta_rec_id, fecha_creacion, fecha_compromiso, prioridad, estado) VALUES
(1, 1, '2026-11-02 08:00:00', '2026-11-04', 'Normal', 'Entregada'),
(2, 2, '2026-11-20 08:00:00', '2026-11-21', 'Normal', 'Terminada'),
(3, 3, '2026-11-28 08:00:00', '2026-11-29', 'Normal', 'Pendiente'),
-- Octubre: ya entregadas
(4, 4, '2026-10-05 08:00:00', '2026-10-07', 'Normal',  'Entregada'),
(5, 5, '2026-10-05 09:00:00', '2026-10-06', 'Urgente', 'Entregada'),
-- Orden 6: Pendiente del cliente 2, para registrarla en un lote desde P07
(6, 6, '2026-11-30 08:00:00', '2026-12-01', 'Normal',  'Pendiente');

-- Ahora si le ponemos la orden a las paradas de entrega
UPDATE paradas_ruta SET orden_id = 1 WHERE parada_id = 2;
UPDATE paradas_ruta SET orden_id = 2 WHERE parada_id = 4;
UPDATE paradas_ruta SET orden_id = 4 WHERE parada_id = 7;
UPDATE paradas_ruta SET orden_id = 5 WHERE parada_id = 8;

-- MAQ-01 esta ocupada con el lote 1. MAQ-03 esta casi en el limite de horas (para probar la regla 4)
INSERT INTO maquinas (maquina_id, codigo_maquina, nombre, capacidad_kg, estado, horas_uso, limite_horas_mant) VALUES
(1, 'MAQ-01', 'Lavadora Industrial 1', 50.00, 'en_uso',     120.00, 200.00),
(2, 'MAQ-02', 'Lavadora Industrial 2', 80.00, 'disponible',  45.00, 200.00),
(3, 'MAQ-03', 'Lavadora Industrial 3', 40.00, 'disponible', 198.50, 200.00);

-- Mantenimiento ya hecho a MAQ-01 en septiembre
INSERT INTO mantenimientos (mantenimiento_id, maquina_id, tipo, fecha_programada, fecha_realizada, horas_uso_al_momento, descripcion, responsable, estado) VALUES
(1, 1, 'Preventivo', '2026-09-15', '2026-09-15', 200.00, 'Cambio de rodamientos y limpieza general', 'Mario López', 'Realizado');

INSERT INTO lotes_lavado (lote_id, codigo_lote, maquina_id, estado, fecha_inicio) VALUES
(1, 'LOTE-001', 1, 'en_proceso', '2026-11-22 18:24:49');

-- Octubre: lote 2 (cliente 1, 6 horas) y lote 3 (cliente 2, 3 horas), ya terminados
INSERT INTO lotes_lavado (lote_id, codigo_lote, maquina_id, estado, consumo_agua_litros, consumo_energia_kwh, costo_insumos, costo_total, fecha_inicio, fecha_fin, programa, duracion_min, quimicos_cantidad, quimicos_unidad) VALUES
(2, 'LOTE-OCT-01', 1, 'terminado', 1200.00, 110.00, 380.00, 467.50, '2026-10-05 10:00:00', '2026-10-05 16:00:00', 'Ropa blanca 60°C',    360, 4.50, 'l'),
(3, 'LOTE-OCT-02', 1, 'terminado',  560.00,  50.00, 160.00, 200.50, '2026-10-05 16:30:00', '2026-10-05 19:30:00', 'Mantelería delicada', 180, 2.00, 'l');

INSERT INTO detalle_lote_ordenes (lote_id, orden_id, peso_kg, fecha_asignacion) VALUES
(1, 2, 18.50, '2026-11-24 17:21:14'),
(2, 4, 124.00, '2026-10-05 10:00:00'),
(3, 5, 52.00,  '2026-10-05 16:30:00');

INSERT INTO etapas_produccion (lote_id, nombre_etapa, estado, es_reproceso, motivo_reproceso, fecha_registro) VALUES
(1, 'Secado, doblado y empaque', 'completada', 0, NULL,                                 '2026-11-23 19:06:15'),
(1, 'lavado',                    'en_proceso', 0, NULL,                                 '2026-11-23 19:07:54'),
(1, 'Clasificación y pesaje',    'completada', 0, NULL,                                 '2026-11-24 17:03:10'),
(1, 'Lavado industrial',         'en_proceso', 0, NULL,                                 '2026-11-24 17:03:43'),
(1, 'Control de calidad',        'reproceso',  1, 'Manchas persistentes en mantelería', '2026-11-24 17:04:04'),
(1, 'Planchado y empaque final', 'pendiente',  0, NULL,                                 '2026-11-24 17:04:17'),
-- Octubre: el lote 2 tuvo un reproceso, el lote 3 no
(2, 'Clasificación y pesaje',    'completada', 0, NULL,                                 '2026-10-05 10:00:00'),
(2, 'Lavado industrial',         'completada', 0, NULL,                                 '2026-10-05 11:00:00'),
(2, 'Control de calidad',        'completada', 1, 'Sábanas con manchas, se lavaron otra vez', '2026-10-05 13:00:00'),
(2, 'Secado, doblado y empaque', 'completada', 0, NULL,                                 '2026-10-05 15:00:00'),
(3, 'Clasificación y pesaje',    'completada', 0, NULL,                                 '2026-10-05 16:30:00'),
(3, 'Lavado industrial',         'completada', 0, NULL,                                 '2026-10-05 17:00:00'),
(3, 'Control de calidad',        'completada', 0, NULL,                                 '2026-10-05 18:30:00'),
(3, 'Secado, doblado y empaque', 'completada', 0, NULL,                                 '2026-10-05 19:00:00');

-- Boleta de entrega 1 de la orden 1 (la usan las pruebas de reclamos y detalle de factura)
INSERT INTO boletas_entrega (boleta_ent_id, orden_id, parada_id, conductor_id, fecha_hora, total_piezas, estado) VALUES
(1, 1, 2, 1, '2026-11-04 10:30:00', 120, 'Firmada'),
(2, 4, 7, 1, '2026-10-07 09:20:00', 200, 'Firmada'),
(3, 5, 8, 1, '2026-10-07 10:05:00',  98, 'Firmada');

INSERT INTO detalle_entrega (boleta_ent_id, tipo_prenda_id, cantidad) VALUES
(1, 1, 70), (1, 2, 50),
(2, 1, 120), (2, 2, 80),
(3, 3, 58),  (3, 4, 40);

-- Conciliacion de octubre (los 2 manteles que faltaron salen como Diferencia)
INSERT INTO conciliaciones (orden_id, tipo_prenda_id, cant_recibida, cant_entregada, diferencia, fecha, estado) VALUES
(4, 1, 120, 120, 0, '2026-10-07 18:00:00', 'Conciliado'),
(4, 2,  80,  80, 0, '2026-10-07 18:00:00', 'Conciliado'),
(5, 3,  60,  58, 2, '2026-10-07 18:00:00', 'Diferencia'),
(5, 4,  40,  40, 0, '2026-10-07 18:00:00', 'Conciliado');

-- Facturas de octubre (totales ya calculados: impuesto = 15% de subtotal - descuento)
-- Factura 1: cliente 1, por kg, Pagada. Factura 2: cliente 2, por pieza, Emitida, con descuento de L 60 por el reclamo
INSERT INTO facturas (factura_id, cliente_id, contrato_id, periodo_mes, periodo_anio, subtotal, descuento_reclamos, impuesto, total, fecha_emision, fecha_vencimiento, estado) VALUES
(1, 1, 1, 10, 2026, 4340.00,  0.00, 651.00, 4991.00, '2026-11-01', '2026-12-01', 'Pagada'),
(2, 2, 2, 10, 2026, 1416.00, 60.00, 203.40, 1559.40, '2026-11-01', '2026-11-16', 'Emitida');

INSERT INTO detalle_factura (factura_id, boleta_ent_id, tipo_prenda_id, cantidad, peso_kg, tarifa_aplicada, monto) VALUES
(1, 2, 1, 120, 84.00, 35.00, 2940.00),
(1, 2, 2,  80, 40.00, 35.00, 1400.00),
(2, 3, 3,  58, 34.80, 12.00,  696.00),
(2, 3, 4,  40, 16.00, 18.00,  720.00);

-- Reclamos de octubre (cerrados). El 2 se aplico como descuento en la factura 2
INSERT INTO reclamos (reclamo_id, cliente_id, boleta_ent_id, orden_id, tipo_prenda_id, tipo_reclamo, cantidad, descripcion, evidencia, fecha_registro, resolucion, fecha_resolucion, monto_compensacion, factura_id, estado) VALUES
(1, 1, 2, 4, 1, 'Manchada', 1, 'Una sábana llegó con una mancha amarilla', 'Sin evidencia', '2026-10-08 09:00:00', 'Se volvió a lavar sin costo', '2026-10-09 10:00:00', 0.00, NULL, 'Cerrado'),
(2, 2, 3, 5, 3, 'Perdida',  2, 'Faltaron 2 manteles en la entrega', 'Foto de la boleta de entrega', '2026-10-08 11:00:00', 'Se descuentan los 2 manteles en la factura de octubre', '2026-10-10 15:00:00', 60.00, 2, 'Cerrado');

-- =====================================================================
-- PARTE 3: PROCEDIMIENTOS ALMACENADOS
-- Cada uno lleva DROP PROCEDURE IF EXISTS antes y va entre DELIMITER $$ y DELIMITER ;
-- Los errores de negocio se lanzan con SIGNAL SQLSTATE '45000' (la API responde 400).
-- =====================================================================

-- ---------------------------------------------------------------------
-- MÓDULO 1: usuarios y login
-- ---------------------------------------------------------------------
-- Verifica si ya existe un usuario con ese nombre de usuario
DROP PROCEDURE IF EXISTS sp_consultar_usuario_nombre;
DELIMITER $$
CREATE PROCEDURE sp_consultar_usuario_nombre(IN p_nombre_usuario VARCHAR(50))
BEGIN
    SELECT nombre_usuario FROM usuarios WHERE nombre_usuario = p_nombre_usuario;
END$$
DELIMITER ;

-- Verifica si ya existe un usuario con ese correo
DROP PROCEDURE IF EXISTS sp_consultar_usuario_correo;
DELIMITER $$
CREATE PROCEDURE sp_consultar_usuario_correo(IN p_correo VARCHAR(100))
BEGIN
    SELECT correo FROM usuarios WHERE correo = p_correo;
END$$
DELIMITER ;

-- Registra un usuario y devuelve el id generado
DROP PROCEDURE IF EXISTS sp_registrar_usuario;
DELIMITER $$
CREATE PROCEDURE sp_registrar_usuario(
    IN p_rol_id          INT,
    IN p_cliente_id      INT,
    IN p_nombre_usuario  VARCHAR(50),
    IN p_nombre_completo VARCHAR(100),
    IN p_correo          VARCHAR(100),
    IN p_contrasena_hash VARCHAR(255),
    IN p_fecha_creacion  DATETIME
)
BEGIN
    INSERT INTO usuarios (rol_id, cliente_id, nombre_usuario, nombre_completo, correo, contrasena_hash, fecha_creacion)
    VALUES (p_rol_id, p_cliente_id, p_nombre_usuario, p_nombre_completo, p_correo, p_contrasena_hash, p_fecha_creacion);

    SELECT LAST_INSERT_ID() AS usuario_id;
END$$
DELIMITER ;

-- Borrado lógico: el usuario pasa a inactivo (ya no puede iniciar sesión)
DROP PROCEDURE IF EXISTS sp_eliminar_usuario;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_usuario(IN p_usuario_id INT)
BEGIN
    UPDATE usuarios SET activo = 0 WHERE usuario_id = p_usuario_id AND activo = 1;
END$$
DELIMITER ;

-- Lista los usuarios activos con el nombre del rol y del cliente (sin la contraseña)
DROP PROCEDURE IF EXISTS sp_listar_usuarios;
DELIMITER $$
CREATE PROCEDURE sp_listar_usuarios()
BEGIN
    SELECT u.usuario_id, u.nombre_usuario, u.nombre_completo, u.correo,
           u.rol_id, r.nombre AS rol, u.cliente_id, c.nombre AS cliente,
           u.intentos_fallidos, u.fecha_creacion
    FROM usuarios u
    INNER JOIN roles r ON r.rol_id = u.rol_id
    LEFT JOIN clientes c ON c.cliente_id = u.cliente_id
    WHERE u.activo = 1
    ORDER BY u.usuario_id;
END$$
DELIMITER ;

-- Consulta un usuario activo por su id (sin la contraseña)
DROP PROCEDURE IF EXISTS sp_consultar_usuario;
DELIMITER $$
CREATE PROCEDURE sp_consultar_usuario(IN p_usuario_id INT)
BEGIN
    SELECT u.usuario_id, u.nombre_usuario, u.nombre_completo, u.correo,
           u.rol_id, r.nombre AS rol, u.cliente_id, c.nombre AS cliente,
           u.intentos_fallidos, u.fecha_creacion
    FROM usuarios u
    INNER JOIN roles r ON r.rol_id = u.rol_id
    LEFT JOIN clientes c ON c.cliente_id = u.cliente_id
    WHERE u.usuario_id = p_usuario_id AND u.activo = 1;
END$$
DELIMITER ;

-- Devuelve la contraseña cifrada de un usuario activo (solo para revisar la clave actual)
DROP PROCEDURE IF EXISTS sp_consultar_clave_usuario;
DELIMITER $$
CREATE PROCEDURE sp_consultar_clave_usuario(IN p_usuario_id INT)
BEGIN
    SELECT contrasena_hash FROM usuarios WHERE usuario_id = p_usuario_id AND activo = 1;
END$$
DELIMITER ;

-- Guarda la nueva contraseña cifrada y reinicia los intentos fallidos (desbloquea la cuenta)
DROP PROCEDURE IF EXISTS sp_actualizar_clave_usuario;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_clave_usuario(IN p_usuario_id INT, IN p_contrasena_hash VARCHAR(255))
BEGIN
    UPDATE usuarios
    SET contrasena_hash = p_contrasena_hash, intentos_fallidos = 0
    WHERE usuario_id = p_usuario_id AND activo = 1;
END$$
DELIMITER ;

-- Actualiza los datos de un usuario (el nombre de usuario y la clave no se cambian aqui)
DROP PROCEDURE IF EXISTS sp_actualizar_usuario;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_usuario(
    IN p_usuario_id      INT,
    IN p_rol_id          INT,
    IN p_cliente_id      INT,
    IN p_nombre_completo VARCHAR(100),
    IN p_correo          VARCHAR(100)
)
BEGIN
    UPDATE usuarios
    SET rol_id = p_rol_id, cliente_id = p_cliente_id,
        nombre_completo = p_nombre_completo, correo = p_correo
    WHERE usuario_id = p_usuario_id AND activo = 1;
END$$
DELIMITER ;

-- CU01: datos del usuario para el login. Busca por nombre de usuario o por correo
DROP PROCEDURE IF EXISTS sp_login_usuario;
DELIMITER $$
CREATE PROCEDURE sp_login_usuario(IN p_usuario VARCHAR(100))
BEGIN
    SELECT u.usuario_id, u.rol_id, r.nombre AS rol, u.cliente_id, u.nombre_usuario,
           u.nombre_completo, u.contrasena_hash, u.activo, u.intentos_fallidos,
           c.conductor_id
    FROM usuarios u
    JOIN roles r ON r.rol_id = u.rol_id
    LEFT JOIN conductores c ON c.usuario_id = u.usuario_id
    WHERE u.nombre_usuario = p_usuario OR u.correo = p_usuario
    LIMIT 1;
END$$
DELIMITER ;

-- Actualiza el contador de intentos fallidos (p_exitoso = 1 lo reinicia)
DROP PROCEDURE IF EXISTS sp_login_resultado;
DELIMITER $$
CREATE PROCEDURE sp_login_resultado(IN p_usuario_id INT, IN p_exitoso BOOLEAN)
BEGIN
    IF p_exitoso THEN
        UPDATE usuarios SET intentos_fallidos = 0 WHERE usuario_id = p_usuario_id;
    ELSE
        UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1 WHERE usuario_id = p_usuario_id;
    END IF;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_registrar_bitacora;
DELIMITER $$
CREATE PROCEDURE sp_registrar_bitacora(IN p_usuario_id INT, IN p_accion VARCHAR(100), IN p_tabla VARCHAR(50))
BEGIN
    INSERT INTO bitacora (usuario_id, accion, tabla_afectada, fecha_hora)
    VALUES (p_usuario_id, p_accion, p_tabla, NOW());
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 1: clientes (antes se llamaban ConsultarClientes, RegistrarCliente, etc.)
-- ---------------------------------------------------------------------

-- Lista los clientes activos
DROP PROCEDURE IF EXISTS sp_listar_clientes;
DELIMITER $$
CREATE PROCEDURE sp_listar_clientes()
BEGIN
    SELECT * FROM clientes WHERE activo = 1 ORDER BY cliente_id;
END$$
DELIMITER ;

-- Consulta un cliente activo por su id
DROP PROCEDURE IF EXISTS sp_consultar_cliente;
DELIMITER $$
CREATE PROCEDURE sp_consultar_cliente(IN p_id INT)
BEGIN
    SELECT * FROM clientes WHERE cliente_id = p_id AND activo = 1;
END$$
DELIMITER ;

-- Busca un cliente por RTN, activo o no (el RTN no se puede repetir)
DROP PROCEDURE IF EXISTS sp_consultar_cliente_rtn;
DELIMITER $$
CREATE PROCEDURE sp_consultar_cliente_rtn(IN p_rtn VARCHAR(20))
BEGIN
    SELECT * FROM clientes WHERE rtn = p_rtn;
END$$
DELIMITER ;

-- Registra un cliente nuevo
DROP PROCEDURE IF EXISTS sp_registrar_cliente;
DELIMITER $$
CREATE PROCEDURE sp_registrar_cliente(
    IN p_nombre VARCHAR(100), IN p_tipo_cliente VARCHAR(20), IN p_rtn VARCHAR(20),
    IN p_direccion VARCHAR(200), IN p_zona VARCHAR(50), IN p_telefono VARCHAR(20), IN p_correo VARCHAR(100))
BEGIN
    INSERT INTO clientes (nombre, tipo_cliente, rtn, direccion, zona, telefono, correo)
    VALUES (p_nombre, p_tipo_cliente, p_rtn, p_direccion, p_zona, p_telefono, p_correo);
END$$
DELIMITER ;

-- Actualiza todos los datos de un cliente
DROP PROCEDURE IF EXISTS sp_actualizar_cliente;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_cliente(
    IN p_id INT, IN p_nombre VARCHAR(100), IN p_tipo_cliente VARCHAR(20), IN p_rtn VARCHAR(20),
    IN p_direccion VARCHAR(200), IN p_zona VARCHAR(50), IN p_telefono VARCHAR(20), IN p_correo VARCHAR(100))
BEGIN
    UPDATE clientes SET nombre = p_nombre, tipo_cliente = p_tipo_cliente, rtn = p_rtn,
        direccion = p_direccion, zona = p_zona, telefono = p_telefono, correo = p_correo
    WHERE cliente_id = p_id;
END$$
DELIMITER ;

-- Cambia solo el estado del cliente (1 activo, 0 inactivo)
DROP PROCEDURE IF EXISTS sp_actualizar_estado_cliente;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_estado_cliente(IN p_id INT, IN p_activo BOOLEAN)
BEGIN
    UPDATE clientes SET activo = p_activo WHERE cliente_id = p_id;
END$$
DELIMITER ;

-- Borrado lógico: el cliente pasa a inactivo
DROP PROCEDURE IF EXISTS sp_eliminar_cliente;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_cliente(IN p_id INT)
BEGIN
    UPDATE clientes SET activo = 0 WHERE cliente_id = p_id AND activo = 1;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 1: catálogo de prendas, contratos y tarifas (CU02, CU03, CU04)
-- ---------------------------------------------------------------------

-- Lista los tipos de prenda activos
DROP PROCEDURE IF EXISTS sp_listar_tipos_prenda;
DELIMITER $$
CREATE PROCEDURE sp_listar_tipos_prenda()
BEGIN
    SELECT * FROM tipos_prenda WHERE activo = 1 ORDER BY nombre;
END$$
DELIMITER ;

-- Consulta un tipo de prenda activo por su id
DROP PROCEDURE IF EXISTS sp_consultar_tipo_prenda;
DELIMITER $$
CREATE PROCEDURE sp_consultar_tipo_prenda(IN p_tipo_prenda_id INT)
BEGIN
    SELECT * FROM tipos_prenda WHERE tipo_prenda_id = p_tipo_prenda_id AND activo = 1;
END$$
DELIMITER ;

-- Registra un tipo de prenda. Si ya existia uno eliminado con el mismo nombre, lo vuelve a activar
DROP PROCEDURE IF EXISTS sp_registrar_tipo_prenda;
DELIMITER $$
CREATE PROCEDURE sp_registrar_tipo_prenda(IN p_nombre VARCHAR(50), IN p_peso DECIMAL(6,3), IN p_tratamiento VARCHAR(100), IN p_tarifa_especial DECIMAL(10,2))
BEGIN
    INSERT INTO tipos_prenda (nombre, peso_promedio_kg, tratamiento, tarifa_especial)
    VALUES (p_nombre, p_peso, p_tratamiento, p_tarifa_especial)
    ON DUPLICATE KEY UPDATE tipo_prenda_id = LAST_INSERT_ID(tipo_prenda_id),
        peso_promedio_kg = p_peso, tratamiento = p_tratamiento, tarifa_especial = p_tarifa_especial, activo = 1;

    SELECT LAST_INSERT_ID() AS tipo_prenda_id;
END$$
DELIMITER ;

-- Actualiza un tipo de prenda
DROP PROCEDURE IF EXISTS sp_actualizar_tipo_prenda;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_tipo_prenda(IN p_tipo_prenda_id INT, IN p_nombre VARCHAR(50), IN p_peso DECIMAL(6,3), IN p_tratamiento VARCHAR(100), IN p_tarifa_especial DECIMAL(10,2))
BEGIN
    UPDATE tipos_prenda
    SET nombre = p_nombre, peso_promedio_kg = p_peso, tratamiento = p_tratamiento, tarifa_especial = p_tarifa_especial
    WHERE tipo_prenda_id = p_tipo_prenda_id;
END$$
DELIMITER ;

-- Borrado lógico: el tipo de prenda pasa a inactivo
DROP PROCEDURE IF EXISTS sp_eliminar_tipo_prenda;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_tipo_prenda(IN p_tipo_prenda_id INT)
BEGIN
    UPDATE tipos_prenda SET activo = 0 WHERE tipo_prenda_id = p_tipo_prenda_id AND activo = 1;
END$$
DELIMITER ;

-- Lista los contratos activos con el nombre del cliente
DROP PROCEDURE IF EXISTS sp_listar_contratos;
DELIMITER $$
CREATE PROCEDURE sp_listar_contratos()
BEGIN
    SELECT ct.*, c.nombre AS cliente
    FROM contratos ct
    INNER JOIN clientes c ON c.cliente_id = ct.cliente_id
    WHERE ct.activo = 1
    ORDER BY ct.contrato_id;
END$$
DELIMITER ;

-- Consulta un contrato activo por su id
DROP PROCEDURE IF EXISTS sp_consultar_contrato;
DELIMITER $$
CREATE PROCEDURE sp_consultar_contrato(IN p_contrato_id INT)
BEGIN
    SELECT ct.*, c.nombre AS cliente
    FROM contratos ct
    INNER JOIN clientes c ON c.cliente_id = ct.cliente_id
    WHERE ct.contrato_id = p_contrato_id AND ct.activo = 1;
END$$
DELIMITER ;

-- Registra un contrato (estado inicial: Activo) y devuelve el id generado
DROP PROCEDURE IF EXISTS sp_registrar_contrato;
DELIMITER $$
CREATE PROCEDURE sp_registrar_contrato(
    IN p_cliente_id   INT,
    IN p_tipo_tarifa  VARCHAR(15),
    IN p_tarifa_base  DECIMAL(10,2),
    IN p_frecuencia   VARCHAR(30),
    IN p_horario      VARCHAR(30),
    IN p_dias_credito INT,
    IN p_fecha_inicio DATE,
    IN p_fecha_fin    DATE
)
BEGIN
    INSERT INTO contratos (cliente_id, tipo_tarifa, tarifa_base, frecuencia_recoleccion, horario_recoleccion, dias_credito, fecha_inicio, fecha_fin, estado)
    VALUES (p_cliente_id, p_tipo_tarifa, p_tarifa_base, p_frecuencia, p_horario, p_dias_credito, p_fecha_inicio, p_fecha_fin, 'Activo');

    SELECT LAST_INSERT_ID() AS contrato_id;
END$$
DELIMITER ;

-- Actualiza un contrato (el cliente no se cambia)
DROP PROCEDURE IF EXISTS sp_actualizar_contrato;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_contrato(
    IN p_contrato_id  INT,
    IN p_tipo_tarifa  VARCHAR(15),
    IN p_tarifa_base  DECIMAL(10,2),
    IN p_frecuencia   VARCHAR(30),
    IN p_horario      VARCHAR(30),
    IN p_dias_credito INT,
    IN p_fecha_inicio DATE,
    IN p_fecha_fin    DATE,
    IN p_estado       VARCHAR(15)
)
BEGIN
    UPDATE contratos
    SET tipo_tarifa = p_tipo_tarifa, tarifa_base = p_tarifa_base, frecuencia_recoleccion = p_frecuencia,
        horario_recoleccion = p_horario, dias_credito = p_dias_credito, fecha_inicio = p_fecha_inicio,
        fecha_fin = p_fecha_fin, estado = p_estado
    WHERE contrato_id = p_contrato_id;
END$$
DELIMITER ;

-- Borrado lógico: el contrato y sus tarifas pasan a inactivos
DROP PROCEDURE IF EXISTS sp_eliminar_contrato;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_contrato(IN p_contrato_id INT)
BEGIN
    UPDATE contratos SET activo = 0 WHERE contrato_id = p_contrato_id AND activo = 1;
    UPDATE tarifas_prenda SET activo = 0 WHERE contrato_id = p_contrato_id;
END$$
DELIMITER ;

-- Lista las tarifas activas con el cliente, el tipo de tarifa y la prenda
DROP PROCEDURE IF EXISTS sp_listar_tarifas_prenda;
DELIMITER $$
CREATE PROCEDURE sp_listar_tarifas_prenda()
BEGIN
    SELECT t.*, ct.cliente_id, c.nombre AS cliente, ct.tipo_tarifa, tp.nombre AS prenda
    FROM tarifas_prenda t
    INNER JOIN contratos ct   ON ct.contrato_id = t.contrato_id
    INNER JOIN clientes c     ON c.cliente_id = ct.cliente_id
    INNER JOIN tipos_prenda tp ON tp.tipo_prenda_id = t.tipo_prenda_id
    WHERE t.activo = 1
    ORDER BY t.contrato_id, tp.nombre;
END$$
DELIMITER ;

-- Consulta una tarifa activa por su id
DROP PROCEDURE IF EXISTS sp_consultar_tarifa_prenda;
DELIMITER $$
CREATE PROCEDURE sp_consultar_tarifa_prenda(IN p_tarifa_id INT)
BEGIN
    SELECT t.*, ct.cliente_id, c.nombre AS cliente, ct.tipo_tarifa, tp.nombre AS prenda
    FROM tarifas_prenda t
    INNER JOIN contratos ct   ON ct.contrato_id = t.contrato_id
    INNER JOIN clientes c     ON c.cliente_id = ct.cliente_id
    INNER JOIN tipos_prenda tp ON tp.tipo_prenda_id = t.tipo_prenda_id
    WHERE t.tarifa_id = p_tarifa_id AND t.activo = 1;
END$$
DELIMITER ;

-- Registra la tarifa de una prenda en un contrato. Si existia una eliminada, la vuelve a activar con el nuevo precio
DROP PROCEDURE IF EXISTS sp_registrar_tarifa_prenda;
DELIMITER $$
CREATE PROCEDURE sp_registrar_tarifa_prenda(IN p_contrato_id INT, IN p_tipo_prenda_id INT, IN p_precio DECIMAL(10,2))
BEGIN
    INSERT INTO tarifas_prenda (contrato_id, tipo_prenda_id, precio)
    VALUES (p_contrato_id, p_tipo_prenda_id, p_precio)
    ON DUPLICATE KEY UPDATE tarifa_id = LAST_INSERT_ID(tarifa_id), precio = p_precio, activo = 1;

    SELECT LAST_INSERT_ID() AS tarifa_id;
END$$
DELIMITER ;

-- Cambia el precio de una tarifa
DROP PROCEDURE IF EXISTS sp_actualizar_tarifa_prenda;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_tarifa_prenda(IN p_tarifa_id INT, IN p_precio DECIMAL(10,2))
BEGIN
    UPDATE tarifas_prenda SET precio = p_precio WHERE tarifa_id = p_tarifa_id;
END$$
DELIMITER ;

-- Borrado lógico: la tarifa pasa a inactiva
DROP PROCEDURE IF EXISTS sp_eliminar_tarifa_prenda;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_tarifa_prenda(IN p_tarifa_id INT)
BEGIN
    UPDATE tarifas_prenda SET activo = 0 WHERE tarifa_id = p_tarifa_id AND activo = 1;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 2: Recolección, boleta digital y firma
-- ---------------------------------------------------------------------
-- Lista de prendas para el conteo (P05)
DROP PROCEDURE IF EXISTS sp_listar_tipos_prenda_activos;
DELIMITER $$
CREATE PROCEDURE sp_listar_tipos_prenda_activos()
BEGIN
    SELECT tipo_prenda_id, nombre, peso_promedio_kg, tratamiento
    FROM tipos_prenda WHERE activo = 1 ORDER BY nombre;
END$$
DELIMITER ;

-- Paradas de recolección del conductor para una fecha (lista "Cliente" de P05)
DROP PROCEDURE IF EXISTS sp_paradas_recoleccion_conductor;
DELIMITER $$
CREATE PROCEDURE sp_paradas_recoleccion_conductor(IN p_conductor_id INT, IN p_fecha DATE)
BEGIN
    SELECT p.parada_id, p.orden_visita, p.hora_estimada, p.estado,
           r.ruta_id, r.zona, v.placa,
           cl.cliente_id, cl.nombre AS cliente, cl.direccion
    FROM paradas_ruta p
    JOIN rutas r      ON r.ruta_id = p.ruta_id
    JOIN vehiculos v  ON v.vehiculo_id = r.vehiculo_id
    JOIN clientes cl  ON cl.cliente_id = p.cliente_id
    WHERE r.conductor_id = p_conductor_id
      AND r.fecha = p_fecha
      AND p.tipo_parada = 'Recolección'
    ORDER BY p.orden_visita;
END$$
DELIMITER ;

-- CU05/CU06: crea la boleta (encabezado) en estado Pendiente de firma
DROP PROCEDURE IF EXISTS sp_registrar_recoleccion;
DELIMITER $$
CREATE PROCEDURE sp_registrar_recoleccion(
    IN p_cliente_id    INT,
    IN p_parada_id     INT,
    IN p_conductor_id  INT,
    IN p_observaciones VARCHAR(255)
)
BEGIN
    DECLARE v_existe INT DEFAULT 0;

    -- 2a. El cliente debe tener contrato vigente
    SELECT COUNT(*) INTO v_existe
    FROM contratos ct JOIN clientes cl ON cl.cliente_id = ct.cliente_id
    WHERE ct.cliente_id = p_cliente_id AND cl.activo = 1
      AND ct.estado = 'Activo' AND ct.activo = 1
      AND ct.fecha_inicio <= CURDATE()
      AND (ct.fecha_fin IS NULL OR ct.fecha_fin >= CURDATE());
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cliente no tiene contrato vigente; no se puede registrar la recoleccion.';
    END IF;

    -- La parada (si se envía) debe ser de recolección, de ese cliente y de una ruta del conductor
    IF p_parada_id IS NOT NULL THEN
        SELECT COUNT(*) INTO v_existe
        FROM paradas_ruta p JOIN rutas r ON r.ruta_id = p.ruta_id
        WHERE p.parada_id = p_parada_id AND p.cliente_id = p_cliente_id
          AND r.conductor_id = p_conductor_id AND p.tipo_parada = 'Recolección';
        IF v_existe = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada no corresponde al cliente o a una ruta de este conductor.';
        END IF;
    END IF;

    INSERT INTO boletas_recoleccion (cliente_id, parada_id, conductor_id, fecha_hora, observaciones, estado)
    VALUES (p_cliente_id, p_parada_id, p_conductor_id, NOW(), p_observaciones, 'Pendiente de firma');

    SET @v_boleta_id = LAST_INSERT_ID();

    -- La parada queda visitada (hora_real sirve para el KPI de puntualidad)
    IF p_parada_id IS NOT NULL THEN
        UPDATE paradas_ruta SET hora_real = COALESCE(hora_real, CURTIME()), estado = 'Recolectada'
        WHERE parada_id = p_parada_id;
    END IF;

    SELECT @v_boleta_id AS boleta_rec_id;
END$$
DELIMITER ;

-- CU05: agrega una línea de detalle (si la prenda se repite, se suma) y actualiza totales
DROP PROCEDURE IF EXISTS sp_agregar_detalle_recoleccion;
DELIMITER $$
CREATE PROCEDURE sp_agregar_detalle_recoleccion(
    IN p_boleta_rec_id  INT,
    IN p_tipo_prenda_id INT,
    IN p_cantidad       INT,
    IN p_peso_kg        DECIMAL(8,2)
)
BEGIN
    DECLARE v_existe INT DEFAULT 0;

    IF p_cantidad IS NULL OR p_cantidad <= 0 OR p_peso_kg IS NULL OR p_peso_kg <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las piezas y el peso deben ser mayores que cero.';
    END IF;

    SELECT COUNT(*) INTO v_existe FROM tipos_prenda WHERE tipo_prenda_id = p_tipo_prenda_id AND activo = 1;
    IF v_existe = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de prenda no existe o esta inactivo.';
    END IF;

    INSERT INTO detalle_recoleccion (boleta_rec_id, tipo_prenda_id, cantidad, peso_kg)
    VALUES (p_boleta_rec_id, p_tipo_prenda_id, p_cantidad, p_peso_kg)
    ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad), peso_kg = peso_kg + VALUES(peso_kg);

    UPDATE boletas_recoleccion b
    SET b.total_piezas  = (SELECT COALESCE(SUM(cantidad),0) FROM detalle_recoleccion WHERE boleta_rec_id = p_boleta_rec_id),
        b.peso_total_kg = (SELECT COALESCE(SUM(peso_kg),0)  FROM detalle_recoleccion WHERE boleta_rec_id = p_boleta_rec_id)
    WHERE b.boleta_rec_id = p_boleta_rec_id;
END$$
DELIMITER ;

-- CU06/CU08: encabezado completo de la boleta (P06 y Formato de impresión 1)
DROP PROCEDURE IF EXISTS sp_consultar_boleta_recoleccion;
DELIMITER $$
CREATE PROCEDURE sp_consultar_boleta_recoleccion(IN p_boleta_rec_id INT)
BEGIN
    SELECT b.boleta_rec_id, b.fecha_hora, b.estado, b.peso_total_kg, b.total_piezas, b.observaciones,
           b.fecha_firma, b.nombre_firmante, b.firma_hash,
           (b.firma_cliente IS NOT NULL) AS tiene_firma,
           cl.cliente_id, cl.nombre AS cliente, cl.direccion, cl.rtn,
           ct.contrato_id, ct.tipo_tarifa,
           cd.conductor_id, u.nombre_completo AS conductor,
           b.parada_id, r.ruta_id, r.zona, v.placa,
           o.orden_id, o.estado AS estado_orden
    FROM boletas_recoleccion b
    JOIN clientes cl        ON cl.cliente_id = b.cliente_id
    JOIN conductores cd     ON cd.conductor_id = b.conductor_id
    JOIN usuarios u         ON u.usuario_id = cd.usuario_id
    LEFT JOIN paradas_ruta p ON p.parada_id = b.parada_id
    LEFT JOIN rutas r        ON r.ruta_id = p.ruta_id
    LEFT JOIN vehiculos v    ON v.vehiculo_id = r.vehiculo_id
    LEFT JOIN contratos ct   ON ct.contrato_id = (
            SELECT MAX(c2.contrato_id) FROM contratos c2
            WHERE c2.cliente_id = b.cliente_id AND c2.estado = 'Activo' AND c2.activo = 1)
    LEFT JOIN ordenes_trabajo o ON o.boleta_rec_id = b.boleta_rec_id
    WHERE b.boleta_rec_id = p_boleta_rec_id;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_consultar_detalle_recoleccion;
DELIMITER $$
CREATE PROCEDURE sp_consultar_detalle_recoleccion(IN p_boleta_rec_id INT)
BEGIN
    SELECT d.detalle_rec_id, d.tipo_prenda_id, tp.nombre AS tipo_prenda, tp.tratamiento,
           d.cantidad, d.peso_kg
    FROM detalle_recoleccion d
    JOIN tipos_prenda tp ON tp.tipo_prenda_id = d.tipo_prenda_id
    WHERE d.boleta_rec_id = p_boleta_rec_id
    ORDER BY d.detalle_rec_id;
END$$
DELIMITER ;

-- Firma (imagen) de la boleta, solo cuando se muestra o imprime
DROP PROCEDURE IF EXISTS sp_obtener_firma_boleta;
DELIMITER $$
CREATE PROCEDURE sp_obtener_firma_boleta(IN p_boleta_rec_id INT)
BEGIN
    SELECT firma_cliente FROM boletas_recoleccion WHERE boleta_rec_id = p_boleta_rec_id;
END$$
DELIMITER ;

-- Lista de boletas con filtros opcionales (NULL = sin filtro)
DROP PROCEDURE IF EXISTS sp_listar_boletas_recoleccion;
DELIMITER $$
CREATE PROCEDURE sp_listar_boletas_recoleccion(
    IN p_estado       VARCHAR(20),
    IN p_cliente_id   INT,
    IN p_conductor_id INT,
    IN p_fecha        DATE
)
BEGIN
    SELECT b.boleta_rec_id, b.fecha_hora, b.estado, b.total_piezas, b.peso_total_kg,
           cl.nombre AS cliente, u.nombre_completo AS conductor, o.orden_id
    FROM boletas_recoleccion b
    JOIN clientes cl    ON cl.cliente_id = b.cliente_id
    JOIN conductores cd ON cd.conductor_id = b.conductor_id
    JOIN usuarios u     ON u.usuario_id = cd.usuario_id
    LEFT JOIN ordenes_trabajo o ON o.boleta_rec_id = b.boleta_rec_id
    WHERE (p_estado IS NULL OR b.estado = p_estado)
      AND (p_cliente_id IS NULL OR b.cliente_id = p_cliente_id)
      AND (p_conductor_id IS NULL OR b.conductor_id = p_conductor_id)
      AND (p_fecha IS NULL OR DATE(b.fecha_hora) = p_fecha)
    ORDER BY b.fecha_hora DESC
    LIMIT 200;
END$$
DELIMITER ;

-- CU07: guarda la firma, cambia la boleta a Firmada y crea la orden de trabajo
DROP PROCEDURE IF EXISTS sp_confirmar_firma_y_crear_orden;
DELIMITER $$
CREATE PROCEDURE sp_confirmar_firma_y_crear_orden(
    IN p_boleta_rec_id   INT,
    IN p_firma           MEDIUMBLOB,
    IN p_nombre_firmante VARCHAR(100),
    IN p_firma_hash      CHAR(64),
    IN p_usuario_id      INT
)
BEGIN
    DECLARE v_estado VARCHAR(20) DEFAULT NULL;
    DECLARE v_piezas INT DEFAULT 0;

    SELECT estado, total_piezas INTO v_estado, v_piezas
    FROM boletas_recoleccion WHERE boleta_rec_id = p_boleta_rec_id FOR UPDATE;

    IF v_estado IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La boleta no existe.';
    END IF;
    IF v_estado <> 'Pendiente de firma' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se pueden firmar boletas en estado Pendiente de firma.';
    END IF;
    IF v_piezas <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La boleta no tiene detalle de prendas.';
    END IF;
    IF p_firma IS NULL OR LENGTH(p_firma) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede confirmar sin firma.';
    END IF;

    UPDATE boletas_recoleccion
    SET firma_cliente = p_firma, nombre_firmante = p_nombre_firmante, firma_hash = p_firma_hash,
        fecha_firma = NOW(), estado = 'Firmada'
    WHERE boleta_rec_id = p_boleta_rec_id;

    INSERT INTO ordenes_trabajo (boleta_rec_id, fecha_creacion, fecha_compromiso, prioridad, estado)
    VALUES (p_boleta_rec_id, NOW(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Normal', 'Pendiente');

    SET @v_orden_id = LAST_INSERT_ID();

    INSERT INTO bitacora (usuario_id, accion, tabla_afectada, fecha_hora)
    VALUES (p_usuario_id, CONCAT('Firma boleta ', p_boleta_rec_id, ' y crea orden ', @v_orden_id), 'boletas_recoleccion', NOW());

    SELECT @v_orden_id AS orden_id;
END$$
DELIMITER ;

-- CU07 2a: anula una boleta pendiente (los registros no se borran, regla 4.15.6)
DROP PROCEDURE IF EXISTS sp_anular_boleta_recoleccion;
DELIMITER $$
CREATE PROCEDURE sp_anular_boleta_recoleccion(IN p_boleta_rec_id INT, IN p_usuario_id INT, IN p_motivo VARCHAR(100))
BEGIN
    DECLARE v_estado VARCHAR(20) DEFAULT NULL;

    SELECT estado INTO v_estado FROM boletas_recoleccion WHERE boleta_rec_id = p_boleta_rec_id FOR UPDATE;
    IF v_estado IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La boleta no existe.';
    END IF;
    IF v_estado <> 'Pendiente de firma' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se pueden anular boletas pendientes de firma.';
    END IF;

    UPDATE boletas_recoleccion SET estado = 'Anulada' WHERE boleta_rec_id = p_boleta_rec_id;

    INSERT INTO bitacora (usuario_id, accion, tabla_afectada, fecha_hora)
    VALUES (p_usuario_id, LEFT(CONCAT('Anula boleta ', p_boleta_rec_id, ': ', COALESCE(p_motivo,'')), 100), 'boletas_recoleccion', NOW());
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 3: Lotes de lavado y control de producción
-- (antes el modelo tenia las consultas escritas en PHP; se pasaron a procedimientos)
-- ---------------------------------------------------------------------

-- Lista los lotes con el nombre de la máquina
DROP PROCEDURE IF EXISTS sp_listar_lotes;
DELIMITER $$
CREATE PROCEDURE sp_listar_lotes()
BEGIN
    SELECT l.*, m.codigo_maquina, m.nombre AS maquina
    FROM lotes_lavado l
    INNER JOIN maquinas m ON m.maquina_id = l.maquina_id
    ORDER BY l.lote_id DESC;
END$$
DELIMITER ;

-- Consulta un lote por su id
DROP PROCEDURE IF EXISTS sp_consultar_lote;
DELIMITER $$
CREATE PROCEDURE sp_consultar_lote(IN p_lote_id INT)
BEGIN
    SELECT l.*, m.codigo_maquina, m.nombre AS maquina
    FROM lotes_lavado l
    INNER JOIN maquinas m ON m.maquina_id = l.maquina_id
    WHERE l.lote_id = p_lote_id;
END$$
DELIMITER ;

-- Órdenes asignadas a un lote
DROP PROCEDURE IF EXISTS sp_listar_ordenes_lote;
DELIMITER $$
CREATE PROCEDURE sp_listar_ordenes_lote(IN p_lote_id INT)
BEGIN
    SELECT d.detalle_lote_id, d.orden_id, d.peso_kg, d.fecha_asignacion, o.estado AS estado_orden
    FROM detalle_lote_ordenes d
    INNER JOIN ordenes_trabajo o ON o.orden_id = d.orden_id
    WHERE d.lote_id = p_lote_id
    ORDER BY d.fecha_asignacion;
END$$
DELIMITER ;

-- Etapas activas de un lote
DROP PROCEDURE IF EXISTS sp_listar_etapas_lote;
DELIMITER $$
CREATE PROCEDURE sp_listar_etapas_lote(IN p_lote_id INT)
BEGIN
    SELECT * FROM etapas_produccion WHERE lote_id = p_lote_id AND activo = 1 ORDER BY fecha_registro, etapa_id;
END$$
DELIMITER ;

-- CU09: asigna una orden a un lote y devuelve el id generado
DROP PROCEDURE IF EXISTS sp_asignar_orden_lote;
DELIMITER $$
CREATE PROCEDURE sp_asignar_orden_lote(IN p_lote_id INT, IN p_orden_id INT, IN p_peso_kg DECIMAL(10,2))
BEGIN
    INSERT INTO detalle_lote_ordenes (lote_id, orden_id, peso_kg)
    VALUES (p_lote_id, p_orden_id, p_peso_kg);

    SELECT LAST_INSERT_ID() AS detalle_lote_id;
END$$
DELIMITER ;

-- CU10: guarda el consumo del ciclo y calcula el costo del lote
-- costo_total = agua * tarifa_agua + energia * tarifa_energia + insumos
DROP PROCEDURE IF EXISTS sp_registrar_consumo_lote;
DELIMITER $$
CREATE PROCEDURE sp_registrar_consumo_lote(
    IN p_lote_id        INT,
    IN p_agua_litros    DECIMAL(10,2),
    IN p_energia_kwh    DECIMAL(10,2),
    IN p_costo_insumos  DECIMAL(10,2),
    IN p_tarifa_agua    DECIMAL(10,4),
    IN p_tarifa_energia DECIMAL(10,4)
)
BEGIN
    UPDATE lotes_lavado
    SET consumo_agua_litros = p_agua_litros,
        consumo_energia_kwh = p_energia_kwh,
        costo_insumos = p_costo_insumos,
        costo_total = ROUND(p_agua_litros * p_tarifa_agua + p_energia_kwh * p_tarifa_energia + p_costo_insumos, 2)
    WHERE lote_id = p_lote_id;

    SELECT lote_id, costo_total FROM lotes_lavado WHERE lote_id = p_lote_id;
END$$
DELIMITER ;

-- CU11: si todas las etapas activas del lote estan completadas (se completo la ultima),
-- las ordenes del lote pasan a Terminada y el lote queda terminado.
-- Deja en @ordenes_terminadas cuantas ordenes cambiaron.
DROP PROCEDURE IF EXISTS sp_cerrar_lote_si_termino;
DELIMITER $$
CREATE PROCEDURE sp_cerrar_lote_si_termino(IN p_lote_id INT)
BEGIN
    DECLARE v_total INT DEFAULT 0;
    DECLARE v_faltan INT DEFAULT 0;

    SET @ordenes_terminadas = 0;

    SELECT COUNT(*), COALESCE(SUM(estado <> 'completada'), 0) INTO v_total, v_faltan
    FROM etapas_produccion WHERE lote_id = p_lote_id AND activo = 1;

    IF v_total > 0 AND v_faltan = 0 THEN
        UPDATE ordenes_trabajo o
        INNER JOIN detalle_lote_ordenes d ON d.orden_id = o.orden_id
        SET o.estado = 'Terminada'
        WHERE d.lote_id = p_lote_id AND o.estado NOT IN ('Terminada', 'Entregada');

        SET @ordenes_terminadas = ROW_COUNT();

        UPDATE lotes_lavado SET estado = 'terminado', fecha_fin = COALESCE(fecha_fin, NOW())
        WHERE lote_id = p_lote_id;
    END IF;
END$$
DELIMITER ;

-- CU11: registra una etapa o un reproceso y devuelve el id generado
-- (revisa si con esta etapa ya se termino el lote)
DROP PROCEDURE IF EXISTS sp_registrar_etapa;
DELIMITER $$
CREATE PROCEDURE sp_registrar_etapa(
    IN p_lote_id          INT,
    IN p_nombre_etapa     VARCHAR(60),
    IN p_estado           VARCHAR(30),
    IN p_es_reproceso     BOOLEAN,
    IN p_motivo_reproceso VARCHAR(255)
)
BEGIN
    DECLARE v_id INT;

    INSERT INTO etapas_produccion (lote_id, nombre_etapa, estado, es_reproceso, motivo_reproceso)
    VALUES (p_lote_id, p_nombre_etapa, p_estado, p_es_reproceso, p_motivo_reproceso);
    SET v_id = LAST_INSERT_ID();

    CALL sp_cerrar_lote_si_termino(p_lote_id);
    SELECT v_id AS etapa_id, @ordenes_terminadas AS ordenes_terminadas;
END$$
DELIMITER ;

-- Consulta una etapa activa por su id
DROP PROCEDURE IF EXISTS sp_consultar_etapa;
DELIMITER $$
CREATE PROCEDURE sp_consultar_etapa(IN p_etapa_id INT)
BEGIN
    SELECT * FROM etapas_produccion WHERE etapa_id = p_etapa_id AND activo = 1;
END$$
DELIMITER ;

-- Edita todos los datos de una etapa (y revisa si ya se termino el lote)
DROP PROCEDURE IF EXISTS sp_editar_etapa;
DELIMITER $$
CREATE PROCEDURE sp_editar_etapa(
    IN p_etapa_id         INT,
    IN p_nombre_etapa     VARCHAR(60),
    IN p_estado           VARCHAR(30),
    IN p_es_reproceso     BOOLEAN,
    IN p_motivo_reproceso VARCHAR(255)
)
BEGIN
    DECLARE v_lote_id INT;

    UPDATE etapas_produccion
    SET nombre_etapa = p_nombre_etapa,
        estado = p_estado,
        es_reproceso = p_es_reproceso,
        motivo_reproceso = p_motivo_reproceso
    WHERE etapa_id = p_etapa_id;

    SELECT lote_id INTO v_lote_id FROM etapas_produccion WHERE etapa_id = p_etapa_id;
    CALL sp_cerrar_lote_si_termino(v_lote_id);
    SELECT @ordenes_terminadas AS ordenes_terminadas;
END$$
DELIMITER ;

-- Cambia el estado de una etapa (si no mandan motivo se deja el que tenia).
-- Si era la ultima etapa por completar, las ordenes del lote pasan a Terminada
DROP PROCEDURE IF EXISTS sp_actualizar_estado_etapa;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_estado_etapa(IN p_etapa_id INT, IN p_estado VARCHAR(30), IN p_motivo_reproceso VARCHAR(255))
BEGIN
    DECLARE v_lote_id INT;

    UPDATE etapas_produccion
    SET estado = p_estado,
        motivo_reproceso = COALESCE(p_motivo_reproceso, motivo_reproceso)
    WHERE etapa_id = p_etapa_id;

    SELECT lote_id INTO v_lote_id FROM etapas_produccion WHERE etapa_id = p_etapa_id;
    CALL sp_cerrar_lote_si_termino(v_lote_id);
    SELECT @ordenes_terminadas AS ordenes_terminadas;
END$$
DELIMITER ;

-- Borrado lógico de una etapa (si las que quedan ya estan completadas, se termina el lote)
DROP PROCEDURE IF EXISTS sp_eliminar_etapa;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_etapa(IN p_etapa_id INT)
BEGIN
    DECLARE v_lote_id INT;

    UPDATE etapas_produccion SET activo = 0 WHERE etapa_id = p_etapa_id AND activo = 1;

    SELECT lote_id INTO v_lote_id FROM etapas_produccion WHERE etapa_id = p_etapa_id;
    CALL sp_cerrar_lote_si_termino(v_lote_id);
    SELECT @ordenes_terminadas AS ordenes_terminadas;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 3: Registro de ciclos (P07) y control de producción (P08)
-- ---------------------------------------------------------------------

-- Lista las maquinas con su capacidad, estado y horas de uso
DROP PROCEDURE IF EXISTS sp_listar_maquinas;
DELIMITER $$
CREATE PROCEDURE sp_listar_maquinas()
BEGIN
    SELECT maquina_id, codigo_maquina, nombre, capacidad_kg, estado, horas_uso, limite_horas_mant
    FROM maquinas
    ORDER BY codigo_maquina;
END$$
DELIMITER ;

-- Ordenes Pendientes que todavia no estan en ningun lote (lista de P07)
DROP PROCEDURE IF EXISTS sp_listar_ordenes_pendientes;
DELIMITER $$
CREATE PROCEDURE sp_listar_ordenes_pendientes()
BEGIN
    SELECT o.orden_id, c.nombre AS cliente, b.peso_total_kg, b.total_piezas, o.fecha_compromiso, o.prioridad
    FROM ordenes_trabajo o
    INNER JOIN boletas_recoleccion b ON b.boleta_rec_id = o.boleta_rec_id
    INNER JOIN clientes c            ON c.cliente_id = b.cliente_id
    WHERE o.estado = 'Pendiente'
      AND NOT EXISTS (SELECT 1 FROM detalle_lote_ordenes d WHERE d.orden_id = o.orden_id)
    ORDER BY o.fecha_compromiso, o.orden_id;
END$$
DELIMITER ;

-- CU09 y CU10 (P07): registra el ciclo de lavado de una orden.
-- Crea el lote, le asigna la orden, guarda los consumos y calcula el costo:
-- costo_total = agua * 0.05 + energia * 0.25 + costo de quimicos (misma formula de consumo-costo)
-- La orden pasa a En proceso y a la maquina se le suman las horas del ciclo.
-- Regla 4: si la maquina llega a su limite de horas, pasa a en_mantenimiento
-- y se programa un mantenimiento preventivo automatico.
DROP PROCEDURE IF EXISTS sp_registrar_ciclo;
DELIMITER $$
CREATE PROCEDURE sp_registrar_ciclo(
    IN p_orden_id          INT,
    IN p_maquina_id        INT,
    IN p_programa          VARCHAR(50),
    IN p_peso_kg           DECIMAL(10,2),
    IN p_duracion_min      INT,
    IN p_agua_litros       DECIMAL(10,2),
    IN p_energia_kwh       DECIMAL(10,2),
    IN p_quimicos_cantidad DECIMAL(10,2),
    IN p_quimicos_unidad   VARCHAR(5),
    IN p_costo_quimicos    DECIMAL(10,2)
)
BEGIN
    DECLARE v_lote_id INT;
    DECLARE v_horas DECIMAL(10,2);
    DECLARE v_limite DECIMAL(10,2);
    DECLARE v_mant_id INT DEFAULT NULL;

    -- el codigo se arma con el id, por eso primero se guarda uno temporal
    INSERT INTO lotes_lavado (codigo_lote, maquina_id, estado, consumo_agua_litros, consumo_energia_kwh, costo_insumos, costo_total,
                              fecha_inicio, fecha_fin, programa, duracion_min, quimicos_cantidad, quimicos_unidad)
    VALUES (CONCAT('TMP-', UUID_SHORT()), p_maquina_id, 'en_proceso', p_agua_litros, p_energia_kwh, p_costo_quimicos,
            ROUND(p_agua_litros * 0.05 + p_energia_kwh * 0.25 + p_costo_quimicos, 2),
            NOW(), DATE_ADD(NOW(), INTERVAL p_duracion_min MINUTE), p_programa, p_duracion_min, p_quimicos_cantidad, p_quimicos_unidad);
    SET v_lote_id = LAST_INSERT_ID();
    UPDATE lotes_lavado SET codigo_lote = CONCAT('LOTE-', LPAD(v_lote_id, 3, '0')) WHERE lote_id = v_lote_id;

    INSERT INTO detalle_lote_ordenes (lote_id, orden_id, peso_kg) VALUES (v_lote_id, p_orden_id, p_peso_kg);
    UPDATE ordenes_trabajo SET estado = 'En proceso' WHERE orden_id = p_orden_id;

    -- horas de uso de la maquina
    UPDATE maquinas SET horas_uso = horas_uso + ROUND(p_duracion_min / 60, 2) WHERE maquina_id = p_maquina_id;
    SELECT horas_uso, limite_horas_mant INTO v_horas, v_limite FROM maquinas WHERE maquina_id = p_maquina_id;

    -- regla 4: llego al limite -> mantenimiento
    IF v_horas >= v_limite THEN
        UPDATE maquinas SET estado = 'en_mantenimiento' WHERE maquina_id = p_maquina_id;
        INSERT INTO mantenimientos (maquina_id, tipo, fecha_programada, horas_uso_al_momento, descripcion, estado)
        VALUES (p_maquina_id, 'Preventivo', CURDATE(), v_horas,
                CONCAT('Automatico: la maquina llego a ', v_horas, ' horas de uso (limite ', v_limite, ')'), 'Programado');
        SET v_mant_id = LAST_INSERT_ID();
    END IF;

    SELECT l.lote_id, l.codigo_lote, l.costo_total, v_horas AS horas_uso_maquina, v_limite AS limite_horas_mant,
           v_mant_id AS mantenimiento_id
    FROM lotes_lavado l WHERE l.lote_id = v_lote_id;
END$$
DELIMITER ;

-- Lista de lotes para P07: orden(es), maquina, peso, duracion, consumos y costo
DROP PROCEDURE IF EXISTS sp_listar_ciclos;
DELIMITER $$
CREATE PROCEDURE sp_listar_ciclos()
BEGIN
    SELECT l.lote_id, l.codigo_lote, l.estado, l.fecha_inicio, l.programa, l.duracion_min,
           (SELECT GROUP_CONCAT(d.orden_id ORDER BY d.orden_id) FROM detalle_lote_ordenes d WHERE d.lote_id = l.lote_id) AS ordenes,
           (SELECT COALESCE(SUM(d.peso_kg), 0) FROM detalle_lote_ordenes d WHERE d.lote_id = l.lote_id) AS peso_kg,
           m.codigo_maquina, m.nombre AS maquina,
           l.consumo_agua_litros, l.consumo_energia_kwh, l.quimicos_cantidad, l.quimicos_unidad,
           l.costo_insumos, l.costo_total
    FROM lotes_lavado l
    INNER JOIN maquinas m ON m.maquina_id = l.maquina_id
    ORDER BY l.lote_id DESC;
END$$
DELIMITER ;

-- Ordenes En proceso con su lote registrado en P07 (lista "Orden" de P08)
DROP PROCEDURE IF EXISTS sp_listar_ordenes_en_proceso;
DELIMITER $$
CREATE PROCEDURE sp_listar_ordenes_en_proceso()
BEGIN
    SELECT o.orden_id, c.nombre AS cliente, l.lote_id, l.codigo_lote, l.programa
    FROM ordenes_trabajo o
    INNER JOIN boletas_recoleccion b  ON b.boleta_rec_id = o.boleta_rec_id
    INNER JOIN clientes c             ON c.cliente_id = b.cliente_id
    INNER JOIN detalle_lote_ordenes d ON d.orden_id = o.orden_id
    INNER JOIN lotes_lavado l         ON l.lote_id = d.lote_id
    WHERE o.estado = 'En proceso' AND l.estado = 'en_proceso' AND l.programa IS NOT NULL
    ORDER BY o.orden_id;
END$$
DELIMITER ;

-- Etapas iniciadas desde P08 (con hora de inicio), con su lote, ordenes y operador
DROP PROCEDURE IF EXISTS sp_listar_etapas_control;
DELIMITER $$
CREATE PROCEDURE sp_listar_etapas_control()
BEGIN
    SELECT e.etapa_id, e.lote_id, l.codigo_lote,
           (SELECT GROUP_CONCAT(d.orden_id ORDER BY d.orden_id) FROM detalle_lote_ordenes d WHERE d.lote_id = e.lote_id) AS ordenes,
           e.nombre_etapa, e.estado, e.hora_inicio, e.hora_fin, e.operador_id, u.nombre_completo AS operador
    FROM etapas_produccion e
    INNER JOIN lotes_lavado l ON l.lote_id = e.lote_id
    LEFT JOIN usuarios u      ON u.usuario_id = e.operador_id
    WHERE e.activo = 1 AND e.hora_inicio IS NOT NULL
    ORDER BY e.hora_inicio DESC, e.etapa_id DESC
    LIMIT 200;
END$$
DELIMITER ;

-- Usuarios de planta activos (lista "Operador" de P08)
DROP PROCEDURE IF EXISTS sp_listar_operadores_planta;
DELIMITER $$
CREATE PROCEDURE sp_listar_operadores_planta()
BEGIN
    SELECT usuario_id, nombre_completo
    FROM usuarios
    WHERE rol_id = 3 AND activo = 1
    ORDER BY nombre_completo;
END$$
DELIMITER ;

-- CU11 (P08): inicia una etapa. Las etapas van en este orden:
-- Clasificación, Lavado, Secado, Planchado, Empaque. La hora la pone la base.
DROP PROCEDURE IF EXISTS sp_iniciar_etapa;
DELIMITER $$
CREATE PROCEDURE sp_iniciar_etapa(IN p_lote_id INT, IN p_etapa VARCHAR(20), IN p_operador_id INT)
BEGIN
    DECLARE v_estado VARCHAR(30) DEFAULT NULL;
    DECLARE v_programa VARCHAR(50) DEFAULT NULL;
    DECLARE v_pos INT DEFAULT 0;
    DECLARE v_anterior VARCHAR(20);
    DECLARE v_msg VARCHAR(200);

    SELECT estado, programa INTO v_estado, v_programa FROM lotes_lavado WHERE lote_id = p_lote_id;
    IF v_estado IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El lote no existe.';
    END IF;
    IF v_programa IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este lote no se registro en P07; sus etapas se manejan con lote/etapa/.';
    END IF;
    IF v_estado <> 'en_proceso' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El lote ya esta terminado.';
    END IF;

    SET v_pos = FIELD(p_etapa, 'Clasificación', 'Lavado', 'Secado', 'Planchado', 'Empaque');
    IF v_pos = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La etapa debe ser Clasificación, Lavado, Secado, Planchado o Empaque.';
    END IF;
    IF EXISTS (SELECT 1 FROM etapas_produccion WHERE lote_id = p_lote_id AND activo = 1 AND estado = 'en_proceso' AND hora_inicio IS NOT NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Primero finalice la etapa que esta en proceso en este lote.';
    END IF;
    IF EXISTS (SELECT 1 FROM etapas_produccion WHERE lote_id = p_lote_id AND activo = 1 AND nombre_etapa = p_etapa) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esa etapa ya se registro en este lote.';
    END IF;
    -- la etapa anterior tiene que estar completada
    IF v_pos > 1 THEN
        SET v_anterior = ELT(v_pos - 1, 'Clasificación', 'Lavado', 'Secado', 'Planchado', 'Empaque');
        IF NOT EXISTS (SELECT 1 FROM etapas_produccion WHERE lote_id = p_lote_id AND activo = 1
                       AND nombre_etapa = v_anterior AND estado = 'completada') THEN
            SET v_msg = CONCAT('Las etapas van en orden: primero debe finalizar la etapa ', v_anterior, '.');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM usuarios WHERE usuario_id = p_operador_id AND rol_id = 3 AND activo = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El operador debe ser un usuario activo de planta.';
    END IF;

    INSERT INTO etapas_produccion (lote_id, nombre_etapa, estado, es_reproceso, operador_id, hora_inicio)
    VALUES (p_lote_id, ELT(v_pos, 'Clasificación', 'Lavado', 'Secado', 'Planchado', 'Empaque'), 'en_proceso', 0, p_operador_id, NOW());

    SELECT LAST_INSERT_ID() AS etapa_id;
END$$
DELIMITER ;

-- CU11 (P08): finaliza una etapa (la hora la pone la base).
-- Si es Empaque, las ordenes del lote pasan a Terminada y el lote queda terminado.
DROP PROCEDURE IF EXISTS sp_finalizar_etapa;
DELIMITER $$
CREATE PROCEDURE sp_finalizar_etapa(IN p_etapa_id INT)
BEGIN
    DECLARE v_lote_id INT DEFAULT NULL;
    DECLARE v_nombre VARCHAR(60);
    DECLARE v_estado VARCHAR(30);
    DECLARE v_inicio DATETIME;

    SELECT lote_id, nombre_etapa, estado, hora_inicio INTO v_lote_id, v_nombre, v_estado, v_inicio
    FROM etapas_produccion WHERE etapa_id = p_etapa_id AND activo = 1;
    IF v_lote_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La etapa no existe.';
    END IF;
    IF v_inicio IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esta etapa no se inicio desde control de produccion.';
    END IF;
    IF v_estado <> 'en_proceso' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La etapa ya fue finalizada.';
    END IF;

    UPDATE etapas_produccion SET estado = 'completada', hora_fin = NOW() WHERE etapa_id = p_etapa_id;

    SET @ordenes_terminadas = 0;
    IF v_nombre = 'Empaque' THEN
        UPDATE ordenes_trabajo o
        INNER JOIN detalle_lote_ordenes d ON d.orden_id = o.orden_id
        SET o.estado = 'Terminada'
        WHERE d.lote_id = v_lote_id AND o.estado NOT IN ('Terminada', 'Entregada');
        SET @ordenes_terminadas = ROW_COUNT();
        UPDATE lotes_lavado SET estado = 'terminado', fecha_fin = COALESCE(fecha_fin, NOW()) WHERE lote_id = v_lote_id;
    END IF;

    SELECT p_etapa_id AS etapa_id, v_nombre AS etapa, @ordenes_terminadas AS ordenes_terminadas;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 4: Rutas, entregas y conciliación
-- ---------------------------------------------------------------------
-- Cambia solo la capacidad de un vehiculo
DROP PROCEDURE IF EXISTS sp_actualizar_capacidad_vehiculo;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_capacidad_vehiculo (IN `p_vehiculo_id` INT, IN `p_capacidad_kg` DECIMAL(8,2))   BEGIN
    UPDATE vehiculos SET capacidad_kg = p_capacidad_kg WHERE vehiculo_id = p_vehiculo_id;
END$$
DELIMITER ;

-- Pone la ruta En curso o Finalizada segun sus paradas pendientes
DROP PROCEDURE IF EXISTS sp_actualizar_estado_ruta;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_estado_ruta (IN `p_ruta_id` INT)   BEGIN
    DECLARE v_total INT DEFAULT 0;
    DECLARE v_pendientes INT DEFAULT 0;

    SELECT COUNT(*), COALESCE(SUM(estado = 'Pendiente'), 0)
    INTO v_total, v_pendientes
    FROM paradas_ruta WHERE ruta_id = p_ruta_id;

    IF v_total > 0 AND v_pendientes = 0 THEN
        UPDATE rutas SET estado = 'Finalizada' WHERE ruta_id = p_ruta_id;
    ELSEIF v_pendientes < v_total THEN
        UPDATE rutas SET estado = 'En curso' WHERE ruta_id = p_ruta_id AND estado = 'Planificada';
    END IF;
END$$
DELIMITER ;

-- Actualiza placa, tipo y capacidad de un vehiculo
DROP PROCEDURE IF EXISTS sp_actualizar_vehiculo;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_vehiculo (IN `p_vehiculo_id` INT, IN `p_placa` VARCHAR(15), IN `p_tipo` VARCHAR(30), IN `p_capacidad_kg` DECIMAL(8,2))   BEGIN
    UPDATE vehiculos
    SET placa = p_placa, tipo = p_tipo, capacidad_kg = p_capacidad_kg
    WHERE vehiculo_id = p_vehiculo_id;
END$$
DELIMITER ;

-- CU13: agrega la cantidad entregada de un tipo de prenda
DROP PROCEDURE IF EXISTS sp_agregar_detalle_entrega;
DELIMITER $$
CREATE PROCEDURE sp_agregar_detalle_entrega (IN `p_boleta_ent_id` INT, IN `p_tipo_prenda_id` INT, IN `p_cantidad` INT)   BEGIN
    DECLARE v_orden_id INT DEFAULT NULL;
    DECLARE v_estado   VARCHAR(15) DEFAULT NULL;

    SELECT orden_id, estado INTO v_orden_id, v_estado
    FROM boletas_entrega WHERE boleta_ent_id = p_boleta_ent_id;

    IF v_orden_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La boleta de entrega no existe.';
    END IF;
    IF v_estado <> 'Emitida' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se agrega detalle a una boleta Emitida.';
    END IF;
    IF p_cantidad IS NULL OR p_cantidad < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad entregada no puede ser negativa.';
    END IF;
    -- P09 campo 6: solo tipos de prenda recolectados en esa orden
    IF NOT EXISTS (SELECT 1 FROM ordenes_trabajo o
                   INNER JOIN detalle_recoleccion dr ON dr.boleta_rec_id = o.boleta_rec_id
                   WHERE o.orden_id = v_orden_id AND dr.tipo_prenda_id = p_tipo_prenda_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ese tipo de prenda no fue recolectado en esta orden.';
    END IF;
    IF EXISTS (SELECT 1 FROM detalle_entrega
               WHERE boleta_ent_id = p_boleta_ent_id AND tipo_prenda_id = p_tipo_prenda_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ese tipo de prenda ya fue registrado en la boleta.';
    END IF;

    INSERT INTO detalle_entrega (boleta_ent_id, tipo_prenda_id, cantidad)
    VALUES (p_boleta_ent_id, p_tipo_prenda_id, p_cantidad);
END$$
DELIMITER ;

-- CU12: agrega una parada a una ruta Planificada
DROP PROCEDURE IF EXISTS sp_agregar_parada;
DELIMITER $$
CREATE PROCEDURE sp_agregar_parada (IN `p_ruta_id` INT, IN `p_cliente_id` INT, IN `p_orden_id` INT, IN `p_orden_visita` INT, IN `p_tipo_parada` VARCHAR(15), IN `p_hora_estimada` TIME)   BEGIN
    DECLARE v_estado_ruta VARCHAR(15) DEFAULT NULL;

    SELECT estado INTO v_estado_ruta FROM rutas WHERE ruta_id = p_ruta_id;

    IF v_estado_ruta IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La ruta no existe.';
    END IF;

    IF v_estado_ruta <> 'Planificada' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se pueden agregar paradas a una ruta Planificada.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM clientes WHERE cliente_id = p_cliente_id AND activo = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cliente no existe o no esta activo.';
    END IF;

    IF p_tipo_parada NOT IN ('Recolección', 'Entrega') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de parada debe ser Recoleccion o Entrega.';
    END IF;

    IF p_orden_visita IS NULL OR p_orden_visita <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El orden de visita debe ser mayor que cero.';
    END IF;

    IF EXISTS (SELECT 1 FROM paradas_ruta WHERE ruta_id = p_ruta_id AND orden_visita = p_orden_visita) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya existe una parada con ese orden de visita en la ruta.';
    END IF;

    IF p_tipo_parada = 'Entrega' THEN
        IF p_orden_id IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una parada de entrega debe indicar la orden de trabajo.';
        END IF;
        -- DEPENDE de ordenes_trabajo y boletas_recoleccion (Modulos 2 y 3)
        IF NOT EXISTS (SELECT 1 FROM ordenes_trabajo o
                       INNER JOIN boletas_recoleccion b ON b.boleta_rec_id = o.boleta_rec_id
                       WHERE o.orden_id = p_orden_id AND b.cliente_id = p_cliente_id) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La orden no existe o no pertenece a ese cliente.';
        END IF;
        IF EXISTS (SELECT 1 FROM paradas_ruta WHERE orden_id = p_orden_id AND estado = 'Pendiente') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La orden ya esta programada en otra parada pendiente.';
        END IF;
    ELSE
        SET p_orden_id = NULL;  -- en recoleccion la orden aun no existe (la crea el Modulo 2)
    END IF;

    INSERT INTO paradas_ruta (ruta_id, cliente_id, orden_id, orden_visita, tipo_parada, hora_estimada, estado)
    VALUES (p_ruta_id, p_cliente_id, p_orden_id, p_orden_visita, p_tipo_parada, p_hora_estimada, 'Pendiente');

    SELECT LAST_INSERT_ID() AS parada_id;
END$$
DELIMITER ;

-- CU14: compara piezas recibidas contra entregadas de un cliente en un periodo
DROP PROCEDURE IF EXISTS sp_conciliar_entrega;
DELIMITER $$
CREATE PROCEDURE sp_conciliar_entrega (IN `p_cliente_id` INT, IN `p_fecha_inicio` DATE, IN `p_fecha_fin` DATE)   BEGIN
    IF p_fecha_inicio IS NULL OR p_fecha_fin IS NULL OR p_fecha_fin < p_fecha_inicio THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Periodo invalido: la fecha final no puede ser menor que la inicial.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM clientes WHERE cliente_id = p_cliente_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cliente no existe.';
    END IF;

    -- CU14 precondicion: existen entregas registradas del cliente
    IF NOT EXISTS (SELECT 1 FROM boletas_entrega be
                   INNER JOIN paradas_ruta p ON p.parada_id = be.parada_id
                   WHERE p.cliente_id = p_cliente_id AND be.estado = 'Firmada'
                     AND DATE(be.fecha_hora) BETWEEN p_fecha_inicio AND p_fecha_fin) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No hay entregas registradas del cliente en ese periodo.';
    END IF;

    INSERT INTO conciliaciones (orden_id, tipo_prenda_id, cant_recibida, cant_entregada, diferencia, fecha, estado)
    SELECT rec.orden_id,
           rec.tipo_prenda_id,
           rec.recibida,
           COALESCE(ent.entregada, 0),
           rec.recibida - COALESCE(ent.entregada, 0),
           NOW(),
           CASE WHEN rec.recibida - COALESCE(ent.entregada, 0) = 0
                THEN 'Conciliado' ELSE 'Diferencia' END
    FROM (SELECT be.orden_id, dr.tipo_prenda_id, SUM(dr.cantidad) AS recibida
          FROM boletas_entrega be
          INNER JOIN paradas_ruta p         ON p.parada_id = be.parada_id
          INNER JOIN ordenes_trabajo o      ON o.orden_id = be.orden_id
          INNER JOIN detalle_recoleccion dr ON dr.boleta_rec_id = o.boleta_rec_id
          WHERE p.cliente_id = p_cliente_id
            AND be.estado = 'Firmada'
            AND DATE(be.fecha_hora) BETWEEN p_fecha_inicio AND p_fecha_fin
          GROUP BY be.orden_id, dr.tipo_prenda_id) rec
    LEFT JOIN (SELECT be.orden_id, de.tipo_prenda_id, SUM(de.cantidad) AS entregada
               FROM boletas_entrega be
               INNER JOIN detalle_entrega de ON de.boleta_ent_id = be.boleta_ent_id
               WHERE be.estado = 'Firmada'
               GROUP BY be.orden_id, de.tipo_prenda_id) ent
           ON ent.orden_id = rec.orden_id AND ent.tipo_prenda_id = rec.tipo_prenda_id
    ON DUPLICATE KEY UPDATE
        cant_recibida  = VALUES(cant_recibida),
        cant_entregada = VALUES(cant_entregada),
        diferencia     = VALUES(diferencia),
        fecha          = VALUES(fecha),
        estado         = VALUES(estado);

    -- Devuelve el resultado completo para mostrarlo en P09 (CU14 paso 5)
    CALL sp_consultar_conciliacion(p_cliente_id, p_fecha_inicio, p_fecha_fin, 0);
END$$
DELIMITER ;

-- CU13: guarda la firma, cierra la boleta y marca la orden como Entregada
DROP PROCEDURE IF EXISTS sp_confirmar_entrega;
DELIMITER $$
CREATE PROCEDURE sp_confirmar_entrega (IN `p_boleta_ent_id` INT, IN `p_firma` BLOB, IN `p_observacion` VARCHAR(255))   BEGIN
    DECLARE v_parada_id   INT DEFAULT NULL;
    DECLARE v_orden_id    INT DEFAULT NULL;
    DECLARE v_estado      VARCHAR(15) DEFAULT NULL;
    DECLARE v_ruta_id     INT DEFAULT NULL;
    DECLARE v_tipos_rec   INT DEFAULT 0;
    DECLARE v_tipos_ent   INT DEFAULT 0;
    DECLARE v_total       INT DEFAULT 0;

    SELECT parada_id, orden_id, estado INTO v_parada_id, v_orden_id, v_estado
    FROM boletas_entrega WHERE boleta_ent_id = p_boleta_ent_id;

    IF v_parada_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La boleta de entrega no existe.';
    END IF;
    IF v_estado <> 'Emitida' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La boleta no esta en estado Emitida.';
    END IF;
    IF p_firma IS NULL OR LENGTH(p_firma) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sin la firma del cliente no se puede marcar la parada como Entregada.';
    END IF;

    SELECT COUNT(DISTINCT dr.tipo_prenda_id) INTO v_tipos_rec
    FROM ordenes_trabajo o
    INNER JOIN detalle_recoleccion dr ON dr.boleta_rec_id = o.boleta_rec_id
    WHERE o.orden_id = v_orden_id;

    SELECT COUNT(*), COALESCE(SUM(cantidad), 0) INTO v_tipos_ent, v_total
    FROM detalle_entrega WHERE boleta_ent_id = p_boleta_ent_id;

    IF v_tipos_ent <> v_tipos_rec THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Debe digitar la cantidad entregada de cada tipo de prenda recolectado.';
    END IF;

    UPDATE boletas_entrega
    SET firma_cliente = p_firma, total_piezas = v_total, estado = 'Firmada', fecha_hora = NOW()
    WHERE boleta_ent_id = p_boleta_ent_id;

    UPDATE paradas_ruta
    SET estado = 'Completada', hora_real = CURTIME(), observacion = p_observacion
    WHERE parada_id = v_parada_id;

    -- Tabla del Modulo 3: la orden pasa a Entregada (G6 4.7 estados de ordenes_trabajo)
    UPDATE ordenes_trabajo SET estado = 'Entregada' WHERE orden_id = v_orden_id;

    SELECT ruta_id INTO v_ruta_id FROM paradas_ruta WHERE parada_id = v_parada_id;
    CALL sp_actualizar_estado_ruta(v_ruta_id);
END$$
DELIMITER ;

-- Boleta de entrega con recibido, entregado y diferencia por prenda
DROP PROCEDURE IF EXISTS sp_consultar_boleta_entrega;
DELIMITER $$
CREATE PROCEDURE sp_consultar_boleta_entrega (IN `p_boleta_ent_id` INT)   BEGIN
    SELECT be.boleta_ent_id, be.orden_id, be.parada_id, be.conductor_id, be.fecha_hora, be.estado, be.total_piezas,
           cl.nombre AS cliente, r.nombre_ruta, p.observacion,
           o.boleta_rec_id, br.fecha_hora AS fecha_recoleccion, cl.cliente_id, cl.direccion,
           rec.tipo_prenda_id, tp.nombre AS tipo_prenda,
           rec.cant_recibida,
           COALESCE(de.cantidad, 0) AS cant_entregada,
           rec.cant_recibida - COALESCE(de.cantidad, 0) AS diferencia
    FROM boletas_entrega be
    INNER JOIN paradas_ruta p   ON p.parada_id  = be.parada_id
    INNER JOIN rutas r          ON r.ruta_id    = p.ruta_id
    INNER JOIN clientes cl      ON cl.cliente_id = p.cliente_id
    INNER JOIN ordenes_trabajo o ON o.orden_id  = be.orden_id
    INNER JOIN boletas_recoleccion br ON br.boleta_rec_id = o.boleta_rec_id
    INNER JOIN (SELECT boleta_rec_id, tipo_prenda_id, SUM(cantidad) AS cant_recibida
                FROM detalle_recoleccion
                GROUP BY boleta_rec_id, tipo_prenda_id) rec ON rec.boleta_rec_id = o.boleta_rec_id
    INNER JOIN tipos_prenda tp  ON tp.tipo_prenda_id = rec.tipo_prenda_id
    LEFT JOIN detalle_entrega de ON de.boleta_ent_id = be.boleta_ent_id
                                AND de.tipo_prenda_id = rec.tipo_prenda_id
    WHERE be.boleta_ent_id = p_boleta_ent_id
    ORDER BY tp.nombre;
END$$
DELIMITER ;

-- Firma del cliente en la boleta de entrega (Formato de impresion 2)
DROP PROCEDURE IF EXISTS sp_obtener_firma_entrega;
DELIMITER $$
CREATE PROCEDURE sp_obtener_firma_entrega(IN p_boleta_ent_id INT)
BEGIN
    SELECT firma_cliente FROM boletas_entrega WHERE boleta_ent_id = p_boleta_ent_id;
END$$
DELIMITER ;

-- Resultado de la conciliacion (todas o solo las que tienen diferencia)
DROP PROCEDURE IF EXISTS sp_consultar_conciliacion;
DELIMITER $$
CREATE PROCEDURE sp_consultar_conciliacion (IN `p_cliente_id` INT, IN `p_fecha_inicio` DATE, IN `p_fecha_fin` DATE, IN `p_solo_diferencias` TINYINT)   BEGIN
    SELECT c.conciliacion_id, c.orden_id, be.boleta_ent_id,
           DATE(be.fecha_hora) AS fecha_entrega,
           c.tipo_prenda_id, tp.nombre AS tipo_prenda,
           c.cant_recibida, c.cant_entregada, c.diferencia, c.estado,
           c.fecha AS fecha_conciliacion
    FROM conciliaciones c
    INNER JOIN boletas_entrega be ON be.orden_id = c.orden_id AND be.estado = 'Firmada'
    INNER JOIN paradas_ruta p     ON p.parada_id = be.parada_id
    INNER JOIN tipos_prenda tp    ON tp.tipo_prenda_id = c.tipo_prenda_id
    WHERE p.cliente_id = p_cliente_id
      AND DATE(be.fecha_hora) BETWEEN p_fecha_inicio AND p_fecha_fin
      AND (p_solo_diferencias = 0 OR c.diferencia <> 0)
    ORDER BY be.fecha_hora, c.orden_id, tp.nombre;
END$$
DELIMITER ;

-- Devuelve el conductor_id de un usuario
DROP PROCEDURE IF EXISTS sp_consultar_conductor_usuario;
DELIMITER $$
CREATE PROCEDURE sp_consultar_conductor_usuario (IN `p_usuario_id` INT)   BEGIN
    SELECT conductor_id FROM conductores WHERE usuario_id = p_usuario_id;
END$$
DELIMITER ;

-- Paradas de una ruta con piezas recibidas y entregadas
DROP PROCEDURE IF EXISTS sp_consultar_paradas_ruta;
DELIMITER $$
CREATE PROCEDURE sp_consultar_paradas_ruta (IN `p_ruta_id` INT)   BEGIN
    DECLARE v_tablas INT DEFAULT 0;

    SELECT COUNT(*) INTO v_tablas
    FROM information_schema.tables
    WHERE table_schema = DATABASE()
      AND table_name IN ('ordenes_trabajo', 'boletas_recoleccion', 'detalle_recoleccion');

    IF v_tablas = 3 THEN
        SELECT x.*,
               CASE WHEN x.tipo_parada = 'Entrega' AND x.piezas_entregadas IS NOT NULL
                    THEN x.piezas_recibidas - x.piezas_entregadas END AS diferencia
        FROM (
            SELECT p.parada_id, p.orden_visita AS parada, p.tipo_parada, cl.nombre AS cliente,
                   p.orden_id, p.hora_estimada, p.hora_real, p.estado,
                   CASE WHEN p.tipo_parada = 'Entrega' AND p.estado = 'Completada'   THEN 'Entregada'
                        WHEN p.tipo_parada = 'Entrega' AND p.estado = 'No realizada' THEN 'No entregada'
                        ELSE p.estado END AS estado_pantalla,
                   p.motivo_no_entrega, p.observacion,
                   CASE WHEN p.tipo_parada = 'Entrega' THEN
                            (SELECT SUM(dr.cantidad) FROM ordenes_trabajo o
                             INNER JOIN detalle_recoleccion dr ON dr.boleta_rec_id = o.boleta_rec_id
                             WHERE o.orden_id = p.orden_id)
                        ELSE
                            (SELECT SUM(br.total_piezas) FROM boletas_recoleccion br
                             WHERE br.parada_id = p.parada_id AND br.estado <> 'Anulada')
                   END AS piezas_recibidas,
                   (SELECT SUM(be.total_piezas) FROM boletas_entrega be
                    WHERE be.parada_id = p.parada_id AND be.estado = 'Firmada') AS piezas_entregadas
            FROM paradas_ruta p
            INNER JOIN clientes cl ON cl.cliente_id = p.cliente_id
            WHERE p.ruta_id = p_ruta_id
        ) x
        ORDER BY x.parada;
    ELSE
        SELECT p.parada_id, p.orden_visita AS parada, p.tipo_parada, cl.nombre AS cliente,
               p.orden_id, p.hora_estimada, p.hora_real, p.estado,
               CASE WHEN p.tipo_parada = 'Entrega' AND p.estado = 'Completada'   THEN 'Entregada'
                    WHEN p.tipo_parada = 'Entrega' AND p.estado = 'No realizada' THEN 'No entregada'
                    ELSE p.estado END AS estado_pantalla,
               p.motivo_no_entrega, p.observacion,
               NULL AS piezas_recibidas, NULL AS piezas_entregadas, NULL AS diferencia
        FROM paradas_ruta p
        INNER JOIN clientes cl ON cl.cliente_id = p.cliente_id
        WHERE p.ruta_id = p_ruta_id
        ORDER BY p.orden_visita;
    END IF;
END$$
DELIMITER ;

-- Consulta una parada por su id
DROP PROCEDURE IF EXISTS sp_consultar_parada_id;
DELIMITER $$
CREATE PROCEDURE sp_consultar_parada_id (IN `p_parada_id` INT)   BEGIN
    SELECT p.parada_id, p.ruta_id, p.cliente_id, cl.nombre AS cliente, p.orden_id,
           p.orden_visita, p.tipo_parada, p.hora_estimada, p.hora_real, p.estado,
           p.motivo_no_entrega, p.observacion,
           r.nombre_ruta, r.fecha, r.estado AS estado_ruta, r.conductor_id
    FROM paradas_ruta p
    INNER JOIN rutas r     ON r.ruta_id = p.ruta_id
    INNER JOIN clientes cl ON cl.cliente_id = p.cliente_id
    WHERE p.parada_id = p_parada_id;
END$$
DELIMITER ;

-- Prendas recolectadas de la orden de una parada de entrega
DROP PROCEDURE IF EXISTS sp_consultar_prendas_parada;
DELIMITER $$
CREATE PROCEDURE sp_consultar_prendas_parada (IN `p_parada_id` INT)   BEGIN
    SELECT dr.tipo_prenda_id, tp.nombre AS tipo_prenda, SUM(dr.cantidad) AS cant_recibida
    FROM paradas_ruta p
    INNER JOIN ordenes_trabajo o      ON o.orden_id = p.orden_id
    INNER JOIN detalle_recoleccion dr ON dr.boleta_rec_id = o.boleta_rec_id
    INNER JOIN tipos_prenda tp        ON tp.tipo_prenda_id = dr.tipo_prenda_id
    WHERE p.parada_id = p_parada_id
    GROUP BY dr.tipo_prenda_id, tp.nombre
    ORDER BY tp.nombre;
END$$
DELIMITER ;

-- Consulta una ruta por su id
DROP PROCEDURE IF EXISTS sp_consultar_ruta_id;
DELIMITER $$
CREATE PROCEDURE sp_consultar_ruta_id (IN `p_ruta_id` INT)   BEGIN
    SELECT r.ruta_id, r.nombre_ruta, r.fecha, r.hora_inicio, r.hora_fin, r.zona, r.estado,
           r.vehiculo_id, v.placa, r.conductor_id, u.nombre_completo AS conductor
    FROM rutas r
    INNER JOIN vehiculos v   ON v.vehiculo_id  = r.vehiculo_id
    INNER JOIN conductores c ON c.conductor_id = r.conductor_id
    INNER JOIN usuarios u    ON u.usuario_id   = c.usuario_id
    WHERE r.ruta_id = p_ruta_id;
END$$
DELIMITER ;

-- Consulta un vehiculo activo por su id
DROP PROCEDURE IF EXISTS sp_consultar_vehiculo_id;
DELIMITER $$
CREATE PROCEDURE sp_consultar_vehiculo_id (IN `p_vehiculo_id` INT)   BEGIN
    SELECT * FROM vehiculos WHERE vehiculo_id = p_vehiculo_id AND activo = 1;
END$$
DELIMITER ;

-- CU12: crea una ruta revisando horarios del vehiculo y del conductor
DROP PROCEDURE IF EXISTS sp_crear_ruta;
DELIMITER $$
CREATE PROCEDURE sp_crear_ruta (IN `p_nombre_ruta` VARCHAR(30), IN `p_fecha` DATE, IN `p_hora_inicio` TIME, IN `p_hora_fin` TIME, IN `p_zona` VARCHAR(50), IN `p_vehiculo_id` INT, IN `p_conductor_id` INT)   BEGIN
    IF p_hora_fin <= p_hora_inicio THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La hora de fin debe ser mayor que la hora de inicio.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM clientes WHERE zona = p_zona AND activo = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La zona no existe en los clientes activos.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM vehiculos WHERE vehiculo_id = p_vehiculo_id AND activo = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El vehiculo no existe o no esta en servicio.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM conductores c
                   INNER JOIN usuarios u ON u.usuario_id = c.usuario_id
                   WHERE c.conductor_id = p_conductor_id AND u.activo = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El conductor no existe o su usuario esta inactivo.';
    END IF;

    IF EXISTS (SELECT 1 FROM rutas WHERE nombre_ruta = p_nombre_ruta AND fecha = p_fecha) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya existe una ruta con ese nombre en esa fecha.';
    END IF;

    -- Dos horarios se cruzan si: inicio_nuevo < fin_existente Y fin_nuevo > inicio_existente
    IF EXISTS (SELECT 1 FROM rutas
               WHERE vehiculo_id = p_vehiculo_id AND fecha = p_fecha
                 AND p_hora_inicio < hora_fin AND p_hora_fin > hora_inicio) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El vehiculo ya tiene una ruta en ese horario. Elija otro.';
    END IF;

    IF EXISTS (SELECT 1 FROM rutas
               WHERE conductor_id = p_conductor_id AND fecha = p_fecha
                 AND p_hora_inicio < hora_fin AND p_hora_fin > hora_inicio) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El conductor ya tiene una ruta en ese horario. Elija otro.';
    END IF;

    INSERT INTO rutas (nombre_ruta, fecha, hora_inicio, hora_fin, zona, vehiculo_id, conductor_id, estado)
    VALUES (p_nombre_ruta, p_fecha, p_hora_inicio, p_hora_fin, p_zona, p_vehiculo_id, p_conductor_id, 'Planificada');

    SELECT LAST_INSERT_ID() AS ruta_id;
END$$
DELIMITER ;

-- Borrado logico: el vehiculo pasa a inactivo
DROP PROCEDURE IF EXISTS sp_desactivar_vehiculo;
DELIMITER $$
CREATE PROCEDURE sp_desactivar_vehiculo (IN `p_vehiculo_id` INT)   BEGIN
    UPDATE vehiculos SET activo = 0 WHERE vehiculo_id = p_vehiculo_id;
END$$
DELIMITER ;

-- Clientes activos (todos o de una zona)
DROP PROCEDURE IF EXISTS sp_listar_clientes_zona;
DELIMITER $$
CREATE PROCEDURE sp_listar_clientes_zona (IN `p_zona` VARCHAR(50))   BEGIN
    SELECT cliente_id, nombre, direccion, zona
    FROM clientes
    WHERE activo = 1 AND (p_zona IS NULL OR zona = p_zona)
    ORDER BY nombre;
END$$
DELIMITER ;

-- Conductores con usuario activo
DROP PROCEDURE IF EXISTS sp_listar_conductores;
DELIMITER $$
CREATE PROCEDURE sp_listar_conductores ()   BEGIN
    SELECT c.conductor_id, u.nombre_completo, c.licencia, c.telefono
    FROM conductores c
    INNER JOIN usuarios u ON u.usuario_id = c.usuario_id
    WHERE u.activo = 1
    ORDER BY u.nombre_completo;
END$$
DELIMITER ;

-- Ordenes Terminadas de un cliente que aun no estan en una parada pendiente
DROP PROCEDURE IF EXISTS sp_listar_ordenes_para_entrega;
DELIMITER $$
CREATE PROCEDURE sp_listar_ordenes_para_entrega (IN `p_cliente_id` INT)   BEGIN
    SELECT o.orden_id, o.fecha_compromiso, o.prioridad, b.total_piezas
    FROM ordenes_trabajo o
    INNER JOIN boletas_recoleccion b ON b.boleta_rec_id = o.boleta_rec_id
    WHERE b.cliente_id = p_cliente_id
      AND o.estado = 'Terminada'
      AND NOT EXISTS (SELECT 1 FROM paradas_ruta pr
                      WHERE pr.orden_id = o.orden_id AND pr.estado = 'Pendiente')
    ORDER BY o.fecha_compromiso;
END$$
DELIMITER ;

-- Rutas de una fecha (y de un conductor si se manda)
DROP PROCEDURE IF EXISTS sp_listar_rutas;
DELIMITER $$
CREATE PROCEDURE sp_listar_rutas (IN `p_fecha` DATE, IN `p_conductor_id` INT)   BEGIN
    SELECT r.ruta_id, r.nombre_ruta, r.fecha, r.hora_inicio, r.hora_fin, r.zona, r.estado,
           v.placa, u.nombre_completo AS conductor,
           (SELECT COUNT(*) FROM paradas_ruta p WHERE p.ruta_id = r.ruta_id) AS total_paradas
    FROM rutas r
    INNER JOIN vehiculos v   ON v.vehiculo_id  = r.vehiculo_id
    INNER JOIN conductores c ON c.conductor_id = r.conductor_id
    INNER JOIN usuarios u    ON u.usuario_id   = c.usuario_id
    WHERE r.fecha = p_fecha
      AND (p_conductor_id IS NULL OR r.conductor_id = p_conductor_id)
    ORDER BY r.hora_inicio;
END$$
DELIMITER ;

-- Vehiculos en servicio
DROP PROCEDURE IF EXISTS sp_listar_vehiculos_activos;
DELIMITER $$
CREATE PROCEDURE sp_listar_vehiculos_activos ()   BEGIN
    SELECT vehiculo_id, placa, tipo, capacidad_kg
    FROM vehiculos
    WHERE activo = 1
    ORDER BY placa;
END$$
DELIMITER ;

-- Zonas de los clientes activos
DROP PROCEDURE IF EXISTS sp_listar_zonas;
DELIMITER $$
CREATE PROCEDURE sp_listar_zonas ()   BEGIN
    SELECT DISTINCT zona
    FROM clientes
    WHERE activo = 1 AND zona IS NOT NULL AND zona <> ''
    ORDER BY zona;
END$$
DELIMITER ;

-- CU13 flujo alterno: la entrega no se pudo hacer (motivo obligatorio)
DROP PROCEDURE IF EXISTS sp_marcar_parada_no_entregada;
DELIMITER $$
CREATE PROCEDURE sp_marcar_parada_no_entregada (IN `p_parada_id` INT, IN `p_conductor_id` INT, IN `p_motivo` VARCHAR(30), IN `p_observacion` VARCHAR(255))   BEGIN
    DECLARE v_tipo           VARCHAR(15) DEFAULT NULL;
    DECLARE v_estado_parada  VARCHAR(15) DEFAULT NULL;
    DECLARE v_conductor_ruta INT DEFAULT NULL;
    DECLARE v_estado_ruta    VARCHAR(15) DEFAULT NULL;
    DECLARE v_ruta_id        INT DEFAULT NULL;

    SELECT p.tipo_parada, p.estado, r.conductor_id, r.estado, r.ruta_id
    INTO v_tipo, v_estado_parada, v_conductor_ruta, v_estado_ruta, v_ruta_id
    FROM paradas_ruta p
    INNER JOIN rutas r ON r.ruta_id = p.ruta_id
    WHERE p.parada_id = p_parada_id;

    IF v_tipo IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada no existe.';
    END IF;
    IF v_tipo <> 'Entrega' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada no es de entrega.';
    END IF;
    IF v_estado_parada <> 'Pendiente' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada ya fue atendida.';
    END IF;
    IF v_estado_ruta = 'Finalizada' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La ruta ya esta finalizada.';
    END IF;
    IF v_conductor_ruta <> p_conductor_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada no pertenece a una ruta de este conductor.';
    END IF;
    IF p_motivo IS NULL OR p_motivo NOT IN ('Cliente ausente', 'Local cerrado', 'Rechazó la entrega', 'Otro') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Motivo obligatorio: Cliente ausente, Local cerrado, Rechazo la entrega u Otro.';
    END IF;

    UPDATE paradas_ruta
    SET estado = 'No realizada', motivo_no_entrega = p_motivo,
        observacion = p_observacion, hora_real = CURTIME()
    WHERE parada_id = p_parada_id;

    CALL sp_actualizar_estado_ruta(v_ruta_id);
END$$
DELIMITER ;

-- CU13: crea la boleta de entrega de una parada (la orden debe estar Terminada)
DROP PROCEDURE IF EXISTS sp_registrar_boleta_entrega;
DELIMITER $$
CREATE PROCEDURE sp_registrar_boleta_entrega (IN `p_parada_id` INT, IN `p_conductor_id` INT)   BEGIN
    DECLARE v_tipo           VARCHAR(15) DEFAULT NULL;
    DECLARE v_estado_parada  VARCHAR(15) DEFAULT NULL;
    DECLARE v_orden_id       INT DEFAULT NULL;
    DECLARE v_conductor_ruta INT DEFAULT NULL;
    DECLARE v_estado_ruta    VARCHAR(15) DEFAULT NULL;
    DECLARE v_estado_orden   VARCHAR(20) DEFAULT NULL;

    SELECT p.tipo_parada, p.estado, p.orden_id, r.conductor_id, r.estado
    INTO v_tipo, v_estado_parada, v_orden_id, v_conductor_ruta, v_estado_ruta
    FROM paradas_ruta p
    INNER JOIN rutas r ON r.ruta_id = p.ruta_id
    WHERE p.parada_id = p_parada_id;

    IF v_tipo IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada no existe.';
    END IF;
    IF v_tipo <> 'Entrega' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada no es de entrega.';
    END IF;
    IF v_estado_parada <> 'Pendiente' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada ya fue atendida.';
    END IF;
    IF v_estado_ruta = 'Finalizada' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La ruta ya esta finalizada.';
    END IF;
    IF v_conductor_ruta <> p_conductor_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La parada no pertenece a una ruta de este conductor.';
    END IF;

    -- DEPENDE de ordenes_trabajo (Modulo 3). "Empacada" = estado Terminada (CU11 postcondicion)
    SELECT estado INTO v_estado_orden FROM ordenes_trabajo WHERE orden_id = v_orden_id;
    IF v_estado_orden IS NULL OR v_estado_orden <> 'Terminada' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La orden todavia no esta empacada (estado Terminada).';
    END IF;

    IF EXISTS (SELECT 1 FROM boletas_entrega WHERE orden_id = v_orden_id AND estado <> 'Anulada') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La orden ya tiene una boleta de entrega.';
    END IF;

    INSERT INTO boletas_entrega (orden_id, parada_id, conductor_id, fecha_hora, total_piezas, estado)
    VALUES (v_orden_id, p_parada_id, p_conductor_id, NOW(), 0, 'Emitida');

    SELECT LAST_INSERT_ID() AS boleta_ent_id;
END$$
DELIMITER ;

-- Recalcula los totales de una factura:
-- subtotal = suma de sus detalles activos, descuento = compensaciones de reclamos aplicados (no anulados),
-- impuesto = 15% (ISV) sobre (subtotal - descuento), total = subtotal - descuento + impuesto
DROP PROCEDURE IF EXISTS sp_recalcular_factura;
DELIMITER $$
CREATE PROCEDURE sp_recalcular_factura(IN p_factura_id INT)
BEGIN
    UPDATE facturas
    SET subtotal = (SELECT IFNULL(SUM(monto), 0) FROM detalle_factura WHERE factura_id = p_factura_id AND activo = 1),
        descuento_reclamos = (SELECT IFNULL(SUM(monto_compensacion), 0) FROM reclamos WHERE factura_id = p_factura_id AND estado <> 'Anulado')
    WHERE factura_id = p_factura_id;

    UPDATE facturas
    SET impuesto = ROUND(GREATEST(subtotal - descuento_reclamos, 0) * 0.15, 2),
        total = GREATEST(subtotal - descuento_reclamos, 0) + ROUND(GREATEST(subtotal - descuento_reclamos, 0) * 0.15, 2)
    WHERE factura_id = p_factura_id;
END$$
DELIMITER ;

-- Registra un reclamo (estado inicial: Abierto) y devuelve el id generado
DROP PROCEDURE IF EXISTS sp_registrar_reclamo;
DELIMITER $$
CREATE PROCEDURE sp_registrar_reclamo(
    IN p_cliente_id     INT,
    IN p_boleta_ent_id  INT,
    IN p_orden_id       INT,
    IN p_tipo_prenda_id INT,
    IN p_tipo_reclamo   VARCHAR(20),
    IN p_cantidad       INT,
    IN p_descripcion    VARCHAR(255),
    IN p_evidencia      VARCHAR(255),
    IN p_fecha_registro DATETIME
)
BEGIN
    INSERT INTO reclamos (cliente_id, boleta_ent_id, orden_id, tipo_prenda_id, tipo_reclamo, cantidad, descripcion, evidencia, fecha_registro, estado)
    VALUES (p_cliente_id, p_boleta_ent_id, p_orden_id, p_tipo_prenda_id, p_tipo_reclamo, p_cantidad, p_descripcion, p_evidencia, p_fecha_registro, 'Abierto');

    SELECT LAST_INSERT_ID() AS reclamo_id;
END$$
DELIMITER ;

-- Lista todos los reclamos con el nombre del cliente y de la prenda
DROP PROCEDURE IF EXISTS sp_listar_reclamos;
DELIMITER $$
CREATE PROCEDURE sp_listar_reclamos()
BEGIN
    SELECT r.*, c.nombre AS cliente, tp.nombre AS prenda
    FROM reclamos r
    INNER JOIN clientes c ON c.cliente_id = r.cliente_id
    INNER JOIN tipos_prenda tp ON tp.tipo_prenda_id = r.tipo_prenda_id
    ORDER BY r.reclamo_id DESC;
END$$
DELIMITER ;

-- Consulta un reclamo por su id
DROP PROCEDURE IF EXISTS sp_consultar_reclamo;
DELIMITER $$
CREATE PROCEDURE sp_consultar_reclamo(IN p_reclamo_id INT)
BEGIN
    SELECT r.*, c.nombre AS cliente, tp.nombre AS prenda
    FROM reclamos r
    INNER JOIN clientes c ON c.cliente_id = r.cliente_id
    INNER JOIN tipos_prenda tp ON tp.tipo_prenda_id = r.tipo_prenda_id
    WHERE r.reclamo_id = p_reclamo_id;
END$$
DELIMITER ;

-- Actualiza un reclamo. Si pasa a Cerrado guarda la fecha de resolución.
-- Si tiene factura, recalcula la factura para aplicar el descuento.
DROP PROCEDURE IF EXISTS sp_actualizar_reclamo;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_reclamo(
    IN p_reclamo_id         INT,
    IN p_tipo_reclamo       VARCHAR(20),
    IN p_cantidad           INT,
    IN p_descripcion        VARCHAR(255),
    IN p_evidencia          VARCHAR(255),
    IN p_resolucion         VARCHAR(255),
    IN p_monto_compensacion DECIMAL(10,2),
    IN p_factura_id         INT,
    IN p_estado             VARCHAR(15)
)
BEGIN
    DECLARE v_factura_anterior INT;
    SELECT factura_id INTO v_factura_anterior FROM reclamos WHERE reclamo_id = p_reclamo_id;

    UPDATE reclamos
    SET tipo_reclamo = p_tipo_reclamo,
        cantidad = p_cantidad,
        descripcion = p_descripcion,
        evidencia = p_evidencia,
        resolucion = p_resolucion,
        monto_compensacion = p_monto_compensacion,
        factura_id = p_factura_id,
        estado = p_estado,
        fecha_resolucion = IF(p_estado = 'Cerrado', IFNULL(fecha_resolucion, NOW()), NULL)
    WHERE reclamo_id = p_reclamo_id;

    IF v_factura_anterior IS NOT NULL THEN
        CALL sp_recalcular_factura(v_factura_anterior);
    END IF;
    IF p_factura_id IS NOT NULL THEN
        CALL sp_recalcular_factura(p_factura_id);
    END IF;
END$$
DELIMITER ;

-- Borrado lógico: el reclamo pasa a estado Anulado
DROP PROCEDURE IF EXISTS sp_eliminar_reclamo;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_reclamo(IN p_reclamo_id INT)
BEGIN
    UPDATE reclamos SET estado = 'Anulado' WHERE reclamo_id = p_reclamo_id AND estado <> 'Anulado';
END$$
DELIMITER ;

-- Registra la factura del mes (totales en 0, se llenan con los detalles).
-- La fecha de vencimiento se calcula con los días de crédito del contrato.
DROP PROCEDURE IF EXISTS sp_registrar_factura;
DELIMITER $$
CREATE PROCEDURE sp_registrar_factura(
    IN p_cliente_id    INT,
    IN p_contrato_id   INT,
    IN p_periodo_mes   INT,
    IN p_periodo_anio  INT,
    IN p_fecha_emision DATE
)
BEGIN
    INSERT INTO facturas (cliente_id, contrato_id, periodo_mes, periodo_anio, fecha_emision, fecha_vencimiento, estado)
    SELECT p_cliente_id, p_contrato_id, p_periodo_mes, p_periodo_anio, p_fecha_emision,
           DATE_ADD(p_fecha_emision, INTERVAL dias_credito DAY), 'Emitida'
    FROM contratos WHERE contrato_id = p_contrato_id;

    SELECT LAST_INSERT_ID() AS factura_id;
END$$
DELIMITER ;

-- Lista todas las facturas con el nombre del cliente
DROP PROCEDURE IF EXISTS sp_listar_facturas;
DELIMITER $$
CREATE PROCEDURE sp_listar_facturas()
BEGIN
    SELECT f.*, c.nombre AS cliente
    FROM facturas f
    INNER JOIN clientes c ON c.cliente_id = f.cliente_id
    ORDER BY f.periodo_anio DESC, f.periodo_mes DESC;
END$$
DELIMITER ;

-- Consulta una factura por su id
DROP PROCEDURE IF EXISTS sp_consultar_factura;
DELIMITER $$
CREATE PROCEDURE sp_consultar_factura(IN p_factura_id INT)
BEGIN
    SELECT f.*, c.nombre AS cliente
    FROM facturas f
    INNER JOIN clientes c ON c.cliente_id = f.cliente_id
    WHERE f.factura_id = p_factura_id;
END$$
DELIMITER ;

-- Actualiza la fecha de emisión y el estado de una factura
DROP PROCEDURE IF EXISTS sp_actualizar_factura;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_factura(
    IN p_factura_id    INT,
    IN p_fecha_emision DATE,
    IN p_estado        VARCHAR(15)
)
BEGIN
    UPDATE facturas f
    INNER JOIN contratos ct ON ct.contrato_id = f.contrato_id
    SET f.fecha_emision = p_fecha_emision,
        f.fecha_vencimiento = DATE_ADD(p_fecha_emision, INTERVAL ct.dias_credito DAY),
        f.estado = p_estado
    WHERE f.factura_id = p_factura_id;
END$$
DELIMITER ;

-- Borrado lógico: la factura pasa a estado Anulada (solo si no tiene detalles ni reclamos)
DROP PROCEDURE IF EXISTS sp_eliminar_factura;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_factura(IN p_factura_id INT)
BEGIN
    UPDATE facturas SET estado = 'Anulada' WHERE factura_id = p_factura_id AND estado <> 'Anulada';
END$$
DELIMITER ;

-- Registra un detalle. El monto se calcula según el tipo de tarifa del contrato:
-- Por kilogramo = peso_kg * tarifa, Por pieza = cantidad * tarifa
DROP PROCEDURE IF EXISTS sp_registrar_detalle_factura;
DELIMITER $$
CREATE PROCEDURE sp_registrar_detalle_factura(
    IN p_factura_id      INT,
    IN p_boleta_ent_id   INT,
    IN p_tipo_prenda_id  INT,
    IN p_cantidad        INT,
    IN p_peso_kg         DECIMAL(8,2),
    IN p_tarifa_aplicada DECIMAL(10,2)
)
BEGIN
    DECLARE v_tipo_tarifa VARCHAR(15);
    DECLARE v_id INT;

    SELECT ct.tipo_tarifa INTO v_tipo_tarifa
    FROM facturas f INNER JOIN contratos ct ON ct.contrato_id = f.contrato_id
    WHERE f.factura_id = p_factura_id;

    INSERT INTO detalle_factura (factura_id, boleta_ent_id, tipo_prenda_id, cantidad, peso_kg, tarifa_aplicada, monto)
    VALUES (p_factura_id, p_boleta_ent_id, p_tipo_prenda_id, p_cantidad, p_peso_kg, p_tarifa_aplicada,
            IF(v_tipo_tarifa = 'Por pieza', p_cantidad * p_tarifa_aplicada, p_peso_kg * p_tarifa_aplicada));

    SET v_id = LAST_INSERT_ID();
    CALL sp_recalcular_factura(p_factura_id);
    SELECT v_id AS detalle_fac_id;
END$$
DELIMITER ;

-- Lista los detalles activos con el nombre de la prenda
DROP PROCEDURE IF EXISTS sp_listar_detalle_factura;
DELIMITER $$
CREATE PROCEDURE sp_listar_detalle_factura()
BEGIN
    SELECT d.*, tp.nombre AS prenda
    FROM detalle_factura d
    INNER JOIN tipos_prenda tp ON tp.tipo_prenda_id = d.tipo_prenda_id
    WHERE d.activo = 1
    ORDER BY d.factura_id, d.detalle_fac_id;
END$$
DELIMITER ;

-- Consulta un detalle activo por su id
DROP PROCEDURE IF EXISTS sp_consultar_detalle_factura;
DELIMITER $$
CREATE PROCEDURE sp_consultar_detalle_factura(IN p_detalle_fac_id INT)
BEGIN
    SELECT d.*, tp.nombre AS prenda
    FROM detalle_factura d
    INNER JOIN tipos_prenda tp ON tp.tipo_prenda_id = d.tipo_prenda_id
    WHERE d.detalle_fac_id = p_detalle_fac_id AND d.activo = 1;
END$$
DELIMITER ;

-- Actualiza cantidad, peso y tarifa de un detalle, recalcula su monto y la factura
DROP PROCEDURE IF EXISTS sp_actualizar_detalle_factura;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_detalle_factura(
    IN p_detalle_fac_id  INT,
    IN p_cantidad        INT,
    IN p_peso_kg         DECIMAL(8,2),
    IN p_tarifa_aplicada DECIMAL(10,2)
)
BEGIN
    DECLARE v_factura_id INT;
    DECLARE v_tipo_tarifa VARCHAR(15);

    SELECT d.factura_id, ct.tipo_tarifa INTO v_factura_id, v_tipo_tarifa
    FROM detalle_factura d
    INNER JOIN facturas f ON f.factura_id = d.factura_id
    INNER JOIN contratos ct ON ct.contrato_id = f.contrato_id
    WHERE d.detalle_fac_id = p_detalle_fac_id;

    UPDATE detalle_factura
    SET cantidad = p_cantidad,
        peso_kg = p_peso_kg,
        tarifa_aplicada = p_tarifa_aplicada,
        monto = IF(v_tipo_tarifa = 'Por pieza', p_cantidad * p_tarifa_aplicada, p_peso_kg * p_tarifa_aplicada)
    WHERE detalle_fac_id = p_detalle_fac_id;

    CALL sp_recalcular_factura(v_factura_id);
END$$
DELIMITER ;

-- Borrado lógico de un detalle y recalcula la factura
DROP PROCEDURE IF EXISTS sp_eliminar_detalle_factura;
DELIMITER $$
CREATE PROCEDURE sp_eliminar_detalle_factura(IN p_detalle_fac_id INT)
BEGIN
    DECLARE v_factura_id INT;
    SELECT factura_id INTO v_factura_id FROM detalle_factura WHERE detalle_fac_id = p_detalle_fac_id;

    UPDATE detalle_factura SET activo = 0 WHERE detalle_fac_id = p_detalle_fac_id AND activo = 1;

    CALL sp_recalcular_factura(v_factura_id);
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 5: Portal del cliente (CU17, pantalla P13)
-- El cliente_id siempre viene del token, nunca del navegador
-- ---------------------------------------------------------------------

-- Facturas del cliente en un periodo (sin las anuladas).
-- Una factura entra si el mes facturado cae dentro de las fechas elegidas
DROP PROCEDURE IF EXISTS sp_portal_facturas;
DELIMITER $$
CREATE PROCEDURE sp_portal_facturas(IN p_cliente_id INT, IN p_fecha_inicio DATE, IN p_fecha_fin DATE)
BEGIN
    SELECT f.factura_id, f.periodo_mes, f.periodo_anio, f.fecha_emision, f.fecha_vencimiento,
           f.subtotal, f.descuento_reclamos, f.impuesto, f.total, f.estado
    FROM facturas f
    WHERE f.cliente_id = p_cliente_id
      AND f.estado <> 'Anulada'
      AND DATE(CONCAT(f.periodo_anio, '-', LPAD(f.periodo_mes, 2, '0'), '-01'))
          BETWEEN DATE_FORMAT(p_fecha_inicio, '%Y-%m-01') AND p_fecha_fin
    ORDER BY f.periodo_anio DESC, f.periodo_mes DESC;
END$$
DELIMITER ;

-- Encabezado de una factura, solo si es de ese cliente
DROP PROCEDURE IF EXISTS sp_portal_factura;
DELIMITER $$
CREATE PROCEDURE sp_portal_factura(IN p_cliente_id INT, IN p_factura_id INT)
BEGIN
    SELECT f.factura_id, f.periodo_mes, f.periodo_anio, f.fecha_emision, f.fecha_vencimiento,
           f.subtotal, f.descuento_reclamos, f.impuesto, f.total, f.estado,
           c.nombre AS cliente, c.rtn, ct.tipo_tarifa
    FROM facturas f
    INNER JOIN clientes c   ON c.cliente_id = f.cliente_id
    INNER JOIN contratos ct ON ct.contrato_id = f.contrato_id
    WHERE f.factura_id = p_factura_id AND f.cliente_id = p_cliente_id AND f.estado <> 'Anulada';
END$$
DELIMITER ;

-- Encabezado de la factura para imprimir (Formato de impresion 3): P11 y P13
DROP PROCEDURE IF EXISTS sp_factura_imprimir;
DELIMITER $$
CREATE PROCEDURE sp_factura_imprimir(IN p_factura_id INT)
BEGIN
    SELECT f.factura_id, f.cliente_id, f.periodo_mes, f.periodo_anio, f.fecha_emision, f.fecha_vencimiento,
           f.subtotal, f.descuento_reclamos, f.impuesto, f.total, f.estado,
           c.nombre AS cliente, c.rtn, c.direccion, c.telefono, c.correo,
           ct.contrato_id, ct.tipo_tarifa, ct.dias_credito
    FROM facturas f
    INNER JOIN clientes c   ON c.cliente_id = f.cliente_id
    INNER JOIN contratos ct ON ct.contrato_id = f.contrato_id
    WHERE f.factura_id = p_factura_id AND f.estado <> 'Anulada';
END$$
DELIMITER ;

-- Detalle de servicios de una factura (lineas activas)
DROP PROCEDURE IF EXISTS sp_portal_detalle_factura;
DELIMITER $$
CREATE PROCEDURE sp_portal_detalle_factura(IN p_factura_id INT)
BEGIN
    SELECT d.detalle_fac_id, d.boleta_ent_id, DATE(be.fecha_hora) AS fecha_entrega,
           tp.nombre AS prenda, d.cantidad, d.peso_kg, d.tarifa_aplicada, d.monto
    FROM detalle_factura d
    INNER JOIN tipos_prenda tp    ON tp.tipo_prenda_id = d.tipo_prenda_id
    INNER JOIN boletas_entrega be ON be.boleta_ent_id = d.boleta_ent_id
    WHERE d.factura_id = p_factura_id AND d.activo = 1
    ORDER BY d.detalle_fac_id;
END$$
DELIMITER ;

-- Reclamos que se descontaron en una factura
DROP PROCEDURE IF EXISTS sp_portal_reclamos_factura;
DELIMITER $$
CREATE PROCEDURE sp_portal_reclamos_factura(IN p_factura_id INT)
BEGIN
    SELECT r.reclamo_id, r.tipo_reclamo, tp.nombre AS prenda, r.cantidad, r.monto_compensacion
    FROM reclamos r
    INNER JOIN tipos_prenda tp ON tp.tipo_prenda_id = r.tipo_prenda_id
    WHERE r.factura_id = p_factura_id AND r.estado <> 'Anulado'
    ORDER BY r.reclamo_id;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 5: Dashboard de KPIs (CU18, pantalla P12)
-- Todo sale de las tablas que ya existen. p_cliente_id NULL = todos los clientes
-- ---------------------------------------------------------------------

-- Indicadores rapidos del menu P02 (solo lectura)
DROP PROCEDURE IF EXISTS sp_indicadores_menu;
DELIMITER $$
CREATE PROCEDURE sp_indicadores_menu()
BEGIN
    SELECT
        (SELECT COUNT(*) FROM boletas_recoleccion
         WHERE DATE(fecha_hora) = CURDATE() AND estado <> 'Anulada') AS recolecciones_hoy,
        (SELECT COUNT(*) FROM lotes_lavado WHERE estado = 'en_proceso') AS lotes_en_proceso,
        (SELECT COUNT(*) FROM paradas_ruta WHERE tipo_parada = 'Entrega' AND estado = 'Pendiente') AS entregas_pendientes,
        (SELECT COUNT(*) FROM reclamos WHERE estado IN ('Abierto', 'En revisión')) AS reclamos_abiertos;
END$$
DELIMITER ;

-- Tarjetas: productividad y consumos por kg de los lotes TERMINADOS del periodo
-- productividad = kg lavados / horas que duraron los lotes (no guardamos horas por persona)
-- agua, energia y quimicos = lo que se gasto en los lotes / kg lavados
-- Si se elige un cliente, solo cuentan los lotes donde se lavo ropa de ese cliente
DROP PROCEDURE IF EXISTS sp_kpi_tarjetas;
DELIMITER $$
CREATE PROCEDURE sp_kpi_tarjetas(IN p_cliente_id INT, IN p_fecha_inicio DATE, IN p_fecha_fin DATE)
BEGIN
    SELECT COUNT(*) AS lotes,
           COALESCE(SUM(x.kg), 0) AS kg_lavados,
           ROUND(COALESCE(SUM(TIMESTAMPDIFF(MINUTE, l.fecha_inicio, l.fecha_fin)) / 60, 0), 2) AS horas_lavado,
           ROUND(COALESCE(SUM(x.kg) / NULLIF(SUM(TIMESTAMPDIFF(MINUTE, l.fecha_inicio, l.fecha_fin)) / 60, 0), 0), 2) AS productividad_kg_hora,
           ROUND(COALESCE(SUM(l.consumo_agua_litros) / NULLIF(SUM(x.kg), 0), 0), 2) AS agua_litros_kg,
           ROUND(COALESCE(SUM(l.consumo_energia_kwh) / NULLIF(SUM(x.kg), 0), 0), 2) AS energia_kwh_kg,
           ROUND(COALESCE(SUM(l.costo_insumos) / NULLIF(SUM(x.kg), 0), 0), 2) AS quimicos_lempiras_kg
    FROM lotes_lavado l
    INNER JOIN (SELECT lote_id, SUM(peso_kg) AS kg FROM detalle_lote_ordenes GROUP BY lote_id) x ON x.lote_id = l.lote_id
    WHERE l.estado = 'terminado' AND l.fecha_fin IS NOT NULL
      AND DATE(l.fecha_inicio) BETWEEN p_fecha_inicio AND p_fecha_fin
      AND (p_cliente_id IS NULL OR EXISTS (
            SELECT 1 FROM detalle_lote_ordenes d
            INNER JOIN ordenes_trabajo o     ON o.orden_id = d.orden_id
            INNER JOIN boletas_recoleccion b ON b.boleta_rec_id = o.boleta_rec_id
            WHERE d.lote_id = l.lote_id AND b.cliente_id = p_cliente_id));
END$$
DELIMITER ;

-- Tabla comparativa: una fila por cliente activo
-- reproceso    = % de las etapas que fueron reproceso, en los lotes donde se lavo ropa del cliente
-- reclamos     = piezas reclamadas (sin anulados) / piezas entregadas * 1000
-- puntualidad  = % de entregas hechas a mas tardar en la fecha de compromiso de la orden
-- margen       = lo facturado sin ISV (subtotal - descuento) - costo de sus lotes
--                (el costo de cada lote se reparte segun los kg de cada cliente)
DROP PROCEDURE IF EXISTS sp_kpi_clientes;
DELIMITER $$
CREATE PROCEDURE sp_kpi_clientes(IN p_cliente_id INT, IN p_fecha_inicio DATE, IN p_fecha_fin DATE)
BEGIN
    SELECT k.cliente_id, k.cliente,
           k.etapas, k.etapas_reproceso,
           ROUND(COALESCE(k.etapas_reproceso / NULLIF(k.etapas, 0) * 100, 0), 2) AS tasa_reproceso,
           k.piezas_entregadas, k.piezas_reclamadas,
           ROUND(COALESCE(k.piezas_reclamadas / NULLIF(k.piezas_entregadas, 0) * 1000, 0), 2) AS reclamos_por_mil,
           k.entregas, k.entregas_a_tiempo,
           ROUND(COALESCE(k.entregas_a_tiempo / NULLIF(k.entregas, 0) * 100, 0), 2) AS puntualidad,
           ROUND(k.ingresos, 2) AS ingresos, ROUND(k.costo, 2) AS costo,
           ROUND(k.ingresos - k.costo, 2) AS margen,
           ROUND(COALESCE((k.ingresos - k.costo) / NULLIF(k.ingresos, 0) * 100, 0), 2) AS margen_porcentaje
    FROM (
        SELECT c.cliente_id, c.nombre AS cliente,
               -- etapas de los lotes del periodo donde estuvo ropa del cliente
               (SELECT COUNT(*) FROM etapas_produccion e
                WHERE e.activo = 1 AND e.lote_id IN (SELECT d.lote_id FROM detalle_lote_ordenes d
                      INNER JOIN ordenes_trabajo o     ON o.orden_id = d.orden_id
                      INNER JOIN boletas_recoleccion b ON b.boleta_rec_id = o.boleta_rec_id
                      INNER JOIN lotes_lavado l        ON l.lote_id = d.lote_id
                      WHERE b.cliente_id = c.cliente_id AND DATE(l.fecha_inicio) BETWEEN p_fecha_inicio AND p_fecha_fin)) AS etapas,
               (SELECT COALESCE(SUM(e.es_reproceso), 0) FROM etapas_produccion e
                WHERE e.activo = 1 AND e.lote_id IN (SELECT d.lote_id FROM detalle_lote_ordenes d
                      INNER JOIN ordenes_trabajo o     ON o.orden_id = d.orden_id
                      INNER JOIN boletas_recoleccion b ON b.boleta_rec_id = o.boleta_rec_id
                      INNER JOIN lotes_lavado l        ON l.lote_id = d.lote_id
                      WHERE b.cliente_id = c.cliente_id AND DATE(l.fecha_inicio) BETWEEN p_fecha_inicio AND p_fecha_fin)) AS etapas_reproceso,
               -- piezas entregadas en el periodo (boletas firmadas)
               (SELECT COALESCE(SUM(be.total_piezas), 0) FROM boletas_entrega be
                INNER JOIN paradas_ruta p ON p.parada_id = be.parada_id
                WHERE p.cliente_id = c.cliente_id AND be.estado = 'Firmada'
                  AND DATE(be.fecha_hora) BETWEEN p_fecha_inicio AND p_fecha_fin) AS piezas_entregadas,
               -- piezas reclamadas en el periodo
               (SELECT COALESCE(SUM(r.cantidad), 0) FROM reclamos r
                WHERE r.cliente_id = c.cliente_id AND r.estado <> 'Anulado'
                  AND DATE(r.fecha_registro) BETWEEN p_fecha_inicio AND p_fecha_fin) AS piezas_reclamadas,
               -- entregas del periodo y cuantas llegaron a tiempo
               (SELECT COUNT(*) FROM boletas_entrega be
                INNER JOIN paradas_ruta p ON p.parada_id = be.parada_id
                WHERE p.cliente_id = c.cliente_id AND be.estado = 'Firmada'
                  AND DATE(be.fecha_hora) BETWEEN p_fecha_inicio AND p_fecha_fin) AS entregas,
               (SELECT COUNT(*) FROM boletas_entrega be
                INNER JOIN paradas_ruta p    ON p.parada_id = be.parada_id
                INNER JOIN ordenes_trabajo o ON o.orden_id = be.orden_id
                WHERE p.cliente_id = c.cliente_id AND be.estado = 'Firmada'
                  AND DATE(be.fecha_hora) BETWEEN p_fecha_inicio AND p_fecha_fin
                  AND DATE(be.fecha_hora) <= o.fecha_compromiso) AS entregas_a_tiempo,
               -- facturado sin ISV de los meses del periodo (sin anuladas)
               (SELECT COALESCE(SUM(f.subtotal - f.descuento_reclamos), 0) FROM facturas f
                WHERE f.cliente_id = c.cliente_id AND f.estado <> 'Anulada'
                  AND DATE(CONCAT(f.periodo_anio, '-', LPAD(f.periodo_mes, 2, '0'), '-01'))
                      BETWEEN DATE_FORMAT(p_fecha_inicio, '%Y-%m-01') AND p_fecha_fin) AS ingresos,
               -- costo de sus lotes terminados: costo del lote * (kg del cliente / kg del lote)
               (SELECT COALESCE(SUM(l.costo_total * d.peso_kg / x.kg), 0) FROM detalle_lote_ordenes d
                INNER JOIN lotes_lavado l        ON l.lote_id = d.lote_id
                INNER JOIN (SELECT lote_id, SUM(peso_kg) AS kg FROM detalle_lote_ordenes GROUP BY lote_id) x ON x.lote_id = d.lote_id
                INNER JOIN ordenes_trabajo o     ON o.orden_id = d.orden_id
                INNER JOIN boletas_recoleccion b ON b.boleta_rec_id = o.boleta_rec_id
                WHERE b.cliente_id = c.cliente_id AND l.estado = 'terminado'
                  AND DATE(l.fecha_inicio) BETWEEN p_fecha_inicio AND p_fecha_fin) AS costo
        FROM clientes c
        WHERE c.activo = 1 AND (p_cliente_id IS NULL OR c.cliente_id = p_cliente_id)
    ) k
    ORDER BY k.cliente_id;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 5: Facturación mensual automática (CU16, pantalla P11)
-- ---------------------------------------------------------------------

-- Revisa lo que hay para facturar a un cliente en un mes:
-- entregas firmadas sin facturar, entregas sin conciliar, si ya tiene factura,
-- reclamos cerrados con compensacion que falta descontar y su contrato activo
DROP PROCEDURE IF EXISTS sp_facturacion_pendientes;
DELIMITER $$
CREATE PROCEDURE sp_facturacion_pendientes(IN p_cliente_id INT, IN p_mes INT, IN p_anio INT)
BEGIN
    SELECT
        (SELECT COUNT(*) FROM boletas_entrega be
         INNER JOIN paradas_ruta p ON p.parada_id = be.parada_id
         WHERE p.cliente_id = p_cliente_id AND be.estado = 'Firmada'
           AND YEAR(be.fecha_hora) = p_anio AND MONTH(be.fecha_hora) = p_mes
           AND NOT EXISTS (SELECT 1 FROM detalle_factura d
                           INNER JOIN facturas f ON f.factura_id = d.factura_id
                           WHERE d.boleta_ent_id = be.boleta_ent_id AND d.activo = 1 AND f.estado <> 'Anulada')) AS entregas_por_facturar,
        (SELECT COUNT(*) FROM boletas_entrega be
         INNER JOIN paradas_ruta p ON p.parada_id = be.parada_id
         WHERE p.cliente_id = p_cliente_id AND be.estado = 'Firmada'
           AND YEAR(be.fecha_hora) = p_anio AND MONTH(be.fecha_hora) = p_mes
           AND NOT EXISTS (SELECT 1 FROM conciliaciones c WHERE c.orden_id = be.orden_id)) AS conciliaciones_pendientes,
        (SELECT MAX(f.factura_id) FROM facturas f
         WHERE f.cliente_id = p_cliente_id AND f.periodo_mes = p_mes AND f.periodo_anio = p_anio
           AND f.estado <> 'Anulada') AS factura_existente,
        (SELECT COUNT(*) FROM reclamos r
         WHERE r.cliente_id = p_cliente_id AND r.estado = 'Cerrado'
           AND r.monto_compensacion > 0 AND r.factura_id IS NULL
           AND YEAR(r.fecha_resolucion) = p_anio AND MONTH(r.fecha_resolucion) = p_mes) AS reclamos_por_descontar,
        (SELECT MAX(ct.contrato_id) FROM contratos ct
         WHERE ct.cliente_id = p_cliente_id AND ct.activo = 1 AND ct.estado = 'Activo') AS contrato_id;
END$$
DELIMITER ;

-- Genera la factura del mes con su detalle automatico:
-- una linea por cada prenda de cada entrega firmada del mes que todavia no se ha facturado.
-- tarifa = la de tarifas_prenda del contrato (si no hay, la tarifa_base del contrato)
-- peso   = el peso recolectado de esa prenda, proporcional a las piezas entregadas
-- monto  = Por pieza: cantidad * tarifa | Por kilogramo: peso * tarifa
-- Despues aplica los reclamos cerrados con compensacion y recalcula los totales
DROP PROCEDURE IF EXISTS sp_generar_factura;
DELIMITER $$
CREATE PROCEDURE sp_generar_factura(
    IN p_cliente_id    INT,
    IN p_contrato_id   INT,
    IN p_mes           INT,
    IN p_anio          INT,
    IN p_fecha_emision DATE
)
BEGIN
    DECLARE v_factura_id INT;
    DECLARE v_tipo VARCHAR(15);
    DECLARE v_base DECIMAL(10,2);
    DECLARE v_dias INT;

    SELECT tipo_tarifa, tarifa_base, dias_credito INTO v_tipo, v_base, v_dias
    FROM contratos WHERE contrato_id = p_contrato_id;

    -- boletas del mes que todavia no estan en otra factura (se guardan aparte antes de insertar)
    DROP TEMPORARY TABLE IF EXISTS tmp_boletas_facturar;
    CREATE TEMPORARY TABLE tmp_boletas_facturar AS
        SELECT be.boleta_ent_id
        FROM boletas_entrega be
        INNER JOIN paradas_ruta p ON p.parada_id = be.parada_id
        WHERE p.cliente_id = p_cliente_id AND be.estado = 'Firmada'
          AND YEAR(be.fecha_hora) = p_anio AND MONTH(be.fecha_hora) = p_mes
          AND NOT EXISTS (SELECT 1 FROM detalle_factura d
                          INNER JOIN facturas f ON f.factura_id = d.factura_id
                          WHERE d.boleta_ent_id = be.boleta_ent_id AND d.activo = 1 AND f.estado <> 'Anulada');

    INSERT INTO facturas (cliente_id, contrato_id, periodo_mes, periodo_anio, fecha_emision, fecha_vencimiento, estado)
    VALUES (p_cliente_id, p_contrato_id, p_mes, p_anio, p_fecha_emision, DATE_ADD(p_fecha_emision, INTERVAL v_dias DAY), 'Emitida');
    SET v_factura_id = LAST_INSERT_ID();

    INSERT INTO detalle_factura (factura_id, boleta_ent_id, tipo_prenda_id, cantidad, peso_kg, tarifa_aplicada, monto)
    SELECT v_factura_id, be.boleta_ent_id, de.tipo_prenda_id, de.cantidad,
           ROUND(COALESCE(dr.peso_kg * de.cantidad / NULLIF(dr.cantidad, 0), 0), 2),
           COALESCE(tp.precio, v_base),
           ROUND(IF(v_tipo = 'Por pieza',
                    de.cantidad * COALESCE(tp.precio, v_base),
                    ROUND(COALESCE(dr.peso_kg * de.cantidad / NULLIF(dr.cantidad, 0), 0), 2) * COALESCE(tp.precio, v_base)), 2)
    FROM boletas_entrega be
    INNER JOIN ordenes_trabajo o  ON o.orden_id = be.orden_id
    INNER JOIN detalle_entrega de ON de.boleta_ent_id = be.boleta_ent_id
    LEFT JOIN detalle_recoleccion dr ON dr.boleta_rec_id = o.boleta_rec_id AND dr.tipo_prenda_id = de.tipo_prenda_id
    LEFT JOIN tarifas_prenda tp      ON tp.contrato_id = p_contrato_id AND tp.tipo_prenda_id = de.tipo_prenda_id AND tp.activo = 1
    WHERE be.boleta_ent_id IN (SELECT boleta_ent_id FROM tmp_boletas_facturar)
      AND de.cantidad > 0;

    DROP TEMPORARY TABLE IF EXISTS tmp_boletas_facturar;

    -- reclamos cerrados con compensacion que faltaba descontar
    -- (regla 5: solo los que se resolvieron en el mes y anio que se esta facturando)
    UPDATE reclamos SET factura_id = v_factura_id
    WHERE cliente_id = p_cliente_id AND estado = 'Cerrado' AND monto_compensacion > 0 AND factura_id IS NULL
      AND YEAR(fecha_resolucion) = p_anio AND MONTH(fecha_resolucion) = p_mes;

    CALL sp_recalcular_factura(v_factura_id);
    SELECT v_factura_id AS factura_id;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
-- MÓDULO 5: Mantenimientos de las máquinas (regla 4)
-- ---------------------------------------------------------------------

-- Lista todos los mantenimientos con los datos de su maquina
DROP PROCEDURE IF EXISTS sp_listar_mantenimientos;
DELIMITER $$
CREATE PROCEDURE sp_listar_mantenimientos()
BEGIN
    SELECT mt.*, m.codigo_maquina, m.nombre AS maquina, m.estado AS estado_maquina, m.horas_uso, m.limite_horas_mant
    FROM mantenimientos mt
    INNER JOIN maquinas m ON m.maquina_id = mt.maquina_id
    ORDER BY mt.mantenimiento_id DESC;
END$$
DELIMITER ;

-- Consulta un mantenimiento por su id
DROP PROCEDURE IF EXISTS sp_consultar_mantenimiento;
DELIMITER $$
CREATE PROCEDURE sp_consultar_mantenimiento(IN p_mantenimiento_id INT)
BEGIN
    SELECT mt.*, m.codigo_maquina, m.nombre AS maquina, m.estado AS estado_maquina, m.horas_uso, m.limite_horas_mant
    FROM mantenimientos mt
    INNER JOIN maquinas m ON m.maquina_id = mt.maquina_id
    WHERE mt.mantenimiento_id = p_mantenimiento_id;
END$$
DELIMITER ;

-- Programa un mantenimiento (guarda las horas de uso que tiene la maquina en ese momento)
DROP PROCEDURE IF EXISTS sp_registrar_mantenimiento;
DELIMITER $$
CREATE PROCEDURE sp_registrar_mantenimiento(
    IN p_maquina_id       INT,
    IN p_tipo             VARCHAR(15),
    IN p_fecha_programada DATE,
    IN p_descripcion      VARCHAR(255),
    IN p_responsable      VARCHAR(100)
)
BEGIN
    INSERT INTO mantenimientos (maquina_id, tipo, fecha_programada, horas_uso_al_momento, descripcion, responsable, estado)
    SELECT p_maquina_id, p_tipo, p_fecha_programada, horas_uso, p_descripcion, p_responsable, 'Programado'
    FROM maquinas WHERE maquina_id = p_maquina_id;

    SELECT LAST_INSERT_ID() AS mantenimiento_id;
END$$
DELIMITER ;

-- Actualiza un mantenimiento programado.
-- Si pasa a Realizado: guarda la fecha y las horas de uso, la maquina vuelve a disponible
-- y su contador de horas regresa a 0
DROP PROCEDURE IF EXISTS sp_actualizar_mantenimiento;
DELIMITER $$
CREATE PROCEDURE sp_actualizar_mantenimiento(
    IN p_mantenimiento_id INT,
    IN p_tipo             VARCHAR(15),
    IN p_fecha_programada DATE,
    IN p_descripcion      VARCHAR(255),
    IN p_responsable      VARCHAR(100),
    IN p_estado           VARCHAR(15)
)
BEGIN
    DECLARE v_maquina_id INT;
    SELECT maquina_id INTO v_maquina_id FROM mantenimientos WHERE mantenimiento_id = p_mantenimiento_id;

    IF p_estado = 'Realizado' THEN
        UPDATE mantenimientos
        SET tipo = p_tipo, fecha_programada = p_fecha_programada, descripcion = p_descripcion,
            responsable = p_responsable, estado = 'Realizado', fecha_realizada = CURDATE(),
            horas_uso_al_momento = (SELECT horas_uso FROM maquinas WHERE maquina_id = v_maquina_id)
        WHERE mantenimiento_id = p_mantenimiento_id;

        UPDATE maquinas SET horas_uso = 0 WHERE maquina_id = v_maquina_id;
        UPDATE maquinas SET estado = 'disponible' WHERE maquina_id = v_maquina_id AND estado = 'en_mantenimiento';
    ELSE
        UPDATE mantenimientos
        SET tipo = p_tipo, fecha_programada = p_fecha_programada, descripcion = p_descripcion, responsable = p_responsable
        WHERE mantenimiento_id = p_mantenimiento_id;
    END IF;
END$$
DELIMITER ;

-- Borrado logico: el mantenimiento pasa a Cancelado.
-- Si la maquina estaba en mantenimiento y ya no le queda otro programado, vuelve a disponible
DROP PROCEDURE IF EXISTS sp_cancelar_mantenimiento;
DELIMITER $$
CREATE PROCEDURE sp_cancelar_mantenimiento(IN p_mantenimiento_id INT)
BEGIN
    DECLARE v_maquina_id INT;
    SELECT maquina_id INTO v_maquina_id FROM mantenimientos WHERE mantenimiento_id = p_mantenimiento_id;

    UPDATE mantenimientos SET estado = 'Cancelado' WHERE mantenimiento_id = p_mantenimiento_id AND estado = 'Programado';

    IF NOT EXISTS (SELECT 1 FROM mantenimientos WHERE maquina_id = v_maquina_id AND estado = 'Programado') THEN
        UPDATE maquinas SET estado = 'disponible' WHERE maquina_id = v_maquina_id AND estado = 'en_mantenimiento';
    END IF;
END$$
DELIMITER ;

-- Fin del archivo
