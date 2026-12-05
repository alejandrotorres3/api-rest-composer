<?php

use App\controllers\entregaController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //tipo de peticion
$data = json_decode(file_get_contents('php://input'), true); //datos del body
$route = $_GET['route']; //ruta, ej: entrega/ o entrega/3/
$params = explode('/', $route);
$headers = getallheaders();

$entrega = new entregaController($method, $route, $params, $data, $headers);

switch($method){
    case 'post':
        $entrega->post('entrega/'); //Registrar entrega
        echo json_encode(responseHTTP::status404());
        break;
    case 'get':
        $entrega->getImprimir(); //entrega/{boleta_ent_id}/imprimir/ -> formato de impresion 2
        $entrega->getBoleta(); //entrega/{boleta_ent_id}/
        echo json_encode(responseHTTP::status404());
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        break;
}
