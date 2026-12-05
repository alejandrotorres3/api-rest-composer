<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\config\Security; //para validar el JWT
use App\models\userModel;

class userController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //expresiones regulares para validar los datos que llegan en la peticion
    private static $validar_rol = '/^[1-6]{1,1}$/'; //validamos el rol (1=Administrador, 2=Conductor/recolector, 3=Personal de planta, 4=Supervisor, 5=Facturacion, 6=Cliente)
    private static $validar_numero = '/^[0-9]+$/'; //validamos numeros (cliente_id)
    private static $validar_texto = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ ]+$/u'; //validamos texto con espacios y tildes (nombre_completo)
    private static $validar_usuario = '/^[a-zA-Z0-9_]+$/'; //validamos el nombre de usuario (ej: conductor1, hotel_demo)

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }
    //esta forma de poder inicializar un objeto solo se puede en PHP8
    //directamente definir los argumentos en el constructor e inicializarlos
    /*public function __construct(
        private string $method,
        private string $route,
        private string $params,
        private $data,
        private $headers
    ){}*/

    //metodo que recibe un endpoint (ruta a un recurso) para registrar un usuario
    final public function post($endpoint){
        //validamos method y endpoint
        if($this->method == 'post' && $endpoint == $this->route){
            //linea que agregamos para proteger la peticion post
            //validamos JWT, enviando clave secreta y headers
            Security::validateTokenJwt(Security::secretKey(), $this->headers);

            //validamos que los campos no vengan vacios
            if (empty($this->data['nombre_usuario']) || empty($this->data['nombre_completo']) || empty($this->data['correo']) ||
                empty($this->data['rol']) || empty($this->data['clave']) || empty($this->data['confirmaClave'])) {
                echo json_encode(responseHTTP::status400('Todos los campos son requeridos, proceda a llenarlos.'));
                //validamos el nombre de usuario (letras, numeros y guion bajo)
            } else if (!preg_match(self::$validar_usuario, $this->data['nombre_usuario'])) {
                echo json_encode(responseHTTP::status400('En el campo nombre_usuario solo se permiten letras, numeros y guion bajo.'));
                //validamos que los campos de texto sean de texto mediante preg_match evaluamos expresiones regulares
            } else if (!preg_match(self::$validar_texto, $this->data['nombre_completo'])) {
                echo json_encode(responseHTTP::status400('En el campo nombre_completo debe ingresar solo texto.'));
                //validamos que el correo tenga el formato correcto
                //filter_var permite crear un filtro especifico y luego validar a partir de este
            } else if (!filter_var($this->data['correo'], FILTER_VALIDATE_EMAIL)) {
                echo json_encode(responseHTTP::status400('El correo debe tener el formato correcto.'));
                //validamos el rol
            } else if (!preg_match(self::$validar_rol,$this->data['rol'])) {
                echo json_encode(responseHTTP::status400('El rol es invalido'));
                //si el rol es Cliente (6) debe venir el cliente_id y ser numerico
            } else if ($this->data['rol'] == 6 && (empty($this->data['cliente_id']) || !preg_match(self::$validar_numero, $this->data['cliente_id']))) {
                echo json_encode(responseHTTP::status400('Para el rol Cliente debe ingresar un cliente_id numerico.'));
                //validamos que las contraseñas coincidan
            } else if ($this->data['clave'] !== $this->data['confirmaClave']) {
                echo json_encode(responseHTTP::status400('Las contraseñas no coinciden.'));
            } else {
                new userModel($this->data); //instanciamos el modelo con la data recibida
                echo json_encode(userModel::post());
            }
            exit;
        }
    }
    //DELETE user/ -> eliminar un usuario (borrado logico: queda inactivo)
    //body: {"usuario_id": 5}
    final public function delete($endpoint){
        if($this->method == 'delete' && $endpoint == $this->route){
            //validamos JWT, enviando clave secreta y headers
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $id = $this->data['usuario_id'] ?? '';
            if(empty($id) || !preg_match(self::$validar_numero, (string)$id)){
                echo json_encode(responseHTTP::status400('Debe enviar un usuario_id valido.'));
            }else{
                userModel::setUsuarioId($id);
                echo json_encode(userModel::UserDelete());
            }
            exit;
        }
    }

    //GET user/ -> traemos todos los usuarios activos
    final public function getAll($endpoint){
        //validamos method y endpoint
        if($this->method == 'get' && $endpoint == $this->route){
            //validamos JWT, enviando clave secreta y headers
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            echo json_encode(userModel::getAll());
            exit;
        }
    }

    //GET user/{usuario_id}/ -> traemos un usuario en particular
    final public function getUser($endpoint){
        //validamos method y endpoint
        if($this->method == 'get' && $endpoint == $this->route){
            //validamos JWT, enviando clave secreta y headers
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $id = $this->params[1] ?? '';
            if(empty($id)){
                echo json_encode(responseHTTP::status400('Debe ingresar el usuario_id para proceder!'));
            }else if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('El usuario_id debe contener solo numeros!'));
            }else{
                userModel::setUsuarioId($id);
                echo json_encode(userModel::getUser());
            }
            exit;
        }
    }

    //PATCH user/password/ -> actualizar solo la contraseña
    //body: {"usuario_id":2, "clave_actual":"Conductor123", "clave":"Nueva123", "confirmaClave":"Nueva123"}
    final public function patchPassword($endpoint){
        //validamos method y endpoint
        if($this->method == 'patch' && $endpoint == $this->route){
            //validamos JWT, enviando clave secreta y headers
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $d = $this->data ?? [];
            //validamos que los campos no vengan vacios
            if(empty($d['usuario_id']) || empty($d['clave_actual']) || empty($d['clave']) || empty($d['confirmaClave'])){
                echo json_encode(responseHTTP::status400('Los campos usuario_id, clave_actual, clave y confirmaClave son requeridos.'));
            }else if(!preg_match(self::$validar_numero, (string)$d['usuario_id'])){
                echo json_encode(responseHTTP::status400('El usuario_id debe contener solo numeros.'));
                //validamos que la nueva clave y su confirmacion coincidan
            }else if($d['clave'] !== $d['confirmaClave']){
                echo json_encode(responseHTTP::status400('Las contraseñas no coinciden.'));
            }else{
                userModel::setUsuarioId($d['usuario_id']);
                userModel::setClave($d['clave']);
                echo json_encode(userModel::patchPassword($d['clave_actual']));
            }
            exit;
        }
    }

    //PUT user/ -> actualizar un usuario completo
    //body: {"usuario_id":5, "nombre_completo":"...", "correo":"...", "rol":3, "cliente_id":null}
    final public function put($endpoint){
        //validamos method y endpoint
        if($this->method == 'put' && $endpoint == $this->route){
            //validamos JWT, enviando clave secreta y headers
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $d = $this->data ?? [];
            //validamos que los campos no vengan vacios
            if(empty($d['usuario_id']) || empty($d['nombre_completo']) || empty($d['correo']) || empty($d['rol'])){
                echo json_encode(responseHTTP::status400('Los campos usuario_id, nombre_completo, correo y rol son requeridos.'));
            }else if(!preg_match(self::$validar_numero, (string)$d['usuario_id'])){
                echo json_encode(responseHTTP::status400('El usuario_id debe contener solo numeros.'));
            }else if(!preg_match(self::$validar_texto, $d['nombre_completo'])){
                echo json_encode(responseHTTP::status400('En el campo nombre_completo debe ingresar solo texto.'));
            }else if(!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)){
                echo json_encode(responseHTTP::status400('El correo debe tener el formato correcto.'));
            }else if(!preg_match(self::$validar_rol, (string)$d['rol'])){
                echo json_encode(responseHTTP::status400('El rol es invalido'));
                //si el rol es Cliente (6) debe venir el cliente_id y ser numerico
            }else if($d['rol'] == 6 && (empty($d['cliente_id']) || !preg_match(self::$validar_numero, (string)$d['cliente_id']))){
                echo json_encode(responseHTTP::status400('Para el rol Cliente debe ingresar un cliente_id numerico.'));
            }else{
                userModel::setUsuarioId($d['usuario_id']);
                userModel::setNombreCompleto(trim($d['nombre_completo']));
                userModel::setCorreo($d['correo']);
                userModel::setRol($d['rol']);
                //solo el rol Cliente lleva cliente_id, los demas quedan vacios
                userModel::setClienteId($d['rol'] == 6 ? $d['cliente_id'] : null);
                echo json_encode(userModel::put());
            }
            exit;
        }
    }

    //CU01 - login con JWT (viene del Modulo 2, se le agrego el correo como en el Modulo 1)
    //Forma 1 (manual): GET  auth/{usuario o correo}/{clave}/
    //Forma 2: POST auth/login/  body: {"nombre_usuario":"conductor1","clave":"Conductor123"}
    final public function getLogin($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            $usuario = urldecode($this->params[1] ?? '');
            $clave = urldecode($this->params[2] ?? '');
        }else if($this->method == 'post' && $endpoint == $this->route){
            //se puede mandar nombre_usuario o correo
            $usuario = $this->data['nombre_usuario'] ?? ($this->data['correo'] ?? '');
            $clave = $this->data['clave'] ?? '';
        }else{
            return; //no es este endpoint
        }

        if(empty($usuario) || empty($clave)){
            echo json_encode(responseHTTP::status400('El usuario y la clave son requeridos.'));
        }else if(strpos($usuario, '@') !== false && !filter_var($usuario, FILTER_VALIDATE_EMAIL)){
            //si trae @ revisamos que sea un correo valido
            echo json_encode(responseHTTP::status400('El correo debe tener el formato correcto.'));
        }else if(strpos($usuario, '@') === false && !preg_match(self::$validar_usuario, $usuario)){
            echo json_encode(responseHTTP::status400('El usuario solo admite letras, numeros y guion bajo.'));
        }else{
            echo json_encode(userModel::login(strtolower($usuario), $clave));
        }
        exit;
    }
}
