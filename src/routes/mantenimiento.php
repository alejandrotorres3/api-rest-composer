<?php
//RECURSO MANTENIMIENTO - MODULO 5: mantenimientos de las maquinas (regla 4)
//Lo usan el administrador, el supervisor y el personal de planta
use App\controllers\mantenimientoController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$data = json_decode(file_get_contents('php://input'), true); //body JSON
$route = $_GET['route']; //ruta de la peticion
$params = explode('/', $route); //mantenimiento/{id}/ -> ['mantenimiento','1','']
$headers = getallheaders(); //cabeceras (Authorization: Bearer <token>)

$app = new mantenimientoController($method, $route, $params, $data, $headers);

//CRUD de mantenimientos (el DELETE solo lo pasa a Cancelado)
switch($method){
    case 'post':
        $app->post('mantenimiento/'); //programar un mantenimiento
        break;
    case 'get':
        $app->getAll('mantenimiento/');  //listar todos
        $app->getById('mantenimiento/'); //consultar uno -> mantenimiento/{id}/
        break;
    case 'put':
        $app->put('mantenimiento/'); //actualizar o marcar como Realizado (id en el body)
        break;
    case 'delete':
        $app->delete('mantenimiento/'); //cancelar (borrado logico, id en el body)
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
