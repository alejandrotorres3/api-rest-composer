<?php
//MODULO 5: dashboard de KPIs (CU18)
namespace App\controllers;

use App\config\responseHTTP;
use App\config\accesoRol;
use App\models\indicadorModel;

class indicadorController{
    private $method;
    private $route;
    private $headers;

    private static $validar_numero = '/^[1-9][0-9]*$/'; //ids mayores a 0
    //roles internos que ven los indicadores del menu (el cliente no tiene menu)
    const PLANTA = 3;
    const FACTURACION = 5;

    public function __construct($method,$route,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->headers = $headers;
    }

    //valida que una fecha venga con el formato AAAA-MM-DD y que exista
    private static function validarFecha($fecha){
        $f = \DateTime::createFromFormat('Y-m-d', (string)$fecha);
        return $f && $f->format('Y-m-d') === $fecha;
    }

    //GET indicadores/menu/ -> recolecciones de hoy, lotes en proceso, entregas pendientes y reclamos abiertos
    final public function getMenu($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [accesoRol::ADMINISTRADOR, accesoRol::CONDUCTOR, self::PLANTA,
                                                accesoRol::SUPERVISOR, self::FACTURACION]);
            echo json_encode(indicadorModel::getMenu());
            exit;
        }
    }

    //GET indicadores/?cliente_id=1&fecha_inicio=2026-10-01&fecha_fin=2026-10-31
    //cliente_id es opcional (vacio = todos los clientes)
    final public function getIndicadores($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            //solo supervisor y administrador
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR, accesoRol::ADMINISTRADOR]);
            $cliente = $_GET['cliente_id'] ?? '';
            $inicio = $_GET['fecha_inicio'] ?? '';
            $fin = $_GET['fecha_fin'] ?? '';
            if(empty($inicio) || empty($fin)){
                echo json_encode(responseHTTP::status400('Debe enviar fecha_inicio y fecha_fin (AAAA-MM-DD).'));
            }else if(!self::validarFecha($inicio) || !self::validarFecha($fin)){
                echo json_encode(responseHTTP::status400('Las fechas deben tener el formato AAAA-MM-DD.'));
            }else if($fin < $inicio){
                echo json_encode(responseHTTP::status400('La fecha_fin no puede ser menor que la fecha_inicio.'));
            }else if($cliente !== '' && !preg_match(self::$validar_numero, $cliente)){
                echo json_encode(responseHTTP::status400('El cliente_id debe ser un numero.'));
            }else{
                echo json_encode(indicadorModel::getIndicadores($cliente === '' ? null : (int)$cliente, $inicio, $fin));
            }
            exit;
        }
    }
}
