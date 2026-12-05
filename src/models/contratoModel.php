<?php
//MODULO 1: contratos de los clientes (CU02)
namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class contratoModel extends connectionDB{
    //atributos segun la tabla contratos
    private static $contrato_id;
    private static $cliente_id;
    private static $tipo_tarifa;
    private static $tarifa_base;
    private static $frecuencia_recoleccion;
    private static $horario_recoleccion;
    private static $dias_credito;
    private static $fecha_inicio;
    private static $fecha_fin;
    private static $estado;

    //constructor (los campos opcionales vacios se guardan como NULL)
    public function __construct(array $data){
        self::$contrato_id = $data['contrato_id'] ?? null;
        self::$cliente_id = $data['cliente_id'] ?? null;
        self::$tipo_tarifa = $data['tipo_tarifa'] ?? null;
        self::$tarifa_base = $data['tarifa_base'] ?? null;
        self::$frecuencia_recoleccion = !empty($data['frecuencia_recoleccion']) ? trim($data['frecuencia_recoleccion']) : null;
        self::$horario_recoleccion = !empty($data['horario_recoleccion']) ? trim($data['horario_recoleccion']) : null;
        self::$dias_credito = $data['dias_credito'] ?? 0;
        self::$fecha_inicio = $data['fecha_inicio'] ?? null;
        self::$fecha_fin = !empty($data['fecha_fin']) ? $data['fecha_fin'] : null;
        self::$estado = $data['estado'] ?? null;
    }
    //metodos gets
    final public static function getContratoId(){return self::$contrato_id;}
    final public static function getClienteId(){return self::$cliente_id;}
    final public static function getTipoTarifa(){return self::$tipo_tarifa;}
    final public static function getTarifaBase(){return self::$tarifa_base;}
    final public static function getFrecuencia(){return self::$frecuencia_recoleccion;}
    final public static function getHorario(){return self::$horario_recoleccion;}
    final public static function getDiasCredito(){return self::$dias_credito;}
    final public static function getFechaInicio(){return self::$fecha_inicio;}
    final public static function getFechaFin(){return self::$fecha_fin;}
    final public static function getEstado(){return self::$estado;}
    //metodos set
    final public static function setContratoId($contrato_id){self::$contrato_id = $contrato_id;}
    final public static function setClienteId($cliente_id){self::$cliente_id = $cliente_id;}
    final public static function setEstado($estado){self::$estado = $estado;}

    //CREATE: registrar un contrato
    final public static function post(){
        //el cliente debe existir y estar activo
        if(!sql::verificarRegistro('SELECT cliente_id FROM clientes WHERE cliente_id = :id AND activo = 1', ':id', self::getClienteId())){
            return responseHTTP::status400('El cliente no existe o esta inactivo');
        }

        try {
            $con = self::getConnection();
            $query = "CALL sp_registrar_contrato(:cliente_id, :tipo_tarifa, :tarifa_base, :frecuencia, :horario, :dias_credito, :fecha_inicio, :fecha_fin)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':cliente_id' => self::getClienteId(),
                ':tipo_tarifa' => self::getTipoTarifa(),
                ':tarifa_base' => self::getTarifaBase(),
                ':frecuencia' => self::getFrecuencia(),
                ':horario' => self::getHorario(),
                ':dias_credito' => self::getDiasCredito(),
                ':fecha_inicio' => self::getFechaInicio(),
                ':fecha_fin' => self::getFechaFin()
            ]);
            $res = responseHTTP::status201('El contrato se registro exitosamente!');
            $res['data'] = $stmt->fetch(); //devolvemos el id
            return $res;
        } catch (\PDOException $e) {
            error_log('contratoModel::post -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //READ: listar los contratos activos
    final public static function getAll(){
        $contratos = sql::consultar('CALL sp_listar_contratos()');
        $res = responseHTTP::status200(count($contratos) > 0 ? 'Contratos encontrados' : 'No hay contratos registrados');
        $res['data'] = $contratos;
        return $res;
    }

    //READ: consultar un contrato por id
    final public static function getById($id){
        $contrato = sql::consultar('CALL sp_consultar_contrato(:id)', [':id' => $id]);
        if(count($contrato) == 0){
            return responseHTTP::status404('El contrato no existe');
        }
        $res = responseHTTP::status200('Contrato encontrado');
        $res['data'] = $contrato[0];
        return $res;
    }

    //UPDATE: actualizar los datos del contrato
    final public static function put(){
        if(!sql::verificarRegistro('CALL sp_consultar_contrato(:id)', ':id', self::getContratoId())){
            return responseHTTP::status404('El contrato no existe');
        }

        try {
            $con = self::getConnection();
            $query = "CALL sp_actualizar_contrato(:contrato_id, :tipo_tarifa, :tarifa_base, :frecuencia, :horario, :dias_credito, :fecha_inicio, :fecha_fin, :estado)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':contrato_id' => self::getContratoId(),
                ':tipo_tarifa' => self::getTipoTarifa(),
                ':tarifa_base' => self::getTarifaBase(),
                ':frecuencia' => self::getFrecuencia(),
                ':horario' => self::getHorario(),
                ':dias_credito' => self::getDiasCredito(),
                ':fecha_inicio' => self::getFechaInicio(),
                ':fecha_fin' => self::getFechaFin(),
                ':estado' => self::getEstado()
            ]);
            return responseHTTP::status200('El contrato se actualizo exitosamente!');
        } catch (\PDOException $e) {
            error_log('contratoModel::put -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //DELETE: borrado logico (el contrato y sus tarifas quedan inactivos)
    final public static function delete(){
        if(!sql::verificarRegistro('CALL sp_consultar_contrato(:id)', ':id', self::getContratoId())){
            return responseHTTP::status404('El contrato no existe');
            //si tiene facturas sin pagar no se puede eliminar
        }else if(sql::verificarRegistro("SELECT factura_id FROM facturas WHERE contrato_id = :id AND estado = 'Emitida'", ':id', self::getContratoId())){
            return responseHTTP::status400('No se puede eliminar: el contrato tiene facturas en estado Emitida');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_eliminar_contrato(:id)");
            $stmt->execute([':id' => self::getContratoId()]);
            return responseHTTP::status200('El contrato se elimino exitosamente!');
        } catch (\PDOException $e) {
            error_log('contratoModel::delete -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
