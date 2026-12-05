<?php
//RECURSO FACTURACION - MODULO 5: facturacion mensual automatica (CU16, pantalla P11)
//Lo usan el personal de facturacion y el administrador
use App\controllers\facturacionController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$data = json_decode(file_get_contents('php://input'), true); //body JSON
$route = $_GET['route']; //ruta de la peticion
$headers = getallheaders(); //cabeceras (Authorization: Bearer <token>)

$app = new facturacionController($method, $route, $data, $headers);

switch($method){
    case 'get':
        $app->getPendientes('facturacion/pendientes/'); //?cliente_id=&mes=&anio= -> que hay para facturar
        $app->getImprimir(); //facturacion/{id}/imprimir/ -> formato de impresion 3
        break;
    case 'post':
        $app->postGenerar('facturacion/generar/'); //genera la factura del mes con su detalle
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
