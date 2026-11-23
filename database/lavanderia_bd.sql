-- =====================================================================
-- Proyecto 6: Sistema de gestión de una lavandería industrial (Grupo 6)
-- Script de BD para el API REST (hasta la página 24 del manual):
-- módulo Seguridad (roles, usuarios) + clientes (requerido por la FK de usuarios)
-- Importar en phpMyAdmin: pestaña Importar -> seleccionar este archivo -> Continuar
-- =====================================================================

CREATE DATABASE IF NOT EXISTS lavanderia_bd CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE lavanderia_bd;

-- ---------------------------------------------------------------------
-- Tabla roles: catálogo de los roles del sistema
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    rol_id       INT          NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(40)  NOT NULL,
    descripcion  VARCHAR(150) NULL,
    PRIMARY KEY (rol_id),
    UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla clientes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS clientes (
    cliente_id    INT          NOT NULL AUTO_INCREMENT,
    nombre        VARCHAR(100) NOT NULL,
    tipo_cliente  VARCHAR(20)  NOT NULL,   -- Hotel, restaurante o balneario
    rtn           VARCHAR(20)  NULL,
    direccion     VARCHAR(200) NULL,
    zona          VARCHAR(50)  NULL,
    telefono      VARCHAR(20)  NULL,
    correo        VARCHAR(100) NULL,
    activo        BOOLEAN      NOT NULL DEFAULT 1,
    PRIMARY KEY (cliente_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla usuarios: personas que entran al sistema
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    usuario_id         INT          NOT NULL AUTO_INCREMENT,
    rol_id             INT          NOT NULL,
    cliente_id         INT          NULL,     -- solo si el usuario es de tipo cliente
    nombre_usuario     VARCHAR(50)  NOT NULL,
    nombre_completo    VARCHAR(100) NOT NULL,
    correo             VARCHAR(100) NOT NULL,
    contrasena_hash    VARCHAR(255) NOT NULL,
    activo             BOOLEAN      NOT NULL DEFAULT 1,
    intentos_fallidos  INT          NOT NULL DEFAULT 0,
    fecha_creacion     DATETIME     NOT NULL,
    PRIMARY KEY (usuario_id),
    UNIQUE KEY uq_usuarios_nombre_usuario (nombre_usuario),
    CONSTRAINT fk_usuarios_roles    FOREIGN KEY (rol_id)     REFERENCES roles (rol_id),
    CONSTRAINT fk_usuarios_clientes FOREIGN KEY (cliente_id) REFERENCES clientes (cliente_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Datos iniciales
-- ---------------------------------------------------------------------
INSERT INTO roles (rol_id, nombre, descripcion) VALUES
(1, 'Administrador del sistema',   'Registra y mantiene clientes, contratos, tarifas, catálogo de prendas, usuarios y permisos.'),
(2, 'Conductor/recolector',        'Recoge y entrega la ropa en ruta, registra boletas digitales y obtiene la firma del cliente.'),
(3, 'Personal de planta',          'Asigna órdenes a lotes, registra consumos y etapas de producción.'),
(4, 'Supervisor de la lavandería', 'Planifica rutas, revisa conciliaciones, da seguimiento a reclamos y consulta indicadores.'),
(5, 'Personal de facturación',     'Genera la liquidación mensual y aplica compensaciones por reclamos.'),
(6, 'Cliente',                     'Firma boletas y consulta su estado de cuenta en el portal.')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO clientes (cliente_id, nombre, tipo_cliente, rtn, direccion, zona, telefono, correo) VALUES
(1, 'Hotel Demo', 'Hotel', '08011999000001', 'Col. Palmira, Tegucigalpa', 'Centro', '2222-0000', 'contacto@hoteldemo.com')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- ---------------------------------------------------------------------
-- Procedimientos almacenados (forma recomendada en el manual)
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_consultar_usuario_nombre;
DROP PROCEDURE IF EXISTS sp_consultar_usuario_correo;
DROP PROCEDURE IF EXISTS sp_registrar_usuario;
DROP PROCEDURE IF EXISTS sp_eliminar_usuario;


DELIMITER $$

-- Verifica si ya existe un usuario con ese nombre de usuario
CREATE PROCEDURE sp_consultar_usuario_nombre(IN p_nombre_usuario VARCHAR(50))
BEGIN
    SELECT nombre_usuario FROM usuarios WHERE nombre_usuario = p_nombre_usuario;
END$$

-- Verifica si ya existe un usuario con ese correo
CREATE PROCEDURE sp_consultar_usuario_correo(IN p_correo VARCHAR(100))
BEGIN
    SELECT correo FROM usuarios WHERE correo = p_correo;
END$$

-- Registra un usuario y devuelve el id generado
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

-- Elimina un usuario por su id
CREATE PROCEDURE sp_eliminar_usuario(IN p_usuario_id INT)
BEGIN
    DELETE FROM usuarios WHERE usuario_id = p_usuario_id;
END$$

DELIMITER ;
