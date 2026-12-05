<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\models\facturaModel;

class facturaController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    private static $validar_numero = '/^[1-9][0-9]*$/'; //numeros enteros mayores a 0
    private static $validar_anio = '/^20[0-9]{2}$/'; //anio de 4 digitos (2000 - 2099)
    private static $estados = ['Emitida', 'Pagada', 'Vencida']; //segun el diccionario de datos (Anulada solo con DELETE)

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //valida que una fecha venga con el formato AAAA-MM-DD y que exista
    private static function validarFecha($fecha){
        $f = \DateTime::createFromFormat('Y-m-d', $fecha);
        return $f && $f->format('Y-m-d') === $fecha;
    }

    //POST factura/ -> registrar la factura mensual de un cliente
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            if (empty($this->data['cliente_id']) || empty($this->data['contrato_id']) || empty($this->data['periodo_mes']) ||
                empty($this->data['periodo_anio']) || empty($this->data['fecha_emision'])) {
                echo json_encode(responseHTTP::status400('Los campos cliente_id, contrato_id, periodo_mes, periodo_anio y fecha_emision son requeridos.'));
            } else if (!preg_match(self::$validar_numero, $this->data['cliente_id']) || !preg_match(self::$validar_numero, $this->data['contrato_id'])) {
                echo json_encode(responseHTTP::status400('Los campos cliente_id y contrato_id deben ser numeros.'));
            } else if (!preg_match(self::$validar_numero, $this->data['periodo_mes']) || $this->data['periodo_mes'] > 12) {
                echo json_encode(responseHTTP::status400('El periodo_mes debe ser un numero del 1 al 12.'));
            } else if (!preg_match(self::$validar_anio, $this->data['periodo_anio'])) {
                echo json_encode(responseHTTP::status400('El periodo_anio debe tener 4 digitos, ej: 2026.'));
            } else if (!self::validarFecha($this->data['fecha_emision'])) {
                echo json_encode(responseHTTP::status400('La fecha_emision debe tener el formato AAAA-MM-DD.'));
            } else {
                new facturaModel($this->data);
                echo json_encode(facturaModel::post());
            }
            exit;
        }
    }

    //GET factura/ -> listar todas las facturas
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            echo json_encode(facturaModel::getAll());
            exit;
        }
    }

    //GET factura/{id} -> consultar una factura por su id
    final public function getById($endpoint){
        if($this->method == 'get' && $endpoint == $this->params[0].'/' && !empty($this->params[1])){
            if (!preg_match(self::$validar_numero, $this->params[1])) {
                echo json_encode(responseHTTP::status400('El id de la factura debe ser un numero.'));
            } else {
                echo json_encode(facturaModel::getById($this->params[1]));
            }
            exit;
        }
    }

    //PUT factura/ -> actualizar fecha de emision y estado de una factura
    final public function put($endpoint){
        if($this->method == 'put' && $endpoint == $this->route){
            if (empty($this->data['factura_id']) || empty($this->data['fecha_emision']) || empty($this->data['estado'])) {
                echo json_encode(responseHTTP::status400('Los campos factura_id, fecha_emision y estado son requeridos.'));
            } else if (!preg_match(self::$validar_numero, $this->data['factura_id'])) {
                echo json_encode(responseHTTP::status400('El factura_id debe ser un numero.'));
            } else if (!self::validarFecha($this->data['fecha_emision'])) {
                echo json_encode(responseHTTP::status400('La fecha_emision debe tener el formato AAAA-MM-DD.'));
            } else if (!in_array($this->data['estado'], self::$estados)) {
                echo json_encode(responseHTTP::status400('El estado debe ser: Emitida, Pagada o Vencida.'));
            } else {
                new facturaModel($this->data);
                echo json_encode(facturaModel::put());
            }
            exit;
        }
    }

    //DELETE factura/ -> anular una factura (queda en estado Anulada)
    final public function delete($endpoint){
        if($this->method == 'delete' && $endpoint == $this->route){
            if (empty($this->data['factura_id']) || !preg_match(self::$validar_numero, $this->data['factura_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un factura_id valido.'));
            } else {
                new facturaModel($this->data);
                echo json_encode(facturaModel::delete());
            }
            exit;
        }
    }
}
