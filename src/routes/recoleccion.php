<?php
//RECURSO RECOLECCION - MODULO 2: Recoleccion, Boleta Digital y Firma (CU05 a CU08)
use App\controllers\recoleccionController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$data = json_decode(file_get_contents('php://input'), true); //body JSON
$route = $_GET['route']; //ruta de la peticion
$params = explode('/', $_GET['route']); //recoleccion/{id}/{accion}/
$headers = getallheaders(); //cabeceras (Authorization: Bearer <token>)

$recoleccion = new recoleccionController($method, $route, $params, $data, $headers); //aqui se valida el JWT

switch($method){
    case 'get':
        $recoleccion->getPrendas('recoleccion/prendas/'); //catalogo de prendas para P05
        $recoleccion->getParadas('recoleccion/paradas/'); //paradas del conductor (?fecha=AAAA-MM-DD)
        $recoleccion->getAll('recoleccion/');             //lista de boletas (?estado=&fecha=&cliente_id=)
        $recoleccion->getImprimir();                      //recoleccion/{id}/imprimir/
        $recoleccion->getById();                          //recoleccion/{id}/
        break;
    case 'post':
        $recoleccion->post('recoleccion/'); //registrar recoleccion
        $recoleccion->postFirma();          //recoleccion/{id}/firma/
        $recoleccion->postCorregir();       //recoleccion/{id}/corregir/
        $recoleccion->postRechazo();        //recoleccion/{id}/rechazo/
        break;
    case 'put':
        $recoleccion->putAnular(); //recoleccion/{id}/anular/
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
