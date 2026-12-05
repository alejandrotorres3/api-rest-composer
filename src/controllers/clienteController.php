<?php

namespace App\controllers;
use App\config\responseHTTP;
use App\config\Security;
use App\models\clienteModel;

class clienteController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    private static $validar_numero = '/^[0-9]+$/'; //validamos numeros
    private static $validar_texto = '/^[a-zA-Z0-9áéíóúÁÉÍÓÚñÑ .,&-]+$/u'; //validamos el nombre (letras con tildes, numeros y espacios)
    private static $validar_tipo = '/^(Hotel|Restaurante|Balneario)$/'; //validamos el tipo de cliente
    private static $validar_rtn = '/^[0-9]{14}$/'; //validamos el RTN (14 numeros)
    private static $validar_estado = '/^[01]$/'; //validamos el estado (1 = activo, 0 = inactivo)

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //metodo que recibe un endpoint (ruta a un recurso)
    final public function post($endpoint){
        //validamos method y endpoint
        if($this->method == 'post' && $endpoint == $this->route){
            //validamos JWT, enviando header y clave secreta
            Security::validateTokenJwt(Security::secretKey(), $this->headers); //php-jwt 7: primero la clave
            //validamos que los campos no vengan vacios
            if (empty($this->data['nombre']) || empty($this->data['tipo_cliente']) || empty($this->data['rtn']) ||
                empty($this->data['direccion']) || empty($this->data['zona']) || empty($this->data['telefono']) || empty($this->data['correo'])) {
                echo json_encode(responseHTTP::status400('Todos los campos son requeridos, proceda a llenarlos.'));
                //validamos que los campos de texto sean de texto mediante preg_match evaluamos expresiones regulares
            } else if (!preg_match(self::$validar_texto, $this->data['nombre'])) {
                echo json_encode(responseHTTP::status400('El nombre solo admite letras, numeros, espacios y . , & -'));
                //validamos el tipo de cliente
            } else if (!preg_match(self::$validar_tipo, $this->data['tipo_cliente'])) {
                echo json_encode(responseHTTP::status400('El tipo de cliente debe ser Hotel, Restaurante o Balneario.'));
                //validamos que el RTN contenga solo numeros
            } else if (!preg_match(self::$validar_rtn, $this->data['rtn'])) {
                echo json_encode(responseHTTP::status400('En el campo RTN debe ingresar 14 numeros.'));
                //validamos que el telefono contenga solo numeros
            } else if (!preg_match(self::$validar_numero, $this->data['telefono'])) {
                echo json_encode(responseHTTP::status400('En el campo telefono debe ingresar solo numeros.'));
                //validamos que el correo tenga el formato correcto
            } else if (!filter_var($this->data['correo'], FILTER_VALIDATE_EMAIL)) {
                echo json_encode(responseHTTP::status400('El correo debe tener el formato correcto.'));
            } else {
                new clienteModel($this->data);
                echo json_encode(clienteModel::post());
            }
            exit;
        }
    }

    //metodo para traer todos los clientes
    final public function getAll($endpoint){
        //validamos method y endpoint
        if($this->method == 'get' && $endpoint == $this->route){
            //validamos JWT, enviando header y clave secreta
            Security::validateTokenJwt(Security::secretKey(), $this->headers); //php-jwt 7: primero la clave
            echo json_encode(clienteModel::getAll());
            exit;
        }
    }

    //metodo para traer un cliente en particular
    final public function getCliente($endpoint){
        //validamos method y endpoint
        if($this->method == 'get' && $endpoint == $this->route){
            //validamos JWT, enviando header y clave secreta
            Security::validateTokenJwt(Security::secretKey(), $this->headers); //php-jwt 7: primero la clave
            $id = $this->params[1];
            if(!isset($id)){
                echo json_encode(responseHTTP::status400('Debe ingresar el ID del cliente para proceder!'));
            } else if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('El ID debe contener solo numeros!'));
            }else{
                clienteModel::setId($id);
                echo json_encode(clienteModel::getCliente());
                exit;
            }
            exit;
        }
    }

    //metodo para actualizar TOTALMENTE un cliente
    final public function putCliente($endpoint){
        //validamos method y endpoint
        if($this->method == 'put' && $endpoint == $this->route){
            //validamos JWT, enviando header y clave secreta
            Security::validateTokenJwt(Security::secretKey(), $this->headers); //php-jwt 7: primero la clave
            $id = $this->params[1];
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('El ID debe contener solo numeros!'));
                //validamos que los campos no vengan vacios
            } else if (empty($this->data['nombre']) || empty($this->data['tipo_cliente']) || empty($this->data['rtn']) ||
                empty($this->data['direccion']) || empty($this->data['zona']) || empty($this->data['telefono']) || empty($this->data['correo'])) {
                echo json_encode(responseHTTP::status400('Todos los campos son requeridos, proceda a llenarlos.'));
            } else if (!preg_match(self::$validar_texto, $this->data['nombre'])) {
                echo json_encode(responseHTTP::status400('El nombre solo admite letras, numeros, espacios y . , & -'));
            } else if (!preg_match(self::$validar_tipo, $this->data['tipo_cliente'])) {
                echo json_encode(responseHTTP::status400('El tipo de cliente debe ser Hotel, Restaurante o Balneario.'));
            } else if (!preg_match(self::$validar_rtn, $this->data['rtn'])) {
                echo json_encode(responseHTTP::status400('En el campo RTN debe ingresar 14 numeros.'));
            } else if (!preg_match(self::$validar_numero, $this->data['telefono'])) {
                echo json_encode(responseHTTP::status400('En el campo telefono debe ingresar solo numeros.'));
            } else if (!filter_var($this->data['correo'], FILTER_VALIDATE_EMAIL)) {
                echo json_encode(responseHTTP::status400('El correo debe tener el formato correcto.'));
            } else {
                new clienteModel($this->data);
                clienteModel::setId($id);
                echo json_encode(clienteModel::putCliente());
            }
            exit;
        }
    }

    //metodo para actualizar PARCIALMENTE un cliente (solo el estado activo/inactivo)
    final public function patchEstado($endpoint){
        //validamos method y endpoint
        if($this->method == 'patch' && $endpoint == $this->route){
            //validamos JWT, enviando header y clave secreta
            Security::validateTokenJwt(Security::secretKey(), $this->headers); //php-jwt 7: primero la clave
            if (empty($this->data['cliente_id']) || !isset($this->data['activo'])) {
                echo json_encode(responseHTTP::status400('Todos los campos son requeridos, proceda a llenarlos.'));
            } else if (!preg_match(self::$validar_numero, $this->data['cliente_id'])) {
                echo json_encode(responseHTTP::status400('El ID debe contener solo numeros!'));
            } else if (!preg_match(self::$validar_estado, $this->data['activo'])) {
                echo json_encode(responseHTTP::status400('El estado debe ser 1 (activo) o 0 (inactivo).'));
            } else {
                clienteModel::setId($this->data['cliente_id']);
                clienteModel::setActivo($this->data['activo']);
                echo json_encode(clienteModel::patchEstado());
            }
            exit;
        }
    }

    //metodo para eliminar un cliente
    final public function deleteCliente($endpoint){
        //validamos method y endpoint
        if($this->method == 'delete' && $endpoint == $this->route){
            //validamos JWT, enviando header y clave secreta
            Security::validateTokenJwt(Security::secretKey(), $this->headers); //php-jwt 7: primero la clave
            $id = $this->params[1];
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('El ID debe contener solo numeros!'));
            }else{
                clienteModel::setId($id);
                echo json_encode(clienteModel::deleteCliente());
            }
            exit;
        }
    }
}
