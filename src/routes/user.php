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

//CRUD USER
switch($method){
    case 'post':
        $user->post('user/'); //llamando al metodo post de userController (registrar usuario)
        echo json_encode(responseHTTP::status404()); //si la ruta no coincide con user/
        break;
    case 'get':
        echo json_encode(responseHTTP::status200('Metodo GET no implementado!')); //llamando a la clase responseHTTP y al metodo estatico status200
        break;
    case 'put':
        echo json_encode(responseHTTP::status200('Metodo PUT no implementado!')); //llamando a la clase responseHTTP y al metodo estatico status200
        break;
    case 'delete':
        echo json_encode(responseHTTP::status200('Metodo DELETE no implementado!')); //llamando a la clase responseHTTP y al metodo estatico status200
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!')); //llamando a la clase responseHTTP y al metodo estatico status404
        break;
}