<?php
//MODULO 3: Lotes de lavado y control de produccion (CU09, CU10, CU11)
//Controlador: valida el token, la ruta y los datos; luego llama al modelo
namespace App\controllers;

use App\config\responseHTTP;
use App\config\Security;
use App\models\loteModel;

class loteController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //expresiones regulares y valores permitidos
    private static $validar_numero = '/^[1-9][0-9]*$/'; //ids mayores a 0
    private static $validar_decimal = '/^[0-9]+(\.[0-9]{1,2})?$/'; //numeros con hasta 2 decimales
    private static $estados_etapa = ['pendiente', 'en_proceso', 'completada', 'reproceso']; //estados que usaba el modulo

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data ?? []; //si no viene body dejamos un array vacio
        $this->headers = $headers;
    }

    //GET lote/ -> listar lotes
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            Security::validateTokenJwt(Security::secretKey(), $this->headers); //revisamos el token
            echo json_encode(loteModel::getAll());
            exit;
        }
    }

    //GET lote/{id}/ -> un lote con sus ordenes y etapas
    final public function getById(){
        $id = $this->params[1] ?? '';
        if($this->method == 'get' && $this->route == 'lote/'.$id.'/' && $id !== ''){
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('El id del lote debe ser un numero.'));
            }else{
                echo json_encode(loteModel::getById($id));
            }
            exit;
        }
    }

    //CU09: POST lote/asignar-orden/ -> {"lote_id":1, "orden_id":3, "peso_kg":18.5}
    final public function postAsignarOrden($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $d = $this->data;
            if(empty($d['lote_id']) || empty($d['orden_id']) || !isset($d['peso_kg'])){
                echo json_encode(responseHTTP::status400('Los campos lote_id, orden_id y peso_kg son requeridos.'));
            }else if(!preg_match(self::$validar_numero, (string)$d['lote_id']) || !preg_match(self::$validar_numero, (string)$d['orden_id'])){
                echo json_encode(responseHTTP::status400('Debe enviar lote_id y orden_id validos.'));
            }else if(!preg_match(self::$validar_decimal, (string)$d['peso_kg']) || $d['peso_kg'] <= 0){
                echo json_encode(responseHTTP::status400('El peso_kg debe ser un numero mayor que 0.'));
            }else{
                new loteModel($d);
                echo json_encode(loteModel::asignarOrden());
            }
            exit;
        }
    }

    //CU10: POST lote/consumo-costo/ -> {"lote_id":1, "consumo_agua_litros":300, "consumo_energia_kwh":25, "costo_insumos":150}
    //tarifa_agua y tarifa_energia son opcionales (por defecto 0.05 y 0.25)
    final public function postConsumo($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $d = $this->data;
            $d['tarifa_agua'] = $d['tarifa_agua'] ?? 0.05;
            $d['tarifa_energia'] = $d['tarifa_energia'] ?? 0.25;
            if(empty($d['lote_id']) || !preg_match(self::$validar_numero, (string)$d['lote_id'])){
                echo json_encode(responseHTTP::status400('Debe enviar un lote_id valido.'));
            }else if(!isset($d['consumo_agua_litros'], $d['consumo_energia_kwh'], $d['costo_insumos'])){
                echo json_encode(responseHTTP::status400('Los campos consumo_agua_litros, consumo_energia_kwh y costo_insumos son requeridos.'));
            }else if(!preg_match(self::$validar_decimal, (string)$d['consumo_agua_litros']) || !preg_match(self::$validar_decimal, (string)$d['consumo_energia_kwh']) ||
                     !preg_match(self::$validar_decimal, (string)$d['costo_insumos'])){
                echo json_encode(responseHTTP::status400('Los consumos y costos deben ser numeros mayores o iguales a 0.'));
            }else if(!preg_match(self::$validar_decimal, (string)$d['tarifa_agua']) || !preg_match(self::$validar_decimal, (string)$d['tarifa_energia'])){
                echo json_encode(responseHTTP::status400('Las tarifas deben ser numeros mayores o iguales a 0.'));
            }else{
                new loteModel($d);
                echo json_encode(loteModel::registrarConsumo());
            }
            exit;
        }
    }

    //CU11: POST lote/etapa/ -> {"lote_id":1, "nombre_etapa":"Lavado", "estado":"en_proceso", "es_reproceso":0}
    final public function postEtapa($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $d = $this->data;
            $d['estado'] = trim($d['estado'] ?? 'en_proceso'); //si no mandan estado queda en proceso
            if(empty($d['lote_id']) || !preg_match(self::$validar_numero, (string)$d['lote_id'])){
                echo json_encode(responseHTTP::status400('Debe enviar un lote_id valido.'));
            }else if($this->validarEtapa($d)){
                new loteModel($d);
                echo json_encode(loteModel::registrarEtapa());
            }
            exit;
        }
    }

    //PUT lote/etapa/{id}/ -> editar nombre, estado y reproceso de la etapa
    final public function putEtapa(){
        $id = $this->idEtapa();
        if($this->method == 'put' && $id !== null){
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $d = $this->data;
            $d['estado'] = trim($d['estado'] ?? '');
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('Debe enviar un id de etapa valido, ej: lote/etapa/5/'));
            }else if($this->validarEtapa($d)){
                $d['etapa_id'] = $id;
                new loteModel($d);
                echo json_encode(loteModel::editarEtapa());
            }
            exit;
        }
    }

    //PATCH lote/etapa/{id}/ -> cambiar solo el estado {"estado":"completada"}
    final public function patchEtapa(){
        $id = $this->idEtapa();
        if($this->method == 'patch' && $id !== null){
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            $estado = trim($this->data['estado'] ?? '');
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('Debe enviar un id de etapa valido, ej: lote/etapa/5/'));
            }else if(!in_array($estado, self::$estados_etapa)){
                echo json_encode(responseHTTP::status400('El estado debe ser: '.implode(', ', self::$estados_etapa).'.'));
            }else if($estado == 'reproceso' && trim($this->data['motivo_reproceso'] ?? '') === ''){
                echo json_encode(responseHTTP::status400('Para pasar a reproceso debe indicar motivo_reproceso.'));
            }else{
                new loteModel(['etapa_id' => $id, 'estado' => $estado, 'motivo_reproceso' => $this->data['motivo_reproceso'] ?? null]);
                echo json_encode(loteModel::actualizarEstadoEtapa());
            }
            exit;
        }
    }

    //DELETE lote/etapa/{id}/ -> eliminar una etapa
    final public function deleteEtapa(){
        $id = $this->idEtapa();
        if($this->method == 'delete' && $id !== null){
            Security::validateTokenJwt(Security::secretKey(), $this->headers);
            if(!preg_match(self::$validar_numero, $id)){
                echo json_encode(responseHTTP::status400('Debe enviar un id de etapa valido, ej: lote/etapa/5/'));
            }else{
                new loteModel(['etapa_id' => $id]);
                echo json_encode(loteModel::eliminarEtapa());
            }
            exit;
        }
    }

    //devuelve el id si la ruta es lote/etapa/{id}/ (o null si no es esa ruta)
    private function idEtapa(){
        $id = $this->params[2] ?? '';
        if(($this->params[1] ?? '') == 'etapa' && $id !== '' && $this->route == 'lote/etapa/'.$id.'/'){
            return $id;
        }
        return null;
    }

    //validaciones comunes de una etapa (nombre, estado y reproceso). Si algo falla responde y devuelve false
    private function validarEtapa(array $d){
        $nombre = trim($d['nombre_etapa'] ?? '');
        $reproceso = (string)($d['es_reproceso'] ?? '0');
        if($nombre === '' || mb_strlen($nombre) > 60){
            echo json_encode(responseHTTP::status400('El campo nombre_etapa es obligatorio (maximo 60 caracteres).'));
        }else if(!in_array($d['estado'], self::$estados_etapa)){
            echo json_encode(responseHTTP::status400('El estado debe ser: '.implode(', ', self::$estados_etapa).'.'));
        }else if($reproceso !== '0' && $reproceso !== '1'){
            echo json_encode(responseHTTP::status400('El campo es_reproceso debe ser 0 o 1.'));
        }else if($reproceso === '1' && trim($d['motivo_reproceso'] ?? '') === ''){
            echo json_encode(responseHTTP::status400('Si es_reproceso es 1, debe indicar motivo_reproceso.'));
        }else if(mb_strlen($d['motivo_reproceso'] ?? '') > 255){
            echo json_encode(responseHTTP::status400('El motivo_reproceso no puede pasar de 255 caracteres.'));
        }else{
            return true;
        }
        return false;
    }
}
