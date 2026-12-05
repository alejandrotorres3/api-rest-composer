<?php
//RECURSO INDICADORES - MODULO 5: dashboard de KPIs (CU18, pantalla P12)
//Lo usan el supervisor y el administrador
use App\controllers\indicadorController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$route = $_GET['route']; //ruta de la peticion
$headers = getallheaders(); //cabeceras (Authorization: Bearer <token>)

$app = new indicadorController($method, $route, $headers);

switch($method){
    case 'get':
        $app->getMenu('indicadores/menu/');   //4 indicadores rapidos del menu P02
        $app->getIndicadores('indicadores/'); //?cliente_id=&fecha_inicio=&fecha_fin=
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
