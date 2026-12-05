<?php
//MODULO 5: portal del cliente (CU17)
//El cliente_id se toma del token, asi un cliente nunca puede ver facturas de otro
namespace App\controllers;

use App\config\responseHTTP;
use App\config\Security;
use App\config\accesoRol;
use App\models\portalModel;
use App\models\facturacionModel;

class portalController{
    private $method;
    private $route;
    private $params;
    private $headers;

    const CLIENTE = 6; //rol Cliente (tabla roles)
    private static $validar_numero = '/^[1-9][0-9]*$/'; //ids mayores a 0

    public function __construct($method,$route,$params,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->headers = $headers;
    }

    //valida el token y el rol, y devuelve el cliente_id que viene dentro del token
    private function clienteDelToken(){
        accesoRol::validar($this->headers, [self::CLIENTE]); //solo el rol Cliente
        $clienteId = Security::getDataJwt()['cliente_id'] ?? null;
        if(empty($clienteId)){
            die(json_encode(responseHTTP::status401('Su usuario no tiene un cliente asignado.')));
        }
        return (int)$clienteId;
    }

    //valida que una fecha venga con el formato AAAA-MM-DD y que exista
    private static function validarFecha($fecha){
        $f = \DateTime::createFromFormat('Y-m-d', (string)$fecha);
        return $f && $f->format('Y-m-d') === $fecha;
    }

    //GET portal/?fecha_inicio=2026-10-01&fecha_fin=2026-12-31 -> facturas del periodo
    final public function getFacturas($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            $clienteId = $this->clienteDelToken();
            $inicio = $_GET['fecha_inicio'] ?? '';
            $fin = $_GET['fecha_fin'] ?? '';
            if(empty($inicio) || empty($fin)){
                echo json_encode(responseHTTP::status400('Debe enviar fecha_inicio y fecha_fin (AAAA-MM-DD).'));
            }else if(!self::validarFecha($inicio) || !self::validarFecha($fin)){
                echo json_encode(responseHTTP::status400('Las fechas deben tener el formato AAAA-MM-DD.'));
            }else if($fin < $inicio){
                echo json_encode(responseHTTP::status400('La fecha_fin no puede ser menor que la fecha_inicio.'));
            }else{
                echo json_encode(portalModel::getFacturas($clienteId, $inicio, $fin));
            }
            exit;
        }
    }

    //GET portal/{factura_id}/ -> encabezado, detalle de servicios y reclamos descontados
    final public function getFactura($endpoint){
        if($this->method == 'get' && $endpoint == $this->route && !empty($this->params[1])){
            $clienteId = $this->clienteDelToken();
            if(!preg_match(self::$validar_numero, $this->params[1])){
                echo json_encode(responseHTTP::status400('El id de la factura debe ser un numero.'));
            }else{
                echo json_encode(portalModel::getFactura($clienteId, $this->params[1]));
            }
            exit;
        }
    }

    //GET portal/{id}/imprimir/ -> Formato de impresion 3, solo si la factura es del cliente del token
    final public function getImprimir(){
        if($this->method == 'get' && preg_match('#^portal/([0-9]+)/imprimir/$#', $this->route, $coincide)){
            $clienteId = $this->clienteDelToken();
            $datos = facturacionModel::impresion((int)$coincide[1]);
            if($datos === null || (int)$datos['factura']['cliente_id'] !== $clienteId){
                echo json_encode(responseHTTP::status404('La factura no existe o no es suya.'));
                exit;
            }
            facturacionModel::mostrarImpresion($datos);
        }
    }
}
