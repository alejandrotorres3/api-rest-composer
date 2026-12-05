<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\config\accesoRol;
use App\models\entregaModel;
use App\models\conductorModel;

//MODULO 4 - CU13 Registrar entrega: recurso entrega/
class entregaController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    private static $validar_numero = '/^[0-9]+$/';
    private static $max_firma = 60000; //bytes: la columna BLOB admite hasta 65535

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //igual que en paradaController: conductor_id del token, o null si es supervisor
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

    //Convierte la firma del canvas ("data:image/png;base64,....") en bytes PNG.
    //Devuelve los bytes, o null si no es una imagen PNG valida.
    private static function firmaABinario($firma){
        $firma = (string)$firma;
        if(strpos($firma, 'data:image/png;base64,') === 0){
            $firma = substr($firma, strlen('data:image/png;base64,')); //quitamos el encabezado
        }
        $binario = base64_decode($firma, true); //true = estricto, rechaza texto que no sea base64
        if($binario === false || substr($binario, 0, 8) !== "\x89PNG\r\n\x1a\n"){ //firma de un archivo PNG
            return null;
        }
        return $binario;
    }

    //POST entrega/ -> boton "Registrar entrega". Solo el conductor (CU13 actor).
    //Body: {"parada_id":7, "detalle":[{"tipo_prenda_id":1,"cantidad":150}], "firma":"data:image/png;base64,...", "observacion":"opcional"}
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            $usuario = accesoRol::validar($this->headers, [accesoRol::CONDUCTOR]);
            $conductor_id = self::conductorDelToken($usuario);
            $d = $this->data;
            $observacion = trim((string)($d['observacion'] ?? ''));

            if(empty($d['parada_id']) || !preg_match(self::$validar_numero, (string)$d['parada_id'])){
                echo json_encode(responseHTTP::status400('parada_id es requerido y debe ser numerico.'));
                exit;
            }
            if(empty($d['detalle']) || !is_array($d['detalle'])){
                echo json_encode(responseHTTP::status400('Debe digitar la cantidad entregada de cada tipo de prenda (detalle).'));
                exit;
            }
            //P09 val. 3: sin firma no se puede marcar Entregada
            if(empty($d['firma'])){
                echo json_encode(responseHTTP::status400('Sin la firma del cliente no se puede marcar la parada como Entregada. Si el cliente no firma, use Marcar como no entregada y escriba la observacion.'));
                exit;
            }
            $firma = self::firmaABinario($d['firma']);
            if($firma === null){
                echo json_encode(responseHTTP::status400('La firma debe ser una imagen PNG en base64 (la genera el recuadro de firma).'));
                exit;
            }
            if(strlen($firma) > self::$max_firma){
                echo json_encode(responseHTTP::status400('La imagen de la firma es demasiado grande (maximo 60 KB).'));
                exit;
            }
            if(mb_strlen($observacion, 'UTF-8') > 255){
                echo json_encode(responseHTTP::status400('La observacion no puede pasar de 255 caracteres.'));
                exit;
            }

            //validamos cada renglon del detalle
            $detalle = [];
            $tipos = [];
            foreach($d['detalle'] as $i => $fila){
                $n = $i + 1;
                $tipo = $fila['tipo_prenda_id'] ?? '';
                $cantidad = $fila['cantidad'] ?? '';
                if(!preg_match(self::$validar_numero, (string)$tipo)){
                    echo json_encode(responseHTTP::status400("Renglon $n: tipo_prenda_id debe ser numerico."));
                    exit;
                }
                if(!preg_match(self::$validar_numero, (string)$cantidad)){
                    echo json_encode(responseHTTP::status400("Renglon $n: la cantidad debe ser un numero entero igual o mayor que cero."));
                    exit;
                }
                if(in_array((int)$tipo, $tipos, true)){
                    echo json_encode(responseHTTP::status400("Renglon $n: ese tipo de prenda esta repetido."));
                    exit;
                }
                $tipos[] = (int)$tipo;
                $detalle[] = ['tipo_prenda_id' => (int)$tipo, 'cantidad' => (int)$cantidad];
            }

            echo json_encode(entregaModel::post((int)$d['parada_id'], $conductor_id, $detalle, $firma,
                $observacion === '' ? null : $observacion));
            exit;
        }
    }

    //GET entrega/{id}/ -> ver la boleta de entrega (conductor: solo las suyas; supervisor y admin: todas)
    //(el admin se agrego para la pantalla P10 de reclamos)
    final public function getBoleta(){
        if($this->method == 'get' && preg_match('#^entrega/([0-9]+)/$#', $this->route, $coincide)){
            $usuario = accesoRol::validar($this->headers, [accesoRol::CONDUCTOR, accesoRol::SUPERVISOR, accesoRol::ADMINISTRADOR]);
            $conductor_id = self::conductorDelToken($usuario);
            echo json_encode(entregaModel::getBoleta($coincide[1], $conductor_id));
            exit;
        }
    }

    //GET entrega/{id}/imprimir/ -> Formato de impresion 2 en HTML (igual que el Imprimir de P06)
    final public function getImprimir(){
        if($this->method == 'get' && preg_match('#^entrega/([0-9]+)/imprimir/$#', $this->route, $coincide)){
            $usuario = accesoRol::validar($this->headers, [accesoRol::CONDUCTOR, accesoRol::SUPERVISOR, accesoRol::ADMINISTRADOR]);
            $conductor_id = self::conductorDelToken($usuario);
            $res = entregaModel::getBoleta($coincide[1], $conductor_id); //mismas reglas que ver la boleta
            if($res['status'] !== 'OK'){
                echo json_encode($res);
                exit;
            }
            $filas = $res['data'];
            $boleta = $filas[0]; //datos del encabezado (se repiten en cada fila)
            $firma = entregaModel::firma((int)$coincide[1]);
            header('Content-Type: text/html; charset=utf-8');
            http_response_code(200);
            require dirname(__DIR__).'/views/boleta_entrega.php';
            exit;
        }
    }
}
