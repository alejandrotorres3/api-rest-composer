<?php

use App\controllers\userController; //cargando del nombre de espacios controllers la clase userController
use App\config\responseHTTP; //cargando del nombre de espacios config la clase responseHTTP

$method = strtolower($_SERVER['REQUEST_METHOD']); //capturando el metodo de la peticion y lo convertimos en minusculas
$data = json_decode(file_get_contents('php://input'), true); //capturando los datos enviados en el body de la peticion y decodificandolos a un array asociativo
$route = $_GET['route']; //capturando la ruta de la peticion
$params = explode('/', $_GET['route']); //capturando los parametros enviados en la ruta de la peticion y separandolos en un array
$headers = getallheaders(); //capturando las cabeceras de la peticion

//print_r($headers);
$user = new userController($method, $route, $params, $data, $headers); //instancia de la clase userController


//print_r($data);


switch($method){
    case 'post':
        $user->post('user/'); //llamando a la clase userController y al metodo post (registrar usuario)
        echo json_encode(responseHTTP::status404()); //si la ruta no coincide con user/
        break;
    case 'get':
        $user->getAll('user/'); //getAll traeremos todos los usuarios registrados (activos)
        $user->getUser("user/" . ($params[1] ?? '') . "/"); //traemos la info de un usuario en particular (por usuario_id)
        echo json_encode(responseHTTP::status404()); //si la ruta no coincide
        break;
    case 'patch':
        $user->patchPassword('user/password/'); //metodo para actualizar la contraseña
        echo json_encode(responseHTTP::status404()); //si la ruta no coincide con user/password/
        break;
    case 'put':
        $user->put('user/'); //actualizar un usuario completo (body con usuario_id)
        echo json_encode(responseHTTP::status404()); //si la ruta no coincide con user/
        break;
    case 'delete':
        $user->delete('user/'); //eliminar usuario (borrado logico) body: {"usuario_id": 5}
        echo json_encode(responseHTTP::status404()); //si la ruta no coincide con user/
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!')); //llamando a la clase responseHTTP y al metodo estatico status404
        break;
}