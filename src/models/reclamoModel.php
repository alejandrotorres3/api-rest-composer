<?php
namespace App\models;
use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class reclamoModel extends connectionDB{
    //atributos segun la tabla reclamos del diccionario de datos
    private static $reclamo_id;
    private static $cliente_id;
    private static $boleta_ent_id;
    private static $orden_id;
    private static $tipo_prenda_id;
    private static $tipo_reclamo;
    private static $cantidad;
    private static $descripcion;
    private static $evidencia;
    private static $fecha_registro;
    private static $resolucion;
    private static $monto_compensacion;
    private static $factura_id;
    private static $estado;

    //constructor: los campos opcionales quedan en null si no vienen
    public function __construct(array $data){
        self::$reclamo_id = $data['reclamo_id'] ?? null;
        self::$cliente_id = $data['cliente_id'] ?? null;
        self::$boleta_ent_id = !empty($data['boleta_ent_id']) ? $data['boleta_ent_id'] : null;
        self::$orden_id = $data['orden_id'] ?? null;
        self::$tipo_prenda_id = $data['tipo_prenda_id'] ?? null;
        self::$tipo_reclamo = $data['tipo_reclamo'] ?? null;
        self::$cantidad = $data['cantidad'] ?? null;
        self::$descripcion = $data['descripcion'] ?? null;
        self::$evidencia = !empty($data['evidencia']) ? $data['evidencia'] : 'Sin evidencia'; //regla del diccionario
        self::$resolucion = !empty($data['resolucion']) ? $data['resolucion'] : null;
        self::$monto_compensacion = (isset($data['monto_compensacion']) && $data['monto_compensacion'] !== '') ? $data['monto_compensacion'] : 0;
        self::$factura_id = !empty($data['factura_id']) ? $data['factura_id'] : null;
        self::$estado = $data['estado'] ?? null;
    }
    //metodos gets
    final public static function getReclamoId(){return self::$reclamo_id;}
    final public static function getClienteId(){return self::$cliente_id;}
    final public static function getBoletaEntId(){return self::$boleta_ent_id;}
    final public static function getOrdenId(){return self::$orden_id;}
    final public static function getTipoPrendaId(){return self::$tipo_prenda_id;}
    final public static function getTipoReclamo(){return self::$tipo_reclamo;}
    final public static function getCantidad(){return self::$cantidad;}
    final public static function getDescripcion(){return self::$descripcion;}
    final public static function getEvidencia(){return self::$evidencia;}
    final public static function getFechaRegistro(){return self::$fecha_registro;}
    final public static function getResolucion(){return self::$resolucion;}
    final public static function getMontoCompensacion(){return self::$monto_compensacion;}
    final public static function getFacturaId(){return self::$factura_id;}
    final public static function getEstado(){return self::$estado;}
    //metodos set
    final public static function setReclamoId($reclamo_id){self::$reclamo_id = $reclamo_id;}
    final public static function setClienteId($cliente_id){self::$cliente_id = $cliente_id;}
    final public static function setBoletaEntId($boleta_ent_id){self::$boleta_ent_id = $boleta_ent_id;}
    final public static function setOrdenId($orden_id){self::$orden_id = $orden_id;}
    final public static function setTipoPrendaId($tipo_prenda_id){self::$tipo_prenda_id = $tipo_prenda_id;}
    final public static function setTipoReclamo($tipo_reclamo){self::$tipo_reclamo = $tipo_reclamo;}
    final public static function setCantidad($cantidad){self::$cantidad = $cantidad;}
    final public static function setDescripcion($descripcion){self::$descripcion = $descripcion;}
    final public static function setEvidencia($evidencia){self::$evidencia = $evidencia;}
    final public static function setFechaRegistro($fecha_registro){self::$fecha_registro = $fecha_registro;}
    final public static function setResolucion($resolucion){self::$resolucion = $resolucion;}
    final public static function setMontoCompensacion($monto_compensacion){self::$monto_compensacion = $monto_compensacion;}
    final public static function setFacturaId($factura_id){self::$factura_id = $factura_id;}
    final public static function setEstado($estado){self::$estado = $estado;}

    //CREATE: registrar un reclamo
    final public static function post(){
        //validamos que existan los registros relacionados (llaves foraneas)
        if(!sql::verificarRegistro('SELECT cliente_id FROM clientes WHERE cliente_id = :id AND activo = 1', ':id', self::getClienteId())){
            return responseHTTP::status400('El cliente no existe');
        }else if(!sql::verificarRegistro('SELECT orden_id FROM ordenes_trabajo WHERE orden_id = :id', ':id', self::getOrdenId())){
            return responseHTTP::status400('La orden de trabajo no existe');
        }else if(!sql::verificarRegistro('SELECT tipo_prenda_id FROM tipos_prenda WHERE tipo_prenda_id = :id AND activo = 1', ':id', self::getTipoPrendaId())){
            return responseHTTP::status400('El tipo de prenda no existe');
            //si viene boleta de entrega, debe existir y ser de la misma orden
        }else if(self::getBoletaEntId() != null && !sql::existeRegistro('SELECT boleta_ent_id FROM boletas_entrega WHERE boleta_ent_id = :b AND orden_id = :o',
                 [':b' => self::getBoletaEntId(), ':o' => self::getOrdenId()])){
            return responseHTTP::status400('La boleta de entrega no existe o no pertenece a esa orden');
        }else{
            self::setFechaRegistro(date("Y-m-d H:i:s")); //fecha y hora del registro

            try {
                $con = self::getConnection();
                $query = "CALL sp_registrar_reclamo(:cliente_id, :boleta_ent_id, :orden_id, :tipo_prenda_id, :tipo_reclamo, :cantidad, :descripcion, :evidencia, :fecha_registro)";
                $stmt = $con->prepare($query);
                $stmt->execute([
                    ':cliente_id' => self::getClienteId(),
                    ':boleta_ent_id' => self::getBoletaEntId(),
                    ':orden_id' => self::getOrdenId(),
                    ':tipo_prenda_id' => self::getTipoPrendaId(),
                    ':tipo_reclamo' => self::getTipoReclamo(),
                    ':cantidad' => self::getCantidad(),
                    ':descripcion' => self::getDescripcion(),
                    ':evidencia' => self::getEvidencia(),
                    ':fecha_registro' => self::getFechaRegistro()
                ]);

                if($stmt->rowCount() > 0){
                    $res = responseHTTP::status201('El reclamo se registro exitosamente!');
                    $res['data'] = $stmt->fetch(); //devolvemos el id generado
                    return $res;
                }else{
                    return responseHTTP::status500('Error al registrar el reclamo!');
                }
            } catch (\PDOException $e) {
                error_log('reclamoModel::post -> '.$e);
                die(json_encode(responseHTTP::status500()));
            }
        }
    }

    //READ: listar todos los reclamos
    final public static function getAll(){
        $reclamos = sql::consultar('CALL sp_listar_reclamos()');
        $res = responseHTTP::status200(count($reclamos) > 0 ? 'Reclamos encontrados' : 'No hay reclamos registrados');
        $res['data'] = $reclamos;
        return $res;
    }

    //READ: consultar un reclamo por id
    final public static function getById($id){
        $reclamo = sql::consultar('CALL sp_consultar_reclamo(:id)', [':id' => $id]);
        if(count($reclamo) == 0){
            return responseHTTP::status404('El reclamo no existe');
        }
        $res = responseHTTP::status200('Reclamo encontrado');
        $res['data'] = $reclamo[0];
        return $res;
    }

    //UPDATE: actualizar un reclamo
    final public static function put(){
        if(!sql::verificarRegistro('CALL sp_consultar_reclamo(:id)', ':id', self::getReclamoId())){
            return responseHTTP::status404('El reclamo no existe');
            //un reclamo anulado ya no se modifica
        }else if(sql::verificarRegistro("SELECT reclamo_id FROM reclamos WHERE reclamo_id = :id AND estado = 'Anulado'", ':id', self::getReclamoId())){
            return responseHTTP::status400('El reclamo esta anulado, no se puede modificar');
            //si se aplica a una factura, debe existir, no estar anulada y ser del mismo cliente del reclamo
        }else if(self::getFacturaId() != null && !sql::existeRegistro("SELECT f.factura_id FROM facturas f INNER JOIN reclamos r ON r.cliente_id = f.cliente_id WHERE f.factura_id = :f AND r.reclamo_id = :r AND f.estado <> 'Anulada'",
                 [':f' => self::getFacturaId(), ':r' => self::getReclamoId()])){
            return responseHTTP::status400('La factura no existe o no es del mismo cliente del reclamo');
        }

        try {
            $con = self::getConnection();
            $query = "CALL sp_actualizar_reclamo(:reclamo_id, :tipo_reclamo, :cantidad, :descripcion, :evidencia, :resolucion, :monto_compensacion, :factura_id, :estado)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':reclamo_id' => self::getReclamoId(),
                ':tipo_reclamo' => self::getTipoReclamo(),
                ':cantidad' => self::getCantidad(),
                ':descripcion' => self::getDescripcion(),
                ':evidencia' => self::getEvidencia(),
                ':resolucion' => self::getResolucion(),
                ':monto_compensacion' => self::getMontoCompensacion(),
                ':factura_id' => self::getFacturaId(),
                ':estado' => self::getEstado()
            ]);
            return responseHTTP::status200('El reclamo se actualizo exitosamente!');
        } catch (\PDOException $e) {
            error_log('reclamoModel::put -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //DELETE: anular un reclamo (borrado logico: estado Anulado)
    final public static function delete(){
        if(!sql::verificarRegistro('CALL sp_consultar_reclamo(:id)', ':id', self::getReclamoId())){
            return responseHTTP::status404('El reclamo no existe');
        }else if(sql::verificarRegistro("SELECT reclamo_id FROM reclamos WHERE reclamo_id = :id AND estado = 'Anulado'", ':id', self::getReclamoId())){
            return responseHTTP::status400('El reclamo ya esta anulado');
            //si su compensacion ya se aplico a una factura no se puede eliminar
        }else if(sql::verificarRegistro('SELECT reclamo_id FROM reclamos WHERE reclamo_id = :id AND factura_id IS NOT NULL', ':id', self::getReclamoId())){
            return responseHTTP::status400('No se puede anular: la compensacion del reclamo ya fue aplicada a una factura');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_eliminar_reclamo(:reclamo_id)");
            $stmt->execute([':reclamo_id' => self::getReclamoId()]);

            if($stmt->rowCount() > 0){ //resp SGBD = 1
                return responseHTTP::status200('El reclamo se anulo exitosamente!');
            }else{
                return responseHTTP::status500('El reclamo no se pudo anular, verifique!');
            }
        } catch (\PDOException $e) {
            error_log('reclamoModel::delete -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
