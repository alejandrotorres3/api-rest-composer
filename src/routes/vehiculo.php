<?php

use App\controllers\vehiculoController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //tipo de peticion (put, delete...)
$data = json_decode(file_get_contents('php://input'), true); //datos enviados en el body
$route = $_GET['route']; //ruta, ej: vehiculo/1/
$params = explode('/', $route); //params[1] es el id del vehiculo
$headers = getallheaders();

$vehiculo = new vehiculoController($method, $route, $params, $data, $headers);

switch($method){
    case 'get':
        $vehiculo->getAll('vehiculo/'); //listar vehiculos en servicio (MODULO 4)
        echo json_encode(responseHTTP::status404()); //si la ruta no coincide
        break;
    case 'put':
        $vehiculo->put(); //actualizar
        break;
    case 'patch':
        $vehiculo->patch(); //actualizar solo la capacidad
        break;
    case 'delete':
        $vehiculo->delete(); //eliminar (borrado logico)
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        break;
}