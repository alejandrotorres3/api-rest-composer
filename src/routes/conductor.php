<?php

use App\controllers\conductorController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //tipo de peticion
$data = json_decode(file_get_contents('php://input'), true); //datos del body
$route = $_GET['route']; //ruta, ej: conductor/
$params = explode('/', $route);
$headers = getallheaders();

$conductor = new conductorController($method, $route, $params, $data, $headers);

switch($method){
    case 'get':
        $conductor->getAll('conductor/'); //listar conductores
        echo json_encode(responseHTTP::status404()); //si la ruta no coincide
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        break;
}
