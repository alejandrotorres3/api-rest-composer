<?php
//MODULO 5: facturacion mensual automatica (CU16, pantalla P11)
namespace App\controllers;

use App\config\responseHTTP;
use App\config\accesoRol;
use App\models\facturacionModel;

class facturacionController{
    private $method;
    private $route;
    private $data;
    private $headers;

    const FACTURACION = 5; //rol Personal de facturacion (tabla roles)
    private static $validar_numero = '/^[1-9][0-9]*$/'; //ids mayores a 0
    private static $validar_anio = '/^20[0-9]{2}$/'; //anio de 4 digitos (2000 - 2099)

    public function __construct($method,$route,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->data = $data ?? []; //si no viene body dejamos un array vacio
        $this->headers = $headers;
    }

    //valida cliente, mes y anio. Si algo falla responde y devuelve false
    private static function validarPeriodo($cliente, $mes, $anio){
        if(empty($cliente) || empty($mes) || empty($anio)){
            echo json_encode(responseHTTP::status400('Los campos cliente_id, mes y anio son requeridos.'));
        }else if(!preg_match(self::$validar_numero, (string)$cliente)){
            echo json_encode(responseHTTP::status400('El cliente_id debe ser un numero.'));
        }else if(!preg_match(self::$validar_numero, (string)$mes) || $mes > 12){
            echo json_encode(responseHTTP::status400('El mes debe ser un numero del 1 al 12.'));
        }else if(!preg_match(self::$validar_anio, (string)$anio)){
            echo json_encode(responseHTTP::status400('El anio debe tener 4 digitos (ej: 2026).'));
        }else{
            return true;
        }
        return false;
    }

    //GET facturacion/pendientes/?cliente_id=1&mes=11&anio=2026
    //dice cuantas entregas hay por facturar y avisa si hay entregas sin conciliar
    final public function getPendientes($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [self::FACTURACION, accesoRol::ADMINISTRADOR]);
            $cliente = $_GET['cliente_id'] ?? '';
            $mes = $_GET['mes'] ?? '';
            $anio = $_GET['anio'] ?? '';
            if(self::validarPeriodo($cliente, $mes, $anio)){
                echo json_encode(facturacionModel::getPendientes((int)$cliente, (int)$mes, (int)$anio));
            }
            exit;
        }
    }

    //POST facturacion/generar/ -> {"cliente_id":1, "mes":11, "anio":2026}
    final public function postGenerar($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [self::FACTURACION, accesoRol::ADMINISTRADOR]);
            $d = $this->data;
            if(self::validarPeriodo($d['cliente_id'] ?? '', $d['mes'] ?? '', $d['anio'] ?? '')){
                echo json_encode(facturacionModel::generar((int)$d['cliente_id'], (int)$d['mes'], (int)$d['anio']));
            }
            exit;
        }
    }

    //GET facturacion/{id}/imprimir/ -> Formato de impresion 3 en HTML (P11)
    final public function getImprimir(){
        if($this->method == 'get' && preg_match('#^facturacion/([0-9]+)/imprimir/$#', $this->route, $coincide)){
            accesoRol::validar($this->headers, [self::FACTURACION, accesoRol::ADMINISTRADOR]);
            $datos = facturacionModel::impresion((int)$coincide[1]);
            if($datos === null){
                echo json_encode(responseHTTP::status404('La factura no existe o esta anulada'));
                exit;
            }
            facturacionModel::mostrarImpresion($datos);
        }
    }
}
