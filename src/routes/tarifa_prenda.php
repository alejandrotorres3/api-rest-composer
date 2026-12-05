<?php
//RECURSO TARIFA_PRENDA - MODULO 1: CRUD de tarifas por prenda (CU03)

use App\controllers\tarifaPrendaController; //clase controlador del recurso
use App\config\responseHTTP;
use App\config\Security; //para validar el token JWT

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$data = json_decode(file_get_contents('php://input'), true); //body JSON como array asociativo
$route = $_GET['route']; //ruta de la peticion
$params = explode('/', $_GET['route']); //ej: tarifa_prenda/5 -> ['tarifa_prenda','5']
$headers = getallheaders(); //cabeceras de la peticion

//todas las rutas de este recurso piden el token del login (Authorization: Bearer ...)
Security::validateTokenJwt(Security::secretKey(), $headers);

$app = new tarifaPrendaController($method, $route, $params, $data, $headers);

//CRUD TARIFAS POR PRENDA (CU03)
switch($method){
    case 'post':
        $app->post('tarifa_prenda/'); //registrar
        break;
    case 'get':
        $app->getAll('tarifa_prenda/');  //listar activos -> GET tarifa_prenda/
        $app->getById('tarifa_prenda/'); //consultar uno -> GET tarifa_prenda/{id}
        break;
    case 'put':
        $app->put('tarifa_prenda/'); //actualizar (el id va en el body)
        break;
    case 'delete':
        $app->delete('tarifa_prenda/'); //eliminar (borrado logico, el id va en el body)
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
