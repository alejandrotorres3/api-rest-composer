<?php
//MODULO 5: mantenimientos de las maquinas (regla 4)
namespace App\controllers;

use App\config\responseHTTP;
use App\config\accesoRol;
use App\models\mantenimientoModel;

class mantenimientoController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    const PLANTA = 3; //rol Personal de planta (tabla roles)
    private static $validar_numero = '/^[1-9][0-9]*$/'; //ids mayores a 0
    private static $tipos = ['Preventivo', 'Correctivo'];
    private static $estados_put = ['Programado', 'Realizado']; //Cancelado solo con DELETE

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data ?? []; //si no viene body dejamos un array vacio
        $this->headers = $headers;
    }

    //solo admin, supervisor y planta
    private function validarRol(){
        accesoRol::validar($this->headers, [accesoRol::ADMINISTRADOR, accesoRol::SUPERVISOR, self::PLANTA]);
    }

    //valida que una fecha venga con el formato AAAA-MM-DD y que exista
    private static function validarFecha($fecha){
        $f = \DateTime::createFromFormat('Y-m-d', (string)$fecha);
        return $f && $f->format('Y-m-d') === $fecha;
    }

    //validaciones comunes de POST y PUT. Si algo falla responde y devuelve false
    private function validarDatos(){
        $d = $this->data;
        if(empty($d['tipo']) || empty($d['fecha_programada']) || empty($d['descripcion'])){
            echo json_encode(responseHTTP::status400('Los campos tipo, fecha_programada y descripcion son requeridos.'));
        }else if(!in_array($d['tipo'], self::$tipos)){
            echo json_encode(responseHTTP::status400('El tipo debe ser Preventivo o Correctivo.'));
        }else if(!self::validarFecha($d['fecha_programada'])){
            echo json_encode(responseHTTP::status400('La fecha_programada debe tener el formato AAAA-MM-DD.'));
        }else if(mb_strlen($d['descripcion']) > 255){
            echo json_encode(responseHTTP::status400('La descripcion no puede pasar de 255 caracteres.'));
        }else if(mb_strlen($d['responsable'] ?? '') > 100){
            echo json_encode(responseHTTP::status400('El responsable no puede pasar de 100 caracteres.'));
        }else{
            return true;
        }
        return false;
    }

    //POST mantenimiento/ -> {"maquina_id":2, "tipo":"Correctivo", "fecha_programada":"2026-12-10", "descripcion":"...", "responsable":"..."}
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            $this->validarRol();
            if(empty($this->data['maquina_id']) || !preg_match(self::$validar_numero, (string)$this->data['maquina_id'])){
                echo json_encode(responseHTTP::status400('Debe enviar un maquina_id valido.'));
            }else if($this->validarDatos()){
                new mantenimientoModel($this->data);
                echo json_encode(mantenimientoModel::post());
            }
            exit;
        }
    }

    //GET mantenimiento/ -> todos los mantenimientos
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            $this->validarRol();
            echo json_encode(mantenimientoModel::getAll());
            exit;
        }
    }

    //GET mantenimiento/{id}/ -> un mantenimiento
    final public function getById($endpoint){
        if($this->method == 'get' && $endpoint == $this->params[0].'/' && !empty($this->params[1])){
            $this->validarRol();
            if(!preg_match(self::$validar_numero, $this->params[1])){
                echo json_encode(responseHTTP::status400('El id del mantenimiento debe ser un numero.'));
            }else{
                echo json_encode(mantenimientoModel::getById($this->params[1]));
            }
            exit;
        }
    }

    //PUT mantenimiento/ -> actualizar o marcar como Realizado (body con mantenimiento_id y estado)
    final public function put($endpoint){
        if($this->method == 'put' && $endpoint == $this->route){
            $this->validarRol();
            if(empty($this->data['mantenimiento_id']) || !preg_match(self::$validar_numero, (string)$this->data['mantenimiento_id'])){
                echo json_encode(responseHTTP::status400('Debe enviar un mantenimiento_id valido.'));
            }else if(empty($this->data['estado']) || !in_array($this->data['estado'], self::$estados_put)){
                echo json_encode(responseHTTP::status400('El estado debe ser Programado o Realizado (para cancelar use DELETE).'));
            }else if($this->validarDatos()){
                new mantenimientoModel($this->data);
                echo json_encode(mantenimientoModel::put());
            }
            exit;
        }
    }

    //DELETE mantenimiento/ -> {"mantenimiento_id":2} pasa a Cancelado
    final public function delete($endpoint){
        if($this->method == 'delete' && $endpoint == $this->route){
            $this->validarRol();
            if(empty($this->data['mantenimiento_id']) || !preg_match(self::$validar_numero, (string)$this->data['mantenimiento_id'])){
                echo json_encode(responseHTTP::status400('Debe enviar un mantenimiento_id valido.'));
            }else{
                new mantenimientoModel($this->data);
                echo json_encode(mantenimientoModel::delete());
            }
            exit;
        }
    }
}
