<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\config\accesoRol;
use App\models\paradaModel;
use App\models\conductorModel;

//MODULO 4 - CU13: recurso parada/ (consultar parada y Marcar como no entregada)
class paradaController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //motivos permitidos (P09 campo 9). La clave va en minusculas y sin tilde para comparar facil.
    private static $motivos = [
        'cliente ausente'    => 'Cliente ausente',
        'local cerrado'      => 'Local cerrado',
        'rechazo la entrega' => 'Rechazó la entrega',
        'otro'               => 'Otro'
    ];

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //quita tildes y pasa a minusculas: "Rechazó la Entrega" -> "rechazo la entrega"
    private static function simplificar($texto){
        $texto = mb_strtolower(trim((string)$texto), 'UTF-8');
        return strtr($texto, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u']);
    }

    //devuelve el conductor_id del usuario si es conductor; null si es supervisor.
    //Si es conductor pero no esta en la tabla conductores, responde 400 y termina.
    private static function conductorDelToken(array $usuario){
        if($usuario['rol'] != accesoRol::CONDUCTOR){
            return null;
        }
        $conductor_id = conductorModel::idPorUsuario($usuario['usuario_id']);
        if($conductor_id === null){
            echo json_encode(responseHTTP::status400('Su usuario no esta registrado como conductor.'));
            exit;
        }
        return $conductor_id;
    }

    //GET parada/{id}/ -> conductor (solo sus paradas) y supervisor
    final public function getParada(){
        if($this->method == 'get' && preg_match('#^parada/([0-9]+)/$#', $this->route, $coincide)){
            $usuario = accesoRol::validar($this->headers, [accesoRol::CONDUCTOR, accesoRol::SUPERVISOR]);
            $conductor_id = self::conductorDelToken($usuario);
            echo json_encode(paradaModel::getParada($coincide[1], $conductor_id));
            exit;
        }
    }

    //PATCH parada/{id}/ -> Marcar como no entregada. Solo el conductor (CU13 actor).
    //Body: {"motivo_no_entrega": "Cliente ausente", "observacion": "texto opcional"}
    final public function patch(){
        if($this->method == 'patch' && preg_match('#^parada/([0-9]+)/$#', $this->route, $coincide)){
            $usuario = accesoRol::validar($this->headers, [accesoRol::CONDUCTOR]);
            $conductor_id = self::conductorDelToken($usuario);

            $motivo = self::$motivos[self::simplificar($this->data['motivo_no_entrega'] ?? '')] ?? null;
            $observacion = trim((string)($this->data['observacion'] ?? ''));

            if($motivo === null){
                //P09 validacion 4: el motivo es obligatorio
                echo json_encode(responseHTTP::status400('El motivo es obligatorio: Cliente ausente, Local cerrado, Rechazó la entrega u Otro.'));
            }else if(mb_strlen($observacion, 'UTF-8') > 255){
                echo json_encode(responseHTTP::status400('La observacion no puede pasar de 255 caracteres.'));
            }else{
                echo json_encode(paradaModel::noEntregada($coincide[1], $conductor_id, $motivo,
                    $observacion === '' ? null : $observacion)); //observacion opcional
            }
            exit;
        }
    }
}
