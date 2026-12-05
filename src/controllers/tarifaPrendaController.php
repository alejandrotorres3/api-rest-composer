<?php
//MODULO 1: tarifas por prenda de cada contrato (CU03)
namespace App\controllers;

use App\config\responseHTTP;
use App\models\tarifaPrendaModel;

class tarifaPrendaController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //expresiones regulares para validar los datos
    private static $validar_numero = '/^[1-9][0-9]*$/'; //ids mayores a 0
    private static $validar_decimal = '/^[0-9]+(\.[0-9]{1,2})?$/'; //precio con hasta 2 decimales

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data ?? []; //si no viene body dejamos un array vacio
        $this->headers = $headers;
    }

    //revisa que el precio sea un numero mayor a 0. Si falla responde y devuelve false
    private function validarPrecio(){
        if (!isset($this->data['precio']) || !preg_match(self::$validar_decimal, (string)$this->data['precio']) || $this->data['precio'] <= 0) {
            echo json_encode(responseHTTP::status400('El precio debe ser un numero mayor a 0 (maximo 2 decimales).'));
            return false;
        }
        return true;
    }

    //POST tarifa_prenda/ -> {"contrato_id":1, "tipo_prenda_id":2, "precio":35.00}
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            $d = $this->data;
            if (empty($d['contrato_id']) || empty($d['tipo_prenda_id'])) {
                echo json_encode(responseHTTP::status400('Los campos contrato_id, tipo_prenda_id y precio son requeridos.'));
            } else if (!preg_match(self::$validar_numero, (string)$d['contrato_id']) || !preg_match(self::$validar_numero, (string)$d['tipo_prenda_id'])) {
                echo json_encode(responseHTTP::status400('Los campos contrato_id y tipo_prenda_id deben ser numeros.'));
            } else if($this->validarPrecio()){
                new tarifaPrendaModel($d);
                echo json_encode(tarifaPrendaModel::post());
            }
            exit;
        }
    }

    //GET tarifa_prenda/ -> listar las tarifas activas
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            echo json_encode(tarifaPrendaModel::getAll());
            exit;
        }
    }

    //GET tarifa_prenda/{id} -> consultar una tarifa
    final public function getById($endpoint){
        if($this->method == 'get' && $endpoint == $this->params[0].'/' && !empty($this->params[1])){
            if (!preg_match(self::$validar_numero, $this->params[1])) {
                echo json_encode(responseHTTP::status400('El id de la tarifa debe ser un numero.'));
            } else {
                echo json_encode(tarifaPrendaModel::getById($this->params[1]));
            }
            exit;
        }
    }

    //PUT tarifa_prenda/ -> cambiar el precio {"tarifa_id":1, "precio":40.00}
    final public function put($endpoint){
        if($this->method == 'put' && $endpoint == $this->route){
            if (empty($this->data['tarifa_id']) || !preg_match(self::$validar_numero, (string)$this->data['tarifa_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un tarifa_id valido.'));
            } else if($this->validarPrecio()){
                new tarifaPrendaModel($this->data);
                echo json_encode(tarifaPrendaModel::put());
            }
            exit;
        }
    }

    //DELETE tarifa_prenda/ -> eliminar (borrado logico) {"tarifa_id":1}
    final public function delete($endpoint){
        if($this->method == 'delete' && $endpoint == $this->route){
            if (empty($this->data['tarifa_id']) || !preg_match(self::$validar_numero, (string)$this->data['tarifa_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un tarifa_id valido.'));
            } else {
                new tarifaPrendaModel($this->data);
                echo json_encode(tarifaPrendaModel::delete());
            }
            exit;
        }
    }
}
