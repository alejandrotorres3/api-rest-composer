<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\models\reclamoModel;

class reclamoController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //expresiones regulares y valores permitidos para validar los datos
    private static $validar_numero = '/^[1-9][0-9]*$/'; //numeros enteros mayores a 0 (ids y cantidad)
    private static $validar_decimal = '/^[0-9]+(\.[0-9]{1,2})?$/'; //montos con hasta 2 decimales
    private static $tipos_reclamo = ['Dañada', 'Manchada', 'Perdida']; //segun el diccionario de datos
    private static $estados = ['Abierto', 'En revisión', 'Cerrado']; //Anulado solo con DELETE

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //POST reclamo/ -> registrar un reclamo
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            //validamos que los campos obligatorios no vengan vacios
            if (empty($this->data['cliente_id']) || empty($this->data['orden_id']) || empty($this->data['tipo_prenda_id']) ||
                empty($this->data['tipo_reclamo']) || empty($this->data['cantidad']) || empty($this->data['descripcion'])) {
                echo json_encode(responseHTTP::status400('Los campos cliente_id, orden_id, tipo_prenda_id, tipo_reclamo, cantidad y descripcion son requeridos.'));
                //validamos que los ids sean numeros
            } else if (!preg_match(self::$validar_numero, $this->data['cliente_id']) || !preg_match(self::$validar_numero, $this->data['orden_id']) ||
                       !preg_match(self::$validar_numero, $this->data['tipo_prenda_id'])) {
                echo json_encode(responseHTTP::status400('Los campos cliente_id, orden_id y tipo_prenda_id deben ser numeros.'));
                //la boleta de entrega es opcional, pero si viene debe ser numero
            } else if (!empty($this->data['boleta_ent_id']) && !preg_match(self::$validar_numero, $this->data['boleta_ent_id'])) {
                echo json_encode(responseHTTP::status400('El campo boleta_ent_id debe ser un numero.'));
            } else if (!in_array($this->data['tipo_reclamo'], self::$tipos_reclamo)) {
                echo json_encode(responseHTTP::status400('El tipo_reclamo debe ser: Dañada, Manchada o Perdida.'));
            } else if (!preg_match(self::$validar_numero, $this->data['cantidad'])) {
                echo json_encode(responseHTTP::status400('La cantidad debe ser un numero mayor a 0.'));
            } else if (strlen($this->data['descripcion']) > 255 || strlen($this->data['evidencia'] ?? '') > 255) {
                echo json_encode(responseHTTP::status400('La descripcion y la evidencia no pueden pasar de 255 caracteres.'));
            } else {
                new reclamoModel($this->data); //instanciamos el modelo con la data recibida
                echo json_encode(reclamoModel::post());
            }
            exit;
        }
    }

    //GET reclamo/ -> listar todos los reclamos
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            echo json_encode(reclamoModel::getAll());
            exit;
        }
    }

    //GET reclamo/{id} -> consultar un reclamo por su id
    final public function getById($endpoint){
        if($this->method == 'get' && $endpoint == $this->params[0].'/' && !empty($this->params[1])){
            if (!preg_match(self::$validar_numero, $this->params[1])) {
                echo json_encode(responseHTTP::status400('El id del reclamo debe ser un numero.'));
            } else {
                echo json_encode(reclamoModel::getById($this->params[1]));
            }
            exit;
        }
    }

    //PUT reclamo/ -> actualizar un reclamo (seguimiento y resolucion)
    final public function put($endpoint){
        if($this->method == 'put' && $endpoint == $this->route){
            if (empty($this->data['reclamo_id']) || empty($this->data['tipo_reclamo']) || empty($this->data['cantidad']) ||
                empty($this->data['descripcion']) || empty($this->data['estado'])) {
                echo json_encode(responseHTTP::status400('Los campos reclamo_id, tipo_reclamo, cantidad, descripcion y estado son requeridos.'));
            } else if (!preg_match(self::$validar_numero, $this->data['reclamo_id'])) {
                echo json_encode(responseHTTP::status400('El reclamo_id debe ser un numero.'));
            } else if (!in_array($this->data['tipo_reclamo'], self::$tipos_reclamo)) {
                echo json_encode(responseHTTP::status400('El tipo_reclamo debe ser: Dañada, Manchada o Perdida.'));
            } else if (!preg_match(self::$validar_numero, $this->data['cantidad'])) {
                echo json_encode(responseHTTP::status400('La cantidad debe ser un numero mayor a 0.'));
            } else if (!in_array($this->data['estado'], self::$estados)) {
                echo json_encode(responseHTTP::status400('El estado debe ser: Abierto, En revisión o Cerrado.'));
                //para cerrar un reclamo hay que indicar como se resolvio
            } else if ($this->data['estado'] == 'Cerrado' && empty($this->data['resolucion'])) {
                echo json_encode(responseHTTP::status400('Para cerrar el reclamo debe ingresar la resolucion.'));
            } else if (isset($this->data['monto_compensacion']) && $this->data['monto_compensacion'] !== '' &&
                       !preg_match(self::$validar_decimal, $this->data['monto_compensacion'])) {
                echo json_encode(responseHTTP::status400('El monto_compensacion debe ser un numero con maximo 2 decimales.'));
            } else if (!empty($this->data['factura_id']) && !preg_match(self::$validar_numero, $this->data['factura_id'])) {
                echo json_encode(responseHTTP::status400('El campo factura_id debe ser un numero.'));
            } else {
                new reclamoModel($this->data);
                echo json_encode(reclamoModel::put());
            }
            exit;
        }
    }

    //DELETE reclamo/ -> anular un reclamo (queda en estado Anulado)
    final public function delete($endpoint){
        if($this->method == 'delete' && $endpoint == $this->route){
            if (empty($this->data['reclamo_id']) || !preg_match(self::$validar_numero, $this->data['reclamo_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un reclamo_id valido.'));
            } else {
                new reclamoModel($this->data);
                echo json_encode(reclamoModel::delete());
            }
            exit;
        }
    }
}
