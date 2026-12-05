<?php

use App\controllers\rutaController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //tipo de peticion
$data = json_decode(file_get_contents('php://input'), true); //datos del body (array asociativo)
$route = $_GET['route']; //ruta sin el ?..., ej: ruta/5/
$params = explode('/', $route);
$headers = getallheaders();

$ruta = new rutaController($method, $route, $params, $data, $headers);

switch($method){
    case 'get':
        //cada metodo revisa si la URL es la suya; si coincide responde y termina (exit)
        $ruta->getZonas('ruta/zonas/');       //zonas para la lista de P09
        $ruta->getClientes('ruta/clientes/'); //clientes (todos, o de una zona con ?zona=...)
        $ruta->getOrdenes();                  //ruta/ordenes/{cliente_id}/
        $ruta->getAll('ruta/');               //rutas del dia (?fecha=...)
        $ruta->getRuta();                     //ruta/{id}/
        echo json_encode(responseHTTP::status404()); //ninguna coincidio
        break;
    case 'post':
        $ruta->post('ruta/'); //Guardar ruta
        echo json_encode(responseHTTP::status404());
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        break;
}
