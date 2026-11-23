<?php

namespace App\controllers;

use App\config\responseHTTP;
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
}
