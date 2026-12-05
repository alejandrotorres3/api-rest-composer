<?php
//RECURSO CONTRATO - MODULO 1: CRUD de contratos (CU02)

use App\controllers\contratoController; //clase controlador del recurso
use App\config\responseHTTP;
use App\config\Security; //para validar el token JWT

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$data = json_decode(file_get_contents('php://input'), true); //body JSON como array asociativo
$route = $_GET['route']; //ruta de la peticion
$params = explode('/', $_GET['route']); //ej: contrato/5 -> ['contrato','5']
$headers = getallheaders(); //cabeceras de la peticion

//todas las rutas de este recurso piden el token del login (Authorization: Bearer ...)
Security::validateTokenJwt(Security::secretKey(), $headers);

$app = new contratoController($method, $route, $params, $data, $headers);

//CRUD CONTRATOS (CU02)
switch($method){
    case 'post':
        $app->post('contrato/'); //registrar
        break;
    case 'get':
        $app->getAll('contrato/');  //listar activos -> GET contrato/
        $app->getById('contrato/'); //consultar uno -> GET contrato/{id}
        break;
    case 'put':
        $app->put('contrato/'); //actualizar (el id va en el body)
        break;
    case 'delete':
        $app->delete('contrato/'); //eliminar (borrado logico, el id va en el body)
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
