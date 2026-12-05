<?php
namespace App\models;
use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class facturaModel extends connectionDB{
    //atributos segun la tabla facturas del diccionario de datos
    //(subtotal, descuento_reclamos, impuesto, total y fecha_vencimiento los calcula la base de datos)
    private static $factura_id;
    private static $cliente_id;
    private static $contrato_id;
    private static $periodo_mes;
    private static $periodo_anio;
    private static $fecha_emision;
    private static $estado;

    //constructor
    public function __construct(array $data){
        self::$factura_id = $data['factura_id'] ?? null;
        self::$cliente_id = $data['cliente_id'] ?? null;
        self::$contrato_id = $data['contrato_id'] ?? null;
        self::$periodo_mes = $data['periodo_mes'] ?? null;
        self::$periodo_anio = $data['periodo_anio'] ?? null;
        self::$fecha_emision = $data['fecha_emision'] ?? null;
        self::$estado = $data['estado'] ?? null;
    }
    //metodos gets
    final public static function getFacturaId(){return self::$factura_id;}
    final public static function getClienteId(){return self::$cliente_id;}
    final public static function getContratoId(){return self::$contrato_id;}
    final public static function getPeriodoMes(){return self::$periodo_mes;}
    final public static function getPeriodoAnio(){return self::$periodo_anio;}
    final public static function getFechaEmision(){return self::$fecha_emision;}
    final public static function getEstado(){return self::$estado;}
    //metodos set
    final public static function setFacturaId($factura_id){self::$factura_id = $factura_id;}
    final public static function setClienteId($cliente_id){self::$cliente_id = $cliente_id;}
    final public static function setContratoId($contrato_id){self::$contrato_id = $contrato_id;}
    final public static function setPeriodoMes($periodo_mes){self::$periodo_mes = $periodo_mes;}
    final public static function setPeriodoAnio($periodo_anio){self::$periodo_anio = $periodo_anio;}
    final public static function setFechaEmision($fecha_emision){self::$fecha_emision = $fecha_emision;}
    final public static function setEstado($estado){self::$estado = $estado;}

    //CREATE: registrar la factura del mes
    final public static function post(){
        if(!sql::verificarRegistro('SELECT cliente_id FROM clientes WHERE cliente_id = :id AND activo = 1', ':id', self::getClienteId())){
            return responseHTTP::status400('El cliente no existe');
            //el contrato debe existir, estar activo y ser del mismo cliente
        }else if(!sql::existeRegistro('SELECT contrato_id FROM contratos WHERE contrato_id = :ct AND cliente_id = :c AND activo = 1',
                 [':ct' => self::getContratoId(), ':c' => self::getClienteId()])){
            return responseHTTP::status400('El contrato no existe o no pertenece a ese cliente');
            //no se puede duplicar la factura del mismo cliente en el mismo periodo (restriccion UNIQUE)
        }else if(sql::existeRegistro("SELECT factura_id FROM facturas WHERE cliente_id = :c AND periodo_mes = :m AND periodo_anio = :a AND estado <> 'Anulada'",
                 [':c' => self::getClienteId(), ':m' => self::getPeriodoMes(), ':a' => self::getPeriodoAnio()])){
            return responseHTTP::status400('Ya existe una factura para ese cliente en ese periodo');
        }

        try {
            $con = self::getConnection();
            $query = "CALL sp_registrar_factura(:cliente_id, :contrato_id, :periodo_mes, :periodo_anio, :fecha_emision)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':cliente_id' => self::getClienteId(),
                ':contrato_id' => self::getContratoId(),
                ':periodo_mes' => self::getPeriodoMes(),
                ':periodo_anio' => self::getPeriodoAnio(),
                ':fecha_emision' => self::getFechaEmision()
            ]);

            if($stmt->rowCount() > 0){
                $res = responseHTTP::status201('La factura se registro exitosamente!');
                $res['data'] = $stmt->fetch(); //devolvemos el id generado
                return $res;
            }else{
                return responseHTTP::status500('Error al registrar la factura!');
            }
        } catch (\PDOException $e) {
            error_log('facturaModel::post -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //READ: listar todas las facturas
    final public static function getAll(){
        $facturas = sql::consultar('CALL sp_listar_facturas()');
        $res = responseHTTP::status200(count($facturas) > 0 ? 'Facturas encontradas' : 'No hay facturas registradas');
        $res['data'] = $facturas;
        return $res;
    }

    //READ: consultar una factura por id
    final public static function getById($id){
        $factura = sql::consultar('CALL sp_consultar_factura(:id)', [':id' => $id]);
        if(count($factura) == 0){
            return responseHTTP::status404('La factura no existe');
        }
        $res = responseHTTP::status200('Factura encontrada');
        $res['data'] = $factura[0];
        return $res;
    }

    //UPDATE: actualizar fecha de emision y estado
    final public static function put(){
        if(!sql::verificarRegistro('CALL sp_consultar_factura(:id)', ':id', self::getFacturaId())){
            return responseHTTP::status404('La factura no existe');
            //una factura anulada ya no se modifica
        }else if(sql::verificarRegistro("SELECT factura_id FROM facturas WHERE factura_id = :id AND estado = 'Anulada'", ':id', self::getFacturaId())){
            return responseHTTP::status400('La factura esta anulada, no se puede modificar');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_actualizar_factura(:factura_id, :fecha_emision, :estado)");
            $stmt->execute([
                ':factura_id' => self::getFacturaId(),
                ':fecha_emision' => self::getFechaEmision(),
                ':estado' => self::getEstado()
            ]);
            return responseHTTP::status200('La factura se actualizo exitosamente!');
        } catch (\PDOException $e) {
            error_log('facturaModel::put -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //DELETE: anular una factura (borrado logico, solo si esta vacia)
    final public static function delete(){
        if(!sql::verificarRegistro('CALL sp_consultar_factura(:id)', ':id', self::getFacturaId())){
            return responseHTTP::status404('La factura no existe');
        }else if(sql::verificarRegistro("SELECT factura_id FROM facturas WHERE factura_id = :id AND estado = 'Anulada'", ':id', self::getFacturaId())){
            return responseHTTP::status400('La factura ya esta anulada');
        }else if(sql::verificarRegistro('SELECT detalle_fac_id FROM detalle_factura WHERE factura_id = :id AND activo = 1', ':id', self::getFacturaId())){
            return responseHTTP::status400('No se puede anular: la factura tiene detalles registrados');
        }else if(sql::verificarRegistro("SELECT reclamo_id FROM reclamos WHERE factura_id = :id AND estado <> 'Anulado'", ':id', self::getFacturaId())){
            return responseHTTP::status400('No se puede anular: la factura tiene reclamos aplicados');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_eliminar_factura(:factura_id)");
            $stmt->execute([':factura_id' => self::getFacturaId()]);

            if($stmt->rowCount() > 0){ //resp SGBD = 1
                return responseHTTP::status200('La factura se anulo exitosamente!');
            }else{
                return responseHTTP::status500('La factura no se pudo anular, verifique!');
            }
        } catch (\PDOException $e) {
            error_log('facturaModel::delete -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
