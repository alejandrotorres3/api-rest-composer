/* Modulo 2 - funciones compartidas de P05 y P06 */
// La API esta en <proyecto>/public/ y este archivo en <proyecto>/frontend/modulo2/
const API = new URL('../../public/', location.href).href;

const Sesion = {
  get token(){ return localStorage.getItem('m2_token'); },
  get usuario(){ try{ return JSON.parse(localStorage.getItem('m2_usuario')) || null; }catch(e){ return null; } },
  guardar(token, usuario){ localStorage.setItem('m2_token', token); localStorage.setItem('m2_usuario', JSON.stringify(usuario)); },
  cerrar(){ localStorage.removeItem('m2_token'); localStorage.removeItem('m2_usuario'); location.href = 'index.html'; }
};

// Error de red (sin conexion) para distinguirlo de un error de la API
class SinConexion extends Error {}

async function api(ruta, opciones = {}){
  const cfg = { method: opciones.method || 'GET', headers: { 'Content-Type': 'application/json' } };
  if(Sesion.token) cfg.headers['Authorization'] = 'Bearer ' + Sesion.token;
  if(opciones.body) cfg.body = JSON.stringify(opciones.body);
  let resp;
  try{ resp = await fetch(API + ruta, cfg); }
  catch(e){ throw new SinConexion('Sin conexion con el servidor'); }
  if(opciones.html){
    if(!resp.ok) throw new Error('No se pudo generar el formato de impresion');
    return resp.text();
  }
  let json;
  try{ json = await resp.json(); }catch(e){ throw new Error('Respuesta invalida del servidor (' + resp.status + ')'); }
  if(resp.status === 401 && /token/i.test(json.message || '')){ Sesion.cerrar(); }
  if(!resp.ok || json.status !== 'OK') throw new Error(json.message || 'Error en la solicitud');
  return json;
}

function mostrarMensaje(el, tipo, texto){
  el.className = 'mensaje ' + tipo;
  el.textContent = texto;
  if(tipo === 'ok') setTimeout(() => { el.className = 'mensaje'; }, 6000);
}

function esc(v){
  return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function encabezado(titulo){
  const u = Sesion.usuario;
  const h = document.querySelector('header');
  h.innerHTML = `<h1>Lavandería Industrial · ${esc(titulo)}</h1>
    <div class="usuario">${u ? esc(u.nombre_completo) + ' (' + esc(u.rol) + ')' : ''}
    ${u ? '<button id="salir">Cerrar sesión</button>' : ''}</div>`;
  const b = document.getElementById('salir');
  if(b) b.onclick = () => Sesion.cerrar();
}

function claseEstado(estado){
  return { 'Pendiente de firma':'pendiente', 'Firmada':'firmada', 'Anulada':'anulada' }[estado] || '';
}

// abre cualquier formato de impresion del API (ej: factura/{id}/imprimir/) en otra pestaña
// se usa en P11 y P13 (factura); funciona igual que imprimirBoleta de abajo
async function imprimirFormato(ruta){
  const ventana = window.open('', '_blank');
  try{
    const html = await api(ruta, { html: true });
    ventana.location.href = URL.createObjectURL(new Blob([html], { type: 'text/html' }));
  }catch(e){
    ventana.close();
    alert(e.message);
  }
}

// CU08: pide el formato con el token y lo abre en otra pestaña para imprimir o guardar como PDF
async function imprimirBoleta(id){
  const ventana = window.open('', '_blank');
  try{
    const html = await api('recoleccion/' + id + '/imprimir/', { html: true });
    const url = URL.createObjectURL(new Blob([html], { type: 'text/html' }));
    ventana.location.href = url;
  }catch(e){
    ventana.close();
    alert(e.message);
  }
}
