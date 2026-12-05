<?php
//RECURSO TIPO_PRENDA - MODULO 1: CRUD de tipos de prenda (CU04)

use App\controllers\tipoPrendaController; //clase controlador del recurso
use App\config\responseHTTP;
use App\config\Security; //para validar el token JWT

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$data = json_decode(file_get_contents('php://input'), true); //body JSON como array asociativo
$route = $_GET['route']; //ruta de la peticion
$params = explode('/', $_GET['route']); //ej: tipo_prenda/5 -> ['tipo_prenda','5']
$headers = getallheaders(); //cabeceras de la peticion

//todas las rutas de este recurso piden el token del login (Authorization: Bearer ...)
Security::validateTokenJwt(Security::secretKey(), $headers);

$app = new tipoPrendaController($method, $route, $params, $data, $headers);

//CRUD TIPOS DE PRENDA (CU04)
switch($method){
    case 'post':
        $app->post('tipo_prenda/'); //registrar
        break;
    case 'get':
        $app->getAll('tipo_prenda/');  //listar activos -> GET tipo_prenda/
        $app->getById('tipo_prenda/'); //consultar uno -> GET tipo_prenda/{id}
        break;
    case 'put':
        $app->put('tipo_prenda/'); //actualizar (el id va en el body)
        break;
    case 'delete':
        $app->delete('tipo_prenda/'); //eliminar (borrado logico, el id va en el body)
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
