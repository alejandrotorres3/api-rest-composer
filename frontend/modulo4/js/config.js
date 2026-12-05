// =====================================================================
// CONFIGURACION DE LA PANTALLA P09 (Modulo 4)
// Este es el UNICO archivo que hay que ajustar al integrar con el
// login (P01) y el menu (P02) de la aplicacion completa.
// =====================================================================
const CONFIG = {
    // Direccion de la API: como la pantalla
    // esta en frontend/modulo4 se usa '../../public/'.
    API_BASE: '../../public/',

    // Nombre con el que el LOGIN general guarda el token JWT en el navegador.
    // Cuando exista la pantalla de login, confirmar este nombre con quien la haga.
    TOKEN_KEY: 'm2_token', // en el proyecto unido se usa el login de la pantalla del Modulo 2

    // Pantallas de otros modulos (cambiar cuando existan sus archivos reales)
    URL_LOGIN: '../modulo2/index.html', // P01: por ahora se entra por la pantalla del Modulo 2
    URL_MENU: 'menu.html',        // P02 Menu principal
    URL_RECLAMOS: 'reclamos.html' // P10 Reclamos (Modulo 5)
};

// Roles segun la tabla roles (database/lavanderia_bd.sql)
const ROLES = { ADMINISTRADOR: 1, CONDUCTOR: 2, SUPERVISOR: 4 };
const NOMBRE_ROL = {
    1: 'Administrador del sistema', 2: 'Conductor/recolector', 3: 'Personal de planta',
    4: 'Supervisor de la lavandería', 5: 'Personal de facturación', 6: 'Cliente'
};
