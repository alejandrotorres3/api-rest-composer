<?php
//RECURSO PORTAL - MODULO 5: portal del cliente (CU17, pantalla P13)
//Solo entra el rol Cliente y solo ve sus propias facturas
use App\controllers\portalController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$route = $_GET['route']; //ruta de la peticion
$params = explode('/', $route); //portal/{factura_id}/ -> ['portal','5','']
$headers = getallheaders(); //cabeceras (Authorization: Bearer <token>)

$app = new portalController($method, $route, $params, $headers);

switch($method){
    case 'get':
        $app->getFacturas('portal/');                       //facturas del periodo (?fecha_inicio=&fecha_fin=)
        $app->getFactura("portal/" . ($params[1] ?? '') . "/"); //detalle de una factura
        $app->getImprimir(); //portal/{id}/imprimir/ -> formato de impresion 3
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
