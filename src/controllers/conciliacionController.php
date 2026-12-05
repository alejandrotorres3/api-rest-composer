<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\config\accesoRol;
use App\models\conciliacionModel;

//MODULO 4 - CU14 Conciliar piezas recibidas vs entregadas: recurso conciliacion/
//Actor: Supervisor de la lavanderia (rol 4)
class conciliacionController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    private static $validar_numero = '/^[0-9]+$/';
    private static $validar_fecha = '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/';

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    private static function fechaValida($fecha){
        if(!preg_match(self::$validar_fecha, (string)$fecha)) return false;
        list($a, $m, $d) = explode('-', $fecha);
        return checkdate((int)$m, (int)$d, (int)$a);
    }

    //valida cliente y periodo; devuelve un mensaje de error o null si todo esta bien
    private static function validarFiltros($cliente_id, $fecha_inicio, $fecha_fin){
        if(empty($cliente_id) || !preg_match(self::$validar_numero, (string)$cliente_id)){
            return 'Seleccione el cliente (cliente_id numerico).';
        }
        if(!self::fechaValida($fecha_inicio) || !self::fechaValida($fecha_fin)){
            return 'Seleccione el periodo: fecha_inicio y fecha_fin con formato AAAA-MM-DD.';
        }
        if($fecha_fin < $fecha_inicio){ //las fechas AAAA-MM-DD se pueden comparar como texto
            return 'La fecha final no puede ser menor que la inicial.';
        }
        return null;
    }

    //POST conciliacion/ -> boton "Conciliar"
    //Body: {"cliente_id":1, "fecha_inicio":"2026-12-01", "fecha_fin":"2026-12-31"}
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR]);
            $cliente_id = $this->data['cliente_id'] ?? '';
            $fecha_inicio = $this->data['fecha_inicio'] ?? '';
            $fecha_fin = $this->data['fecha_fin'] ?? '';

            $error = self::validarFiltros($cliente_id, $fecha_inicio, $fecha_fin);
            if($error !== null){
                echo json_encode(responseHTTP::status400($error));
            }else{
                echo json_encode(conciliacionModel::post((int)$cliente_id, $fecha_inicio, $fecha_fin));
            }
            exit;
        }
    }

    //GET conciliacion/?cliente_id=1&fecha_inicio=2026-12-01&fecha_fin=2026-12-31&solo_diferencias=1
    //-> boton "Reporte de diferencias" (solo_diferencias=1) o reporte completo (solo_diferencias=0)
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR]);
            $cliente_id = $_GET['cliente_id'] ?? '';
            $fecha_inicio = $_GET['fecha_inicio'] ?? '';
            $fecha_fin = $_GET['fecha_fin'] ?? '';
            $solo = (($_GET['solo_diferencias'] ?? '1') == '0') ? 0 : 1; //por defecto, solo diferencias

            $error = self::validarFiltros($cliente_id, $fecha_inicio, $fecha_fin);
            if($error !== null){
                echo json_encode(responseHTTP::status400($error));
            }else{
                echo json_encode(conciliacionModel::getAll((int)$cliente_id, $fecha_inicio, $fecha_fin, $solo));
            }
            exit;
        }
    }
}
