<?php
//RECURSO CLIENTE - MODULO 1: clientes (CU02)
//(antes se llamaba clientes; se paso a singular como las demas rutas)
use App\controllers\clienteController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //capturamos el metodo que se envia
$route = $_GET['route']; //capturamos la ruta
$params = explode('/', $route); //si nos envian cliente/1/ tendriamos un array
$data = json_decode(file_get_contents("php://input"),true); //contendra la data que enviemos, array asociativo
$headers = getallheaders(); //capturando todas las cabeceras que nos envian
$id = $params[1] ?? ''; //id del cliente si viene en la ruta

$app = new clienteController($method,$route,$params,$data,$headers); //instancia clase cliente controlador

switch($method){
    case 'get':
        $app->getAll('cliente/');            //traemos todos los clientes
        $app->getCliente("cliente/{$id}/");  //traemos un cliente por su id
        break;
    case 'post':
        $app->post('cliente/'); //registramos un cliente
        break;
    case 'put':
        $app->putCliente("cliente/{$id}/"); //actualizamos totalmente un cliente
        break;
    case 'patch':
        $app->patchEstado('cliente/estado/'); //actualizamos solo el estado (activo/inactivo)
        break;
    case 'delete':
        $app->deleteCliente("cliente/{$id}/"); //eliminamos un cliente
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
