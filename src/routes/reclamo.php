<?php

use App\controllers\reclamoController; //cargando del nombre de espacios controllers la clase reclamoController
use App\config\responseHTTP; //cargando del nombre de espacios config la clase responseHTTP
use App\config\Security; //para validar el token JWT

$method = strtolower($_SERVER['REQUEST_METHOD']); //capturando el metodo de la peticion y lo convertimos en minusculas
$data = json_decode(file_get_contents('php://input'), true); //capturando los datos enviados en el body y decodificandolos a un array asociativo
$route = $_GET['route']; //capturando la ruta de la peticion
$params = explode('/', $_GET['route']); //separando la ruta en un array, ej: reclamo/5 -> ['reclamo','5']
$headers = getallheaders(); //capturando las cabeceras de la peticion

//todas las rutas de este recurso piden el token del login (Authorization: Bearer ...)
Security::validateTokenJwt(Security::secretKey(), $headers);

$reclamo = new reclamoController($method, $route, $params, $data, $headers); //instancia de la clase reclamoController

//CRUD RECLAMOS
switch($method){
    case 'post':
        $reclamo->post('reclamo/'); //registrar un reclamo
        break;
    case 'get':
        $reclamo->getAll('reclamo/'); //listar todos -> GET reclamo/
        $reclamo->getById('reclamo/'); //consultar uno -> GET reclamo/{id}
        break;
    case 'put':
        $reclamo->put('reclamo/'); //actualizar un reclamo
        break;
    case 'delete':
        $reclamo->delete('reclamo/'); //eliminar un reclamo
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
