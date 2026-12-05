<?php

use App\controllers\conciliacionController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //tipo de peticion
$data = json_decode(file_get_contents('php://input'), true); //datos del body
$route = $_GET['route']; //ruta sin el ?..., ej: conciliacion/
$params = explode('/', $route);
$headers = getallheaders();

$conciliacion = new conciliacionController($method, $route, $params, $data, $headers);

switch($method){
    case 'post':
        $conciliacion->post('conciliacion/'); //Conciliar
        echo json_encode(responseHTTP::status404());
        break;
    case 'get':
        $conciliacion->getAll('conciliacion/'); //Reporte de diferencias
        echo json_encode(responseHTTP::status404());
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        break;
}
