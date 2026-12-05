<?php
//MODULO 1: contratos de los clientes (CU02)
namespace App\controllers;

use App\config\responseHTTP;
use App\models\contratoModel;

class contratoController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //expresiones regulares y valores permitidos
    private static $validar_numero = '/^[1-9][0-9]*$/'; //ids mayores a 0
    private static $validar_dias = '/^[0-9]{1,3}$/'; //dias de credito (0 a 999)
    private static $validar_decimal = '/^[0-9]+(\.[0-9]{1,2})?$/'; //montos con hasta 2 decimales
    private static $tipos_tarifa = ['Por kilogramo', 'Por pieza'];
    private static $estados = ['Activo', 'Vencido', 'Cancelado'];

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data ?? []; //si no viene body dejamos un array vacio
        $this->headers = $headers;
    }

    //valida que una fecha venga con el formato AAAA-MM-DD y que exista
    private static function validarFecha($fecha){
        $f = \DateTime::createFromFormat('Y-m-d', (string)$fecha);
        return $f && $f->format('Y-m-d') === $fecha;
    }

    //validaciones que comparten el POST y el PUT. Si algo falla responde y devuelve false
    private function validarDatos(){
        $d = $this->data;
        if (empty($d['tipo_tarifa']) || empty($d['tarifa_base']) || !isset($d['dias_credito']) || empty($d['fecha_inicio'])) {
            echo json_encode(responseHTTP::status400('Los campos tipo_tarifa, tarifa_base, dias_credito y fecha_inicio son requeridos.'));
        } else if (!in_array($d['tipo_tarifa'], self::$tipos_tarifa)) {
            echo json_encode(responseHTTP::status400('El tipo_tarifa debe ser: Por kilogramo o Por pieza.'));
        } else if (!preg_match(self::$validar_decimal, (string)$d['tarifa_base']) || $d['tarifa_base'] <= 0) {
            echo json_encode(responseHTTP::status400('La tarifa_base debe ser un numero mayor a 0 (maximo 2 decimales).'));
        } else if (!preg_match(self::$validar_dias, (string)$d['dias_credito'])) {
            echo json_encode(responseHTTP::status400('Los dias_credito deben ser un numero entero de 0 a 999.'));
        } else if (!self::validarFecha($d['fecha_inicio'])) {
            echo json_encode(responseHTTP::status400('La fecha_inicio debe tener el formato AAAA-MM-DD.'));
        } else if (!empty($d['fecha_fin']) && !self::validarFecha($d['fecha_fin'])) {
            echo json_encode(responseHTTP::status400('La fecha_fin debe tener el formato AAAA-MM-DD.'));
        } else if (!empty($d['fecha_fin']) && $d['fecha_fin'] < $d['fecha_inicio']) {
            echo json_encode(responseHTTP::status400('La fecha_fin no puede ser menor que la fecha_inicio.'));
        } else if (mb_strlen($d['frecuencia_recoleccion'] ?? '') > 30 || mb_strlen($d['horario_recoleccion'] ?? '') > 30) {
            echo json_encode(responseHTTP::status400('La frecuencia y el horario de recoleccion no pueden pasar de 30 caracteres.'));
        } else {
            return true;
        }
        return false;
    }

    //POST contrato/ -> registrar un contrato
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            if (empty($this->data['cliente_id']) || !preg_match(self::$validar_numero, (string)$this->data['cliente_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un cliente_id valido.'));
            } else if($this->validarDatos()){
                new contratoModel($this->data);
                echo json_encode(contratoModel::post());
            }
            exit;
        }
    }

    //GET contrato/ -> listar los contratos activos
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            echo json_encode(contratoModel::getAll());
            exit;
        }
    }

    //GET contrato/{id} -> consultar un contrato
    final public function getById($endpoint){
        if($this->method == 'get' && $endpoint == $this->params[0].'/' && !empty($this->params[1])){
            if (!preg_match(self::$validar_numero, $this->params[1])) {
                echo json_encode(responseHTTP::status400('El id del contrato debe ser un numero.'));
            } else {
                echo json_encode(contratoModel::getById($this->params[1]));
            }
            exit;
        }
    }

    //PUT contrato/ -> actualizar (body con contrato_id y estado; el cliente no se cambia)
    final public function put($endpoint){
        if($this->method == 'put' && $endpoint == $this->route){
            if (empty($this->data['contrato_id']) || !preg_match(self::$validar_numero, (string)$this->data['contrato_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un contrato_id valido.'));
            } else if (empty($this->data['estado']) || !in_array($this->data['estado'], self::$estados)) {
                echo json_encode(responseHTTP::status400('El estado debe ser: Activo, Vencido o Cancelado.'));
            } else if($this->validarDatos()){
                new contratoModel($this->data);
                echo json_encode(contratoModel::put());
            }
            exit;
        }
    }

    //DELETE contrato/ -> eliminar (borrado logico, body con contrato_id)
    final public function delete($endpoint){
        if($this->method == 'delete' && $endpoint == $this->route){
            if (empty($this->data['contrato_id']) || !preg_match(self::$validar_numero, (string)$this->data['contrato_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un contrato_id valido.'));
            } else {
                new contratoModel($this->data);
                echo json_encode(contratoModel::delete());
            }
            exit;
        }
    }
}
