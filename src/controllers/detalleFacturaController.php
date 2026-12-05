<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\models\detalleFacturaModel;

class detalleFacturaController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    private static $validar_numero = '/^[1-9][0-9]*$/'; //numeros enteros mayores a 0
    private static $validar_decimal = '/^[0-9]+(\.[0-9]{1,2})?$/'; //numeros con hasta 2 decimales

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //valida cantidad, peso y tarifa (se usan en POST y PUT). Retorna el mensaje de error o null si todo esta bien
    private function validarMontos(){
        if (!preg_match(self::$validar_numero, $this->data['cantidad'])) {
            return 'La cantidad debe ser un numero mayor a 0.';
        } else if (!preg_match(self::$validar_decimal, $this->data['peso_kg']) || $this->data['peso_kg'] <= 0) {
            return 'El peso_kg debe ser un numero mayor a 0 con maximo 2 decimales.';
        } else if (!preg_match(self::$validar_decimal, $this->data['tarifa_aplicada']) || $this->data['tarifa_aplicada'] <= 0) {
            return 'La tarifa_aplicada debe ser un numero mayor a 0 con maximo 2 decimales.';
        }
        return null;
    }

    //POST detalle_factura/ -> agregar un detalle a una factura
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            if (empty($this->data['factura_id']) || empty($this->data['boleta_ent_id']) || empty($this->data['tipo_prenda_id']) ||
                empty($this->data['cantidad']) || empty($this->data['peso_kg']) || empty($this->data['tarifa_aplicada'])) {
                echo json_encode(responseHTTP::status400('Los campos factura_id, boleta_ent_id, tipo_prenda_id, cantidad, peso_kg y tarifa_aplicada son requeridos.'));
            } else if (!preg_match(self::$validar_numero, $this->data['factura_id']) || !preg_match(self::$validar_numero, $this->data['boleta_ent_id']) ||
                       !preg_match(self::$validar_numero, $this->data['tipo_prenda_id'])) {
                echo json_encode(responseHTTP::status400('Los campos factura_id, boleta_ent_id y tipo_prenda_id deben ser numeros.'));
            } else if ($error = $this->validarMontos()) {
                echo json_encode(responseHTTP::status400($error));
            } else {
                new detalleFacturaModel($this->data);
                echo json_encode(detalleFacturaModel::post());
            }
            exit;
        }
    }

    //GET detalle_factura/ -> listar todos los detalles
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            echo json_encode(detalleFacturaModel::getAll());
            exit;
        }
    }

    //GET detalle_factura/{id} -> consultar un detalle por su id
    final public function getById($endpoint){
        if($this->method == 'get' && $endpoint == $this->params[0].'/' && !empty($this->params[1])){
            if (!preg_match(self::$validar_numero, $this->params[1])) {
                echo json_encode(responseHTTP::status400('El id del detalle debe ser un numero.'));
            } else {
                echo json_encode(detalleFacturaModel::getById($this->params[1]));
            }
            exit;
        }
    }

    //PUT detalle_factura/ -> actualizar cantidad, peso y tarifa de un detalle
    final public function put($endpoint){
        if($this->method == 'put' && $endpoint == $this->route){
            if (empty($this->data['detalle_fac_id']) || empty($this->data['cantidad']) || empty($this->data['peso_kg']) || empty($this->data['tarifa_aplicada'])) {
                echo json_encode(responseHTTP::status400('Los campos detalle_fac_id, cantidad, peso_kg y tarifa_aplicada son requeridos.'));
            } else if (!preg_match(self::$validar_numero, $this->data['detalle_fac_id'])) {
                echo json_encode(responseHTTP::status400('El detalle_fac_id debe ser un numero.'));
            } else if ($error = $this->validarMontos()) {
                echo json_encode(responseHTTP::status400($error));
            } else {
                new detalleFacturaModel($this->data);
                echo json_encode(detalleFacturaModel::put());
            }
            exit;
        }
    }

    //DELETE detalle_factura/ -> eliminar un detalle
    final public function delete($endpoint){
        if($this->method == 'delete' && $endpoint == $this->route){
            if (empty($this->data['detalle_fac_id']) || !preg_match(self::$validar_numero, $this->data['detalle_fac_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un detalle_fac_id valido.'));
            } else {
                new detalleFacturaModel($this->data);
                echo json_encode(detalleFacturaModel::delete());
            }
            exit;
        }
    }
}
