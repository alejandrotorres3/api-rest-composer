<?php

use App\controllers\facturaController; //cargando del nombre de espacios controllers la clase facturaController
use App\config\responseHTTP; //cargando del nombre de espacios config la clase responseHTTP
use App\config\Security; //para validar el token JWT

$method = strtolower($_SERVER['REQUEST_METHOD']); //capturando el metodo de la peticion y lo convertimos en minusculas
$data = json_decode(file_get_contents('php://input'), true); //capturando los datos enviados en el body y decodificandolos a un array asociativo
$route = $_GET['route']; //capturando la ruta de la peticion
$params = explode('/', $_GET['route']); //separando la ruta en un array, ej: factura/5 -> ['factura','5']
$headers = getallheaders(); //capturando las cabeceras de la peticion

//todas las rutas de este recurso piden el token del login (Authorization: Bearer ...)
Security::validateTokenJwt(Security::secretKey(), $headers);

$factura = new facturaController($method, $route, $params, $data, $headers); //instancia de la clase facturaController

//CRUD FACTURAS
switch($method){
    case 'post':
        $factura->post('factura/'); //registrar una factura
        break;
    case 'get':
        $factura->getAll('factura/'); //listar todos -> GET factura/
        $factura->getById('factura/'); //consultar uno -> GET factura/{id}
        break;
    case 'put':
        $factura->put('factura/'); //actualizar una factura
        break;
    case 'delete':
        $factura->delete('factura/'); //eliminar una factura
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
