<?php
//RECURSO AUTH: login de usuarios con JWT (CU01)
//(antes aqui estaban las pruebas del manual; se quitaron porque mostraban el SECRET_KEY)
use App\controllers\userController;
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$data = json_decode(file_get_contents('php://input'), true); //body JSON
$route = $_GET['route']; //ruta de la peticion
$params = explode('/', $_GET['route']); //parametros de la ruta: auth/usuario/clave/
$headers = getallheaders();

$auth = new userController($method, $route, $params, $data, $headers);

switch($method){
    case 'get':
        //GET auth/{usuario o correo}/{clave}/  (forma del manual)
        $auth->getLogin('auth/'.($params[1] ?? '').'/'.($params[2] ?? '').'/');
        echo json_encode(responseHTTP::status400('Use auth/{usuario}/{clave}/ o POST auth/login/'));
        break;
    case 'post':
        //POST auth/login/  body: {"nombre_usuario":"conductor1","clave":"Conductor123"}
        $auth->getLogin('auth/login/');
        echo json_encode(responseHTTP::status404());
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        break;
}
