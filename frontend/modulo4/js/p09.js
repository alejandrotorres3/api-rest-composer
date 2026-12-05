// =====================================================================
// P09 Rutas, entrega y conciliacion (Modulo 4) - logica de la pantalla
// Usa solo JavaScript y fetch. Habla con la API del Modulo 4:
//   vehiculo/, conductor/, ruta/, parada/, entrega/, conciliacion/
// =====================================================================

// ---------- 1. SESION: leer el token que guardo el login general ----------
const token = localStorage.getItem(CONFIG.TOKEN_KEY) || sessionStorage.getItem(CONFIG.TOKEN_KEY);
let usuario = null; // { usuario_id, rol }

// Lee la parte central del JWT (payload) para saber el rol.
// OJO: esto solo decide que secciones mostrar; la seguridad real la hace la API.
function leerToken(jwt) {
    try {
        const partes = jwt.split('.');
        const base64 = partes[1].replace(/-/g, '+').replace(/_/g, '/');
        const payload = JSON.parse(decodeURIComponent(escape(atob(base64))));
        if (payload.exp && payload.exp * 1000 < Date.now()) return null; // token vencido
        const datos = payload.data || {};
        return { usuario_id: datos.usuario_id, rol: parseInt(datos.rol_id, 10) }; // nombres del login unido
    } catch (e) {
        return null;
    }
}

// ---------- 2. UTILIDADES ----------
const $ = (id) => document.getElementById(id);

function mostrar(id, visible) { $(id).classList.toggle('oculto', !visible); }

// Muestra un mensaje en una caja (tipo: ok | error | info)
function mensaje(id, texto, tipo) {
    const caja = $(id);
    caja.textContent = texto;
    caja.className = 'mensaje ' + tipo;
}
function ocultarMensaje(id) { $(id).className = 'mensaje oculto'; }

// Llena un <select> con una lista. textoVacio: primera opcion sin valor.
function llenarSelect(id, lista, valor, texto, textoVacio) {
    const select = $(id);
    select.innerHTML = '';
    const primera = document.createElement('option');
    primera.value = '';
    primera.textContent = textoVacio;
    select.appendChild(primera);
    (lista || []).forEach((item) => {
        const opcion = document.createElement('option');
        opcion.value = item[valor];
        opcion.textContent = texto(item);
        select.appendChild(opcion);
    });
}

// Crea una fila de tabla con textos (textContent evita inyectar HTML)
function fila(tbody, valores, clases) {
    const tr = document.createElement('tr');
    valores.forEach((v, i) => {
        const td = document.createElement('td');
        td.textContent = (v === null || v === undefined) ? '—' : v;
        if (clases && clases[i]) td.className = clases[i];
        tr.appendChild(td);
    });
    tbody.appendChild(tr);
    return tr;
}
function tablaVacia(tbody, columnas, texto) {
    tbody.innerHTML = '';
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = columnas;
    td.className = 'vacio';
    td.textContent = texto;
    tr.appendChild(td);
    tbody.appendChild(tr);
}
function claseDiferencia(d) {
    if (d === null || d === undefined) return '';
    return parseInt(d, 10) === 0 ? 'numero diferencia-cero' : 'numero diferencia-alerta';
}
function hoy() {
    const f = new Date();
    return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
}

// ---------- 3. LLAMADAS A LA API ----------
// Devuelve siempre { ok, status, message, data }
async function api(metodo, recurso, cuerpo) {
    const opciones = { method: metodo, headers: { 'Authorization': 'Bearer ' + token } };
    if (cuerpo !== undefined) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(cuerpo);
    }
    let respuesta;
    try {
        respuesta = await fetch(CONFIG.API_BASE + recurso, opciones);
    } catch (e) {
        return { ok: false, status: 0, message: 'No se pudo conectar con la API. ¿Está encendido Apache en XAMPP?', data: null };
    }
    let json = null;
    try { json = await respuesta.json(); } catch (e) { /* respuesta no es JSON */ }
    if (!json) {
        return { ok: false, status: respuesta.status, message: 'La API respondió algo que no es JSON. Revise src/logs/php-error.log', data: null };
    }
    if (respuesta.status === 401 && /token/i.test(json.message || '')) {
        json.message = 'Su sesión expiró. Vuelva a iniciar sesión.';
    }
    return { ok: respuesta.ok && json.status === 'OK', status: respuesta.status, message: json.message, data: json.data };
}

// Desactiva un boton mientras espera la respuesta (evita doble clic)
async function conBoton(idBoton, tarea) {
    const boton = $(idBoton);
    boton.disabled = true;
    try { await tarea(); } finally { boton.disabled = false; }
}

// =====================================================================
// 4. PLANIFICAR RUTA (CU12) - Supervisor
// =====================================================================
let paradasNuevas = []; // paradas agregadas antes de "Guardar ruta"

async function cargarCatalogosRuta() {
    const [zonas, vehiculos, conductores] = await Promise.all([
        api('GET', 'ruta/zonas/'), api('GET', 'vehiculo/'), api('GET', 'conductor/')
    ]);
    llenarSelect('rutaZona', zonas.data, 'zona', (z) => z.zona, '-- Seleccione --');
    llenarSelect('rutaVehiculo', vehiculos.data, 'vehiculo_id', (v) => v.placa + ' (' + v.tipo + ', ' + v.capacidad_kg + ' kg)', '-- Seleccione --');
    llenarSelect('rutaConductor', conductores.data, 'conductor_id', (c) => c.nombre_completo, '-- Seleccione --');
    llenarSelect('paradaCliente', [], 'cliente_id', (c) => c.nombre, '-- Primero elija la zona --');
    const fallo = [zonas, vehiculos, conductores].find((r) => !r.ok);
    if (fallo) mensaje('msgPlanificar', fallo.message, 'error');
}

// Al cambiar la zona: cargar sus clientes (CU12 paso 3)
async function alCambiarZona() {
    const zona = $('rutaZona').value;
    if (!zona) {
        llenarSelect('paradaCliente', [], 'cliente_id', (c) => c.nombre, '-- Primero elija la zona --');
        return;
    }
    const r = await api('GET', 'ruta/clientes/?zona=' + encodeURIComponent(zona));
    llenarSelect('paradaCliente', r.data, 'cliente_id', (c) => c.nombre, '-- Seleccione --');
    if (!r.ok) mensaje('msgPlanificar', r.message, 'error');
    await alCambiarTipo();
}

// Paradas de Entrega: mostrar la lista de ordenes empacadas del cliente
async function alCambiarTipo() {
    const esEntrega = $('paradaTipo').value === 'Entrega';
    mostrar('grupoOrden', esEntrega);
    llenarSelect('paradaOrden', [], 'orden_id', (o) => o.orden_id, '-- Seleccione --');
    const cliente = $('paradaCliente').value;
    if (!esEntrega || !cliente) return;
    const r = await api('GET', 'ruta/ordenes/' + cliente + '/');
    if (!r.ok) {
        mensaje('msgPlanificar', r.message, 'error');
        return;
    }
    if (r.data.length === 0) mensaje('msgPlanificar', 'Ese cliente no tiene órdenes empacadas pendientes de entrega.', 'info');
    llenarSelect('paradaOrden', r.data, 'orden_id',
        (o) => 'Orden ' + o.orden_id + ' - ' + o.total_piezas + ' piezas - compromiso ' + o.fecha_compromiso, '-- Seleccione --');
}

function dibujarParadasNuevas() {
    const tbody = $('tablaParadasNuevas');
    if (paradasNuevas.length === 0) {
        tablaVacia(tbody, 6, 'Todavía no hay paradas.');
        return;
    }
    tbody.innerHTML = '';
    paradasNuevas.sort((a, b) => a.orden_visita - b.orden_visita);
    paradasNuevas.forEach((p, i) => {
        const tr = fila(tbody, [p.orden_visita, p.cliente_nombre, p.tipo_parada, p.orden_id || '—', p.hora_estimada || '—']);
        const td = document.createElement('td');
        const quitar = document.createElement('button');
        quitar.type = 'button';
        quitar.className = 'enlace';
        quitar.textContent = 'Quitar';
        quitar.addEventListener('click', () => { paradasNuevas.splice(i, 1); dibujarParadasNuevas(); });
        td.appendChild(quitar);
        tr.appendChild(td);
    });
}

// Boton "Agregar parada" (CU12 paso 3)
function agregarParada() {
    ocultarMensaje('msgPlanificar');
    const cliente = $('paradaCliente');
    const tipo = $('paradaTipo').value;
    const orden = $('paradaOrden').value;
    const ordenVisita = parseInt($('paradaOrdenVisita').value, 10);

    if (!cliente.value) return mensaje('msgPlanificar', 'Seleccione el cliente de la parada.', 'error');
    if (!ordenVisita || ordenVisita < 1) return mensaje('msgPlanificar', 'El orden de visita debe ser mayor que cero.', 'error');
    if (paradasNuevas.some((p) => p.orden_visita === ordenVisita)) return mensaje('msgPlanificar', 'Ese orden de visita ya está usado.', 'error');
    if (tipo === 'Entrega' && !orden) return mensaje('msgPlanificar', 'Una parada de entrega necesita la orden de trabajo.', 'error');

    paradasNuevas.push({
        cliente_id: parseInt(cliente.value, 10),
        cliente_nombre: cliente.options[cliente.selectedIndex].textContent,
        tipo_parada: tipo,
        orden_id: tipo === 'Entrega' ? parseInt(orden, 10) : null,
        orden_visita: ordenVisita,
        hora_estimada: $('paradaHora').value || null
    });
    $('paradaOrdenVisita').value = Math.max(...paradasNuevas.map((p) => p.orden_visita)) + 1;
    dibujarParadasNuevas();
}

// Boton "Guardar ruta" (CU12 pasos 4 y 5) -> POST ruta/
async function guardarRuta() {
    ocultarMensaje('msgPlanificar');
    const cuerpo = {
        nombre_ruta: $('rutaNombre').value.trim(),
        fecha: $('rutaFecha').value,
        hora_inicio: $('rutaHoraInicio').value,
        hora_fin: $('rutaHoraFin').value,
        zona: $('rutaZona').value,
        vehiculo_id: $('rutaVehiculo').value,
        conductor_id: $('rutaConductor').value,
        paradas: paradasNuevas.map((p) => ({
            cliente_id: p.cliente_id, tipo_parada: p.tipo_parada, orden_id: p.orden_id,
            orden_visita: p.orden_visita, hora_estimada: p.hora_estimada
        }))
    };
    if (!cuerpo.nombre_ruta || !cuerpo.fecha || !cuerpo.hora_inicio || !cuerpo.hora_fin ||
        !cuerpo.zona || !cuerpo.vehiculo_id || !cuerpo.conductor_id) {
        return mensaje('msgPlanificar', 'Complete ruta, fecha, horas, zona, vehículo y conductor.', 'error');
    }
    if (cuerpo.hora_fin <= cuerpo.hora_inicio) return mensaje('msgPlanificar', 'La hora de fin debe ser mayor que la de inicio.', 'error');
    if (paradasNuevas.length === 0) return mensaje('msgPlanificar', 'Agregue al menos una parada.', 'error');

    const r = await api('POST', 'ruta/', cuerpo);
    if (!r.ok) return mensaje('msgPlanificar', r.message, 'error'); // ej: horario cruzado (P09 val. 1)

    mensaje('msgPlanificar', r.message + ' (ruta #' + r.data.ruta_id + ')', 'ok');
    paradasNuevas = [];
    dibujarParadasNuevas();
    $('paradaOrdenVisita').value = 1;
    // mostrar la ruta nueva en la lista de abajo
    $('consultaFecha').value = cuerpo.fecha;
    await cargarRutas(r.data.ruta_id);
}

// =====================================================================
// 5. RUTAS DEL DIA Y TABLA DE PARADAS - Supervisor y Conductor
// =====================================================================
let paradasRutaActual = [];

async function cargarRutas(seleccionar) {
    ocultarMensaje('msgRutas');
    const fecha = $('consultaFecha').value || hoy();
    const r = await api('GET', 'ruta/?fecha=' + fecha);
    llenarSelect('consultaRuta', r.ok ? r.data : [], 'ruta_id',
        (x) => x.nombre_ruta + ' | ' + x.hora_inicio.substring(0, 5) + '-' + x.hora_fin.substring(0, 5) + ' | ' + x.placa + ' | ' + x.conductor + ' | ' + x.estado,
        r.ok && r.data.length ? '-- Seleccione --' : '-- No hay rutas en esta fecha --');
    if (!r.ok) mensaje('msgRutas', r.message, 'error');
    if (seleccionar) $('consultaRuta').value = seleccionar;
    await cargarParadas();
}

async function cargarParadas() {
    const rutaId = $('consultaRuta').value;
    const tbody = $('tablaParadas');
    $('datosRuta').textContent = '';
    paradasRutaActual = [];
    if (!rutaId) {
        tablaVacia(tbody, 7, 'Seleccione una ruta.');
        actualizarParadasEntrega();
        return;
    }
    const r = await api('GET', 'ruta/' + rutaId + '/');
    if (!r.ok) {
        tablaVacia(tbody, 7, 'No se pudo cargar la ruta.');
        mensaje('msgRutas', r.message, 'error');
        actualizarParadasEntrega();
        return;
    }
    const ruta = r.data.ruta;
    $('datosRuta').textContent = 'Zona: ' + ruta.zona + ' · Vehículo: ' + ruta.placa + ' · Conductor: ' + ruta.conductor + ' · Estado: ' + ruta.estado;
    paradasRutaActual = r.data.paradas;
    tbody.innerHTML = '';
    if (paradasRutaActual.length === 0) tablaVacia(tbody, 7, 'La ruta no tiene paradas.');
    paradasRutaActual.forEach((p) => {
        fila(tbody, [p.parada, p.cliente, p.tipo_parada, p.piezas_recibidas, p.piezas_entregadas, p.diferencia, p.estado_pantalla],
            ['', '', '', 'numero', 'numero', claseDiferencia(p.diferencia), '']);
    });
    actualizarParadasEntrega();
}

// =====================================================================
// 6. REGISTRAR ENTREGA (CU13) - Conductor
// =====================================================================
let prendasParada = [];

// Lista "Parada a entregar": paradas de Entrega pendientes de la ruta elegida
function actualizarParadasEntrega() {
    if (usuario.rol !== ROLES.CONDUCTOR) return;
    const pendientes = paradasRutaActual.filter((p) => p.tipo_parada === 'Entrega' && p.estado === 'Pendiente');
    llenarSelect('entregaParada', pendientes, 'parada_id',
        (p) => 'Parada ' + p.parada + ' - ' + p.cliente + ' (orden ' + p.orden_id + ')',
        pendientes.length ? '-- Seleccione --' : '-- No hay entregas pendientes en esta ruta --');
    prendasParada = [];
    tablaVacia($('tablaPrendas'), 4, 'Seleccione una parada.');
}

// Al elegir la parada: traer las prendas recolectadas (P09 campo 6)
async function alCambiarParadaEntrega() {
    ocultarMensaje('msgEntrega');
    mostrar('boletaEntrega', false);
    const paradaId = $('entregaParada').value;
    const tbody = $('tablaPrendas');
    prendasParada = [];
    if (!paradaId) return tablaVacia(tbody, 4, 'Seleccione una parada.');

    const r = await api('GET', 'parada/' + paradaId + '/');
    if (!r.ok) {
        tablaVacia(tbody, 4, 'No se pudieron cargar las prendas.');
        return mensaje('msgEntrega', r.message, 'error');
    }
    prendasParada = r.data.prendas;
    tbody.innerHTML = '';
    if (prendasParada.length === 0) return tablaVacia(tbody, 4, 'La orden no tiene prendas recolectadas registradas.');

    prendasParada.forEach((pr) => {
        const tr = fila(tbody, [pr.tipo_prenda, pr.cant_recibida], ['', 'numero']);
        const tdInput = document.createElement('td');
        const input = document.createElement('input');
        input.type = 'number';
        input.min = '0';
        input.step = '1';
        input.dataset.tipo = pr.tipo_prenda_id;
        tdInput.appendChild(input);
        tr.appendChild(tdInput);
        const tdDif = document.createElement('td');
        tdDif.className = 'numero';
        tdDif.textContent = '—';
        tr.appendChild(tdDif);
        // P09 val. 2: el sistema muestra la diferencia contra lo recibido mientras se digita
        input.addEventListener('input', () => {
            if (input.value === '') { tdDif.textContent = '—'; tdDif.className = 'numero'; return; }
            const dif = parseInt(pr.cant_recibida, 10) - parseInt(input.value, 10);
            tdDif.textContent = dif;
            tdDif.className = claseDiferencia(dif);
        });
    });
}

// Boton "Registrar entrega" -> POST entrega/
async function registrarEntrega() {
    ocultarMensaje('msgEntrega');
    const paradaId = $('entregaParada').value;
    if (!paradaId) return mensaje('msgEntrega', 'Seleccione la parada a entregar.', 'error');

    const detalle = [];
    const inputs = $('tablaPrendas').querySelectorAll('input');
    for (const input of inputs) {
        if (input.value === '' || parseInt(input.value, 10) < 0) {
            return mensaje('msgEntrega', 'Digite la cantidad entregada de cada tipo de prenda (0 o más).', 'error');
        }
        detalle.push({ tipo_prenda_id: parseInt(input.dataset.tipo, 10), cantidad: parseInt(input.value, 10) });
    }
    if (detalle.length === 0) return mensaje('msgEntrega', 'No hay prendas para registrar.', 'error');
    // P09 val. 3: sin firma no se puede marcar Entregada
    if (!firma.hayTrazos) return mensaje('msgEntrega', 'Falta la firma del cliente. Si el cliente no firma, use "Marcar como no entregada" y escriba la observación.', 'error');

    const r = await api('POST', 'entrega/', {
        parada_id: parseInt(paradaId, 10),
        detalle: detalle,
        firma: firma.imagen(),
        observacion: $('entregaObservacion').value.trim()
    });
    if (!r.ok) return mensaje('msgEntrega', r.message, 'error');

    mensaje('msgEntrega', r.message + ' Boleta de entrega #' + r.data.boleta_ent_id, 'ok');
    mostrarBoleta(r.data.detalle);
    limpiarEntrega();
    await cargarParadas();
}

// Muestra la boleta de entrega con el cuadro comparativo (Formato de impresion 2)
function mostrarBoleta(filas) {
    const caja = $('boletaEntrega');
    caja.innerHTML = '';
    if (!filas || filas.length === 0) return;
    const titulo = document.createElement('h3');
    titulo.textContent = 'Boleta de entrega #' + filas[0].boleta_ent_id + ' - ' + filas[0].cliente + ' - ' + filas[0].fecha_hora;
    caja.appendChild(titulo);
    const tabla = document.createElement('table');
    tabla.innerHTML = '<thead><tr><th>Prenda</th><th>Recibido</th><th>Entregado</th><th>Diferencia</th><th>Estado</th></tr></thead>';
    const tbody = document.createElement('tbody');
    filas.forEach((f) => {
        const estado = parseInt(f.diferencia, 10) === 0 ? 'CONCILIADO' : 'DIFERENCIA';
        fila(tbody, [f.tipo_prenda, f.cant_recibida, f.cant_entregada, f.diferencia, estado],
            ['', 'numero', 'numero', claseDiferencia(f.diferencia), '']);
    });
    tabla.appendChild(tbody);
    caja.appendChild(tabla);
    // boton Imprimir (Formato de impresion 2), igual que en P06
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'boton-secundario';
    btn.textContent = 'Imprimir';
    btn.style.marginTop = '10px';
    btn.onclick = () => imprimirEntrega(filas[0].boleta_ent_id);
    caja.appendChild(btn);
    mostrar('boletaEntrega', true);
}

// GET entrega/{id}/imprimir/ -> abre el formato en otra pestaña para imprimir o guardar como PDF
async function imprimirEntrega(id) {
    const ventana = window.open('', '_blank');
    try {
        const resp = await fetch(CONFIG.API_BASE + 'entrega/' + id + '/imprimir/', { headers: { 'Authorization': 'Bearer ' + token } });
        if (!resp.ok) throw new Error('No se pudo generar el formato de impresión');
        const html = await resp.text();
        ventana.location.href = URL.createObjectURL(new Blob([html], { type: 'text/html' }));
    } catch (e) {
        ventana.close();
        mensaje('msgEntrega', e.message, 'error');
    }
}

// Boton "Marcar como no entregada" (CU13 2a) -> PATCH parada/{id}/
async function marcarNoEntregada() {
    ocultarMensaje('msgEntrega');
    const paradaId = $('entregaParada').value;
    const motivo = $('entregaMotivo').value;
    if (!paradaId) return mensaje('msgEntrega', 'Seleccione la parada.', 'error');
    // P09 val. 4: si queda No entregada, el motivo es obligatorio
    if (!motivo) return mensaje('msgEntrega', 'Elija el motivo de entrega fallida.', 'error');

    const r = await api('PATCH', 'parada/' + paradaId + '/', {
        motivo_no_entrega: motivo,
        observacion: $('entregaObservacion').value.trim()
    });
    if (!r.ok) return mensaje('msgEntrega', r.message, 'error');
    mensaje('msgEntrega', r.message, 'ok');
    limpiarEntrega();
    await cargarParadas();
}

function limpiarEntrega() {
    $('entregaObservacion').value = '';
    $('entregaMotivo').value = '';
    firma.borrar();
}

// ---------- Recuadro de firma (canvas) ----------
const firma = {
    canvas: null,
    ctx: null,
    dibujando: false,
    hayTrazos: false,

    iniciar() {
        this.canvas = $('canvasFirma');
        this.ctx = this.canvas.getContext('2d');
        this.borrar();
        // pointer = funciona con mouse, dedo y lapiz
        this.canvas.addEventListener('pointerdown', (e) => {
            this.dibujando = true;
            this.canvas.setPointerCapture(e.pointerId);
            const p = this.punto(e);
            this.ctx.beginPath();
            this.ctx.moveTo(p.x, p.y);
        });
        this.canvas.addEventListener('pointermove', (e) => {
            if (!this.dibujando) return;
            const p = this.punto(e);
            this.ctx.lineTo(p.x, p.y);
            this.ctx.stroke();
            this.hayTrazos = true;
        });
        const terminar = () => { this.dibujando = false; };
        this.canvas.addEventListener('pointerup', terminar);
        this.canvas.addEventListener('pointerleave', terminar);
    },
    // convierte la posicion del mouse a coordenadas del canvas (aunque el CSS lo encoja)
    punto(e) {
        const r = this.canvas.getBoundingClientRect();
        return {
            x: (e.clientX - r.left) * (this.canvas.width / r.width),
            y: (e.clientY - r.top) * (this.canvas.height / r.height)
        };
    },
    borrar() {
        this.ctx.fillStyle = '#ffffff';
        this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);
        this.ctx.strokeStyle = '#111111';
        this.ctx.lineWidth = 2;
        this.ctx.lineCap = 'round';
        this.hayTrazos = false;
    },
    // imagen PNG en base64: "data:image/png;base64,...."
    imagen() { return this.canvas.toDataURL('image/png'); }
};

// =====================================================================
// 7. CONCILIACION (CU14) - Supervisor
// =====================================================================
async function cargarClientesConciliacion() {
    const r = await api('GET', 'ruta/clientes/');
    llenarSelect('concCliente', r.data, 'cliente_id', (c) => c.nombre, '-- Seleccione --');
    if (!r.ok) mensaje('msgConciliar', r.message, 'error');
}

function filtrosConciliacion() {
    const f = { cliente_id: $('concCliente').value, fecha_inicio: $('concDesde').value, fecha_fin: $('concHasta').value };
    if (!f.cliente_id || !f.fecha_inicio || !f.fecha_fin) {
        mensaje('msgConciliar', 'Seleccione el cliente y el período (desde y hasta).', 'error');
        return null;
    }
    if (f.fecha_fin < f.fecha_inicio) {
        mensaje('msgConciliar', 'La fecha "hasta" no puede ser menor que "desde".', 'error');
        return null;
    }
    return f;
}

function dibujarConciliacion(filas) {
    const tbody = $('tablaConciliacion');
    if (!filas || filas.length === 0) return tablaVacia(tbody, 8, 'Sin resultados.');
    tbody.innerHTML = '';
    filas.forEach((c) => {
        fila(tbody, [c.orden_id, c.boleta_ent_id, c.fecha_entrega, c.tipo_prenda, c.cant_recibida, c.cant_entregada, c.diferencia, c.estado],
            ['', '', '', '', 'numero', 'numero', claseDiferencia(c.diferencia), '']);
    });
}

// Boton "Conciliar" (CU14) -> POST conciliacion/
async function conciliar() {
    ocultarMensaje('msgConciliar');
    mostrar('enlaceReclamos', false);
    const f = filtrosConciliacion();
    if (!f) return;
    const r = await api('POST', 'conciliacion/', { cliente_id: parseInt(f.cliente_id, 10), fecha_inicio: f.fecha_inicio, fecha_fin: f.fecha_fin });
    if (!r.ok) {
        tablaVacia($('tablaConciliacion'), 8, 'Sin resultados.');
        return mensaje('msgConciliar', r.message, 'error');
    }
    dibujarConciliacion(r.data.detalle);
    mensaje('msgConciliar', r.message, r.data.diferencias === 0 ? 'ok' : 'info');
    mostrar('enlaceReclamos', r.data.diferencias > 0); // CU14 5a -> P10
}

// Boton "Reporte de diferencias" -> GET conciliacion/?...&solo_diferencias=1
async function reporteDiferencias() {
    ocultarMensaje('msgConciliar');
    mostrar('enlaceReclamos', false);
    const f = filtrosConciliacion();
    if (!f) return;
    const r = await api('GET', 'conciliacion/?cliente_id=' + f.cliente_id + '&fecha_inicio=' + f.fecha_inicio +
        '&fecha_fin=' + f.fecha_fin + '&solo_diferencias=1');
    if (!r.ok) return mensaje('msgConciliar', r.message, 'error');
    dibujarConciliacion(r.data);
    mensaje('msgConciliar', r.message, 'info');
    mostrar('enlaceReclamos', r.data.length > 0); // P09 navegacion: si hay diferencias -> P10
}

// =====================================================================
// 8. INICIO DE LA PANTALLA
// =====================================================================
function iniciarEncabezado() {
    $('btnMenu').addEventListener('click', () => { window.location.href = CONFIG.URL_MENU; });
    $('btnCerrarSesion').addEventListener('click', () => {
        localStorage.removeItem(CONFIG.TOKEN_KEY);
        sessionStorage.removeItem(CONFIG.TOKEN_KEY);
        window.location.href = CONFIG.URL_LOGIN;
    });
    $('enlaceReclamos').href = CONFIG.URL_RECLAMOS;
}

async function iniciar() {
    iniciarEncabezado();
    usuario = token ? leerToken(token) : null;

    if (!usuario) {
        mensaje('avisoSesion', 'No hay una sesión válida. Inicie sesión para usar esta pantalla.', 'error');
        return;
    }
    $('usuarioConectado').textContent = 'Usuario #' + usuario.usuario_id + ' · ' + (NOMBRE_ROL[usuario.rol] || 'Rol ' + usuario.rol);

    // Pantallas disponibles por rol (G6 p. 34): P09 -> Supervisor y Conductor (registrar entrega)
    const esSupervisor = usuario.rol === ROLES.SUPERVISOR;
    const esConductor = usuario.rol === ROLES.CONDUCTOR;
    if (!esSupervisor && !esConductor) {
        mensaje('avisoSesion', 'Su rol no tiene acceso a la pantalla P09.', 'error');
        return;
    }

    mostrar('seccionPlanificar', esSupervisor);
    mostrar('seccionRutas', true);
    mostrar('seccionEntrega', esConductor);
    mostrar('seccionConciliar', esSupervisor);

    $('consultaFecha').value = hoy();
    $('consultaFecha').addEventListener('change', () => cargarRutas());
    $('consultaRuta').addEventListener('change', cargarParadas);

    if (esSupervisor) {
        $('rutaFecha').value = hoy();
        $('rutaZona').addEventListener('change', alCambiarZona);
        $('paradaCliente').addEventListener('change', alCambiarTipo);
        $('paradaTipo').addEventListener('change', alCambiarTipo);
        $('btnAgregarParada').addEventListener('click', agregarParada);
        $('btnGuardarRuta').addEventListener('click', () => conBoton('btnGuardarRuta', guardarRuta));
        $('btnConciliar').addEventListener('click', () => conBoton('btnConciliar', conciliar));
        $('btnReporte').addEventListener('click', () => conBoton('btnReporte', reporteDiferencias));
        await Promise.all([cargarCatalogosRuta(), cargarClientesConciliacion()]);
    }
    if (esConductor) {
        firma.iniciar();
        $('btnBorrarFirma').addEventListener('click', () => firma.borrar());
        $('entregaParada').addEventListener('change', alCambiarParadaEntrega);
        $('btnRegistrarEntrega').addEventListener('click', () => conBoton('btnRegistrarEntrega', registrarEntrega));
        $('btnNoEntregada').addEventListener('click', () => conBoton('btnNoEntregada', marcarNoEntregada));
    }
    await cargarRutas();
}

document.addEventListener('DOMContentLoaded', iniciar);
