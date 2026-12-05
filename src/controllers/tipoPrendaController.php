<?php
//MODULO 1: catalogo de prendas (CU04)
namespace App\controllers;

use App\config\responseHTTP;
use App\models\tipoPrendaModel;

class tipoPrendaController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //expresiones regulares para validar los datos
    private static $validar_numero = '/^[1-9][0-9]*$/'; //ids mayores a 0
    private static $validar_texto = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ ]+$/u'; //nombre de la prenda (letras y espacios)
    private static $validar_peso = '/^[0-9]+(\.[0-9]{1,3})?$/'; //peso con hasta 3 decimales
    private static $validar_decimal = '/^[0-9]+(\.[0-9]{1,2})?$/'; //tarifa con hasta 2 decimales

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data ?? []; //si no viene body dejamos un array vacio
        $this->headers = $headers;
    }

    //validaciones que comparten el POST y el PUT. Si algo falla responde y devuelve false
    private function validarDatos(){
        $d = $this->data;
        if (empty($d['nombre']) || empty($d['peso_promedio_kg'])) {
            echo json_encode(responseHTTP::status400('Los campos nombre y peso_promedio_kg son requeridos.'));
        } else if (!preg_match(self::$validar_texto, $d['nombre']) || mb_strlen($d['nombre']) > 50) {
            echo json_encode(responseHTTP::status400('El nombre solo admite letras y espacios (maximo 50).'));
        } else if (!preg_match(self::$validar_peso, (string)$d['peso_promedio_kg']) || $d['peso_promedio_kg'] <= 0) {
            echo json_encode(responseHTTP::status400('El peso_promedio_kg debe ser un numero mayor a 0 (maximo 3 decimales).'));
        } else if (mb_strlen($d['tratamiento'] ?? '') > 100) {
            echo json_encode(responseHTTP::status400('El tratamiento no puede pasar de 100 caracteres.'));
            //la tarifa especial por pieza es opcional, pero si viene debe ser mayor a 0
        } else if (isset($d['tarifa_especial']) && $d['tarifa_especial'] !== '' && $d['tarifa_especial'] !== null &&
                   (!preg_match(self::$validar_decimal, (string)$d['tarifa_especial']) || $d['tarifa_especial'] <= 0)) {
            echo json_encode(responseHTTP::status400('La tarifa_especial debe ser un numero mayor a 0 (maximo 2 decimales) o ir vacia.'));
        } else {
            return true;
        }
        return false;
    }

    //POST tipo_prenda/ -> registrar un tipo de prenda
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            if($this->validarDatos()){
                new tipoPrendaModel($this->data);
                echo json_encode(tipoPrendaModel::post());
            }
            exit;
        }
    }

    //GET tipo_prenda/ -> listar los tipos de prenda activos
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            echo json_encode(tipoPrendaModel::getAll());
            exit;
        }
    }

    //GET tipo_prenda/{id} -> consultar un tipo de prenda
    final public function getById($endpoint){
        if($this->method == 'get' && $endpoint == $this->params[0].'/' && !empty($this->params[1])){
            if (!preg_match(self::$validar_numero, $this->params[1])) {
                echo json_encode(responseHTTP::status400('El id del tipo de prenda debe ser un numero.'));
            } else {
                echo json_encode(tipoPrendaModel::getById($this->params[1]));
            }
            exit;
        }
    }

    //PUT tipo_prenda/ -> actualizar (body con tipo_prenda_id)
    final public function put($endpoint){
        if($this->method == 'put' && $endpoint == $this->route){
            if (empty($this->data['tipo_prenda_id']) || !preg_match(self::$validar_numero, (string)$this->data['tipo_prenda_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un tipo_prenda_id valido.'));
            } else if($this->validarDatos()){
                new tipoPrendaModel($this->data);
                echo json_encode(tipoPrendaModel::put());
            }
            exit;
        }
    }

    //DELETE tipo_prenda/ -> eliminar (borrado logico, body con tipo_prenda_id)
    final public function delete($endpoint){
        if($this->method == 'delete' && $endpoint == $this->route){
            if (empty($this->data['tipo_prenda_id']) || !preg_match(self::$validar_numero, (string)$this->data['tipo_prenda_id'])) {
                echo json_encode(responseHTTP::status400('Debe enviar un tipo_prenda_id valido.'));
            } else {
                new tipoPrendaModel($this->data);
                echo json_encode(tipoPrendaModel::delete());
            }
            exit;
        }
    }
}
