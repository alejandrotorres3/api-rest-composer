<?php

use App\controllers\paradaController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //tipo de peticion
$data = json_decode(file_get_contents('php://input'), true); //datos del body
$route = $_GET['route']; //ruta, ej: parada/7/
$params = explode('/', $route);
$headers = getallheaders();

$parada = new paradaController($method, $route, $params, $data, $headers);

switch($method){
    case 'get':
        $parada->getParada(); //parada/{id}/ -> datos y prendas a digitar
        echo json_encode(responseHTTP::status404());
        break;
    case 'patch':
        $parada->patch(); //parada/{id}/ -> Marcar como no entregada
        echo json_encode(responseHTTP::status404());
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        break;
}
