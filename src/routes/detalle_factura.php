<?php

use App\controllers\detalleFacturaController; //cargando del nombre de espacios controllers la clase detalleFacturaController
use App\config\responseHTTP; //cargando del nombre de espacios config la clase responseHTTP
use App\config\Security; //para validar el token JWT

$method = strtolower($_SERVER['REQUEST_METHOD']); //capturando el metodo de la peticion y lo convertimos en minusculas
$data = json_decode(file_get_contents('php://input'), true); //capturando los datos enviados en el body y decodificandolos a un array asociativo
$route = $_GET['route']; //capturando la ruta de la peticion
$params = explode('/', $_GET['route']); //separando la ruta en un array, ej: detalle_factura/5 -> ['detalle_factura','5']
$headers = getallheaders(); //capturando las cabeceras de la peticion

//todas las rutas de este recurso piden el token del login (Authorization: Bearer ...)
Security::validateTokenJwt(Security::secretKey(), $headers);

$detalle = new detalleFacturaController($method, $route, $params, $data, $headers); //instancia de la clase detalleFacturaController

//CRUD DETALLE FACTURA
switch($method){
    case 'post':
        $detalle->post('detalle_factura/'); //agregar un detalle a una factura
        break;
    case 'get':
        $detalle->getAll('detalle_factura/'); //listar todos -> GET detalle_factura/
        $detalle->getById('detalle_factura/'); //consultar uno -> GET detalle_factura/{id}
        break;
    case 'put':
        $detalle->put('detalle_factura/'); //actualizar un detalle
        break;
    case 'delete':
        $detalle->delete('detalle_factura/'); //eliminar un detalle
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
