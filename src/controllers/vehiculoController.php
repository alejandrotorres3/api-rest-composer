<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\config\accesoRol; //MODULO 4: validacion de JWT + rol
use App\models\vehiculoModel;

class vehiculoController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //expresiones regulares para validar los datos
    private static $validar_numero = '/^[0-9]+$/'; //id del vehiculo
    private static $validar_placa = '/^[A-Za-z0-9-]{3,15}$/'; //placa, ej: HCM-4521
    private static $validar_texto = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ ]+$/u'; //tipo de vehiculo
    private static $validar_decimal = '/^[0-9]+(\.[0-9]{1,2})?$/'; //capacidad_kg

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //CONSULTAR los vehiculos en servicio (GET vehiculo/) -> lista "Vehiculo" de P09
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR]); //CU12: lo usa el supervisor
            echo json_encode(vehiculoModel::getAll());
            exit;
        }
    }

    //ACTUALIZAR TOTALMENTE un vehiculo (PUT vehiculo/{id}/)
    final public function put(){
        if($this->method == 'put'){
            accesoRol::validar($this->headers, [accesoRol::ADMINISTRADOR, accesoRol::SUPERVISOR]); //MODULO 4: proteger con JWT
            $id = $this->params[1] ?? '';
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('Debe ingresar el id del vehiculo en la ruta, ej: vehiculo/1/'));
            }else if(empty($this->data['placa']) || empty($this->data['tipo']) || empty($this->data['capacidad_kg'])){
                echo json_encode(responseHTTP::status400('Todos los campos son requeridos, proceda a llenarlos.'));
            }else if(!preg_match(self::$validar_placa, $this->data['placa'])){
                echo json_encode(responseHTTP::status400('La placa solo puede tener letras, numeros y guion (3 a 15 caracteres).'));
            }else if(!preg_match(self::$validar_texto, $this->data['tipo'])){
                echo json_encode(responseHTTP::status400('En el campo tipo debe ingresar solo texto.'));
            }else if(!preg_match(self::$validar_decimal, (string)$this->data['capacidad_kg']) || $this->data['capacidad_kg'] <= 0){
                echo json_encode(responseHTTP::status400('La capacidad_kg debe ser un numero mayor que cero.'));
            }else{
                $this->data['vehiculo_id'] = $id;
                new vehiculoModel($this->data);
                echo json_encode(vehiculoModel::put());
            }
            exit;
        }
    }

    //ACTUALIZAR PARCIALMENTE un vehiculo (PATCH vehiculo/{id}/) -> solo la capacidad_kg
    final public function patch(){
        if($this->method == 'patch'){
            accesoRol::validar($this->headers, [accesoRol::ADMINISTRADOR, accesoRol::SUPERVISOR]); //MODULO 4: proteger con JWT
            $id = $this->params[1] ?? '';
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('Debe ingresar el id del vehiculo en la ruta, ej: vehiculo/1/'));
            }else if(empty($this->data['capacidad_kg'])){
                echo json_encode(responseHTTP::status400('El campo capacidad_kg es requerido.'));
            }else if(!preg_match(self::$validar_decimal, (string)$this->data['capacidad_kg']) || $this->data['capacidad_kg'] <= 0){
                echo json_encode(responseHTTP::status400('La capacidad_kg debe ser un numero mayor que cero.'));
            }else{
                new vehiculoModel(['vehiculo_id' => $id, 'capacidad_kg' => $this->data['capacidad_kg']]);
                echo json_encode(vehiculoModel::patch());
            }
            exit;
        }
    }

    //ELIMINAR un vehiculo (DELETE vehiculo/{id}/) -> borrado logico: pasa a inactivo
    final public function delete(){
        if($this->method == 'delete'){
            accesoRol::validar($this->headers, [accesoRol::ADMINISTRADOR, accesoRol::SUPERVISOR]); //MODULO 4: proteger con JWT
            $id = $this->params[1] ?? '';
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('Debe ingresar el id del vehiculo en la ruta, ej: vehiculo/1/'));
            }else{
                new vehiculoModel(['vehiculo_id' => $id]);
                echo json_encode(vehiculoModel::delete());
            }
            exit;
        }
    }
}