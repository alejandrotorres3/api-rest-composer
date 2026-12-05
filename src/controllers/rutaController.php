<?php

namespace App\controllers;

use App\config\responseHTTP;
use App\config\accesoRol;
use App\models\rutaModel;
use App\models\conductorModel;

//MODULO 4 - CU12 Planificar rutas de recoleccion y entrega (pantalla P09)
class rutaController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    //expresiones regulares para validar los datos
    private static $validar_numero = '/^[0-9]+$/';                                  //ids
    private static $validar_nombre_ruta = '/^[A-Za-z0-9-]{3,30}$/';                 //ej: RUTA-NORTE-02
    private static $validar_fecha = '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/';               //AAAA-MM-DD
    private static $validar_hora = '/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/'; //HH:MM o HH:MM:SS
    private static $validar_zona = '/^[a-zA-Z0-9áéíóúÁÉÍÓÚñÑ ]{1,50}$/u';           //ej: Centro

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //valida una fecha AAAA-MM-DD que ademas exista en el calendario
    private static function fechaValida($fecha){
        if(!preg_match(self::$validar_fecha, (string)$fecha)) return false;
        list($a, $m, $d) = explode('-', $fecha);
        return checkdate((int)$m, (int)$d, (int)$a);
    }

    //acepta "Recoleccion" sin tilde y devuelve el valor exacto que guarda la BD
    private static function normalizarTipo($tipo){
        $t = mb_strtolower(trim((string)$tipo), 'UTF-8');
        if($t == 'recolección' || $t == 'recoleccion') return 'Recolección';
        if($t == 'entrega') return 'Entrega';
        return null;
    }

    //GET ruta/zonas/ -> lista de zonas (P09 campo 2)
    final public function getZonas($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR]);
            echo json_encode(rutaModel::getZonas());
            exit;
        }
    }

    //GET ruta/clientes/?zona=Centro -> clientes de la zona (para agregar paradas, CU12)
    //GET ruta/clientes/              -> todos los clientes activos (lista "Cliente" de la conciliacion, CU14)
    final public function getClientes($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR]);
            $zona = trim($_GET['zona'] ?? '');
            if($zona !== '' && !preg_match(self::$validar_zona, $zona)){
                echo json_encode(responseHTTP::status400('La zona solo admite letras, numeros y espacios.'));
            }else{
                echo json_encode(rutaModel::getClientes($zona === '' ? null : $zona));
            }
            exit;
        }
    }

    //GET ruta/ordenes/{cliente_id}/ -> ordenes empacadas del cliente (paradas de entrega)
    final public function getOrdenes(){
        //la ruta debe tener la forma ruta/ordenes/NUMERO/
        if($this->method == 'get' && preg_match('#^ruta/ordenes/([0-9]+)/$#', $this->route, $coincide)){
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR]);
            echo json_encode(rutaModel::getOrdenes($coincide[1]));
            exit;
        }
    }

    //GET ruta/?fecha=AAAA-MM-DD -> rutas del dia (si no se envia fecha, hoy)
    //Supervisor: todas | Conductor: solo las suyas (CU12 postcondicion)
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            $usuario = accesoRol::validar($this->headers, [accesoRol::SUPERVISOR, accesoRol::CONDUCTOR]);
            $fecha = $_GET['fecha'] ?? date('Y-m-d');

            if(!self::fechaValida($fecha)){
                echo json_encode(responseHTTP::status400('La fecha debe tener el formato AAAA-MM-DD.'));
                exit;
            }

            $conductor_id = null; //null = todas las rutas
            if($usuario['rol'] == accesoRol::CONDUCTOR){
                $conductor_id = conductorModel::idPorUsuario($usuario['usuario_id']);
                if($conductor_id === null){
                    echo json_encode(responseHTTP::status400('Su usuario no esta registrado como conductor.'));
                    exit;
                }
            }
            echo json_encode(rutaModel::getAll($fecha, $conductor_id));
            exit;
        }
    }

    //GET ruta/{id}/ -> datos de la ruta + tabla de paradas de P09
    final public function getRuta(){
        if($this->method == 'get' && preg_match('#^ruta/([0-9]+)/$#', $this->route, $coincide)){
            $usuario = accesoRol::validar($this->headers, [accesoRol::SUPERVISOR, accesoRol::CONDUCTOR]);

            $conductor_id = null; //el supervisor puede ver cualquier ruta
            if($usuario['rol'] == accesoRol::CONDUCTOR){
                $conductor_id = conductorModel::idPorUsuario($usuario['usuario_id']);
                if($conductor_id === null){
                    echo json_encode(responseHTTP::status400('Su usuario no esta registrado como conductor.'));
                    exit;
                }
            }
            echo json_encode(rutaModel::getRuta($coincide[1], $conductor_id));
            exit;
        }
    }

    //POST ruta/ -> boton "Guardar ruta" (CU12). Solo el supervisor.
    final public function post($endpoint){
        if($this->method == 'post' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR]);
            $d = $this->data;

            if(empty($d['nombre_ruta']) || empty($d['fecha']) || empty($d['hora_inicio']) || empty($d['hora_fin']) ||
               empty($d['zona']) || empty($d['vehiculo_id']) || empty($d['conductor_id'])){
                echo json_encode(responseHTTP::status400('Todos los campos son requeridos: nombre_ruta, fecha, hora_inicio, hora_fin, zona, vehiculo_id, conductor_id.'));
            }else if(!preg_match(self::$validar_nombre_ruta, $d['nombre_ruta'])){
                echo json_encode(responseHTTP::status400('El nombre de la ruta solo admite letras, numeros y guion (3 a 30), ej: RUTA-NORTE-02.'));
            }else if(!self::fechaValida($d['fecha'])){
                echo json_encode(responseHTTP::status400('La fecha debe tener el formato AAAA-MM-DD.'));
            }else if(!preg_match(self::$validar_hora, $d['hora_inicio']) || !preg_match(self::$validar_hora, $d['hora_fin'])){
                echo json_encode(responseHTTP::status400('Las horas deben tener el formato HH:MM (24 horas).'));
            }else if(!preg_match(self::$validar_zona, $d['zona'])){
                echo json_encode(responseHTTP::status400('La zona solo admite letras, numeros y espacios.'));
            }else if(!preg_match(self::$validar_numero, (string)$d['vehiculo_id']) || !preg_match(self::$validar_numero, (string)$d['conductor_id'])){
                echo json_encode(responseHTTP::status400('vehiculo_id y conductor_id deben ser numeros.'));
            }else if(empty($d['paradas']) || !is_array($d['paradas'])){
                echo json_encode(responseHTTP::status400('Debe agregar al menos una parada (CU12 paso 3).'));
            }else{
                //validamos cada parada antes de ir a la BD
                $paradas = [];
                $ordenes_visita = [];
                foreach($d['paradas'] as $i => $p){
                    $n = $i + 1; //numero de parada para el mensaje
                    $tipo = self::normalizarTipo($p['tipo_parada'] ?? '');
                    if(empty($p['cliente_id']) || !preg_match(self::$validar_numero, (string)$p['cliente_id'])){
                        echo json_encode(responseHTTP::status400("Parada $n: cliente_id es requerido y numerico."));
                        exit;
                    }
                    if(empty($p['orden_visita']) || !preg_match(self::$validar_numero, (string)$p['orden_visita'])){
                        echo json_encode(responseHTTP::status400("Parada $n: orden_visita es requerido y debe ser mayor que cero."));
                        exit;
                    }
                    if(in_array((int)$p['orden_visita'], $ordenes_visita, true)){
                        echo json_encode(responseHTTP::status400("Parada $n: el orden_visita esta repetido."));
                        exit;
                    }
                    if($tipo === null){
                        echo json_encode(responseHTTP::status400("Parada $n: tipo_parada debe ser Recoleccion o Entrega."));
                        exit;
                    }
                    if($tipo == 'Entrega' && (empty($p['orden_id']) || !preg_match(self::$validar_numero, (string)$p['orden_id']))){
                        echo json_encode(responseHTTP::status400("Parada $n: una parada de entrega necesita orden_id."));
                        exit;
                    }
                    if(!empty($p['hora_estimada']) && !preg_match(self::$validar_hora, $p['hora_estimada'])){
                        echo json_encode(responseHTTP::status400("Parada $n: hora_estimada debe tener el formato HH:MM."));
                        exit;
                    }
                    $ordenes_visita[] = (int)$p['orden_visita'];
                    $paradas[] = [
                        'cliente_id'    => (int)$p['cliente_id'],
                        'orden_id'      => ($tipo == 'Entrega') ? (int)$p['orden_id'] : null,
                        'orden_visita'  => (int)$p['orden_visita'],
                        'tipo_parada'   => $tipo,
                        'hora_estimada' => !empty($p['hora_estimada']) ? $p['hora_estimada'] : null
                    ];
                }
                $d['paradas'] = $paradas;
                echo json_encode(rutaModel::post($d));
            }
            exit;
        }
    }
}
