<?php
//MODULO 5: mantenimientos de las maquinas (regla 4)
namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class mantenimientoModel extends connectionDB{
    //atributos segun la tabla mantenimientos
    private static $mantenimiento_id;
    private static $maquina_id;
    private static $tipo;
    private static $fecha_programada;
    private static $descripcion;
    private static $responsable;
    private static $estado;

    //constructor
    public function __construct(array $data){
        self::$mantenimiento_id = $data['mantenimiento_id'] ?? null;
        self::$maquina_id = $data['maquina_id'] ?? null;
        self::$tipo = $data['tipo'] ?? null;
        self::$fecha_programada = $data['fecha_programada'] ?? null;
        self::$descripcion = isset($data['descripcion']) ? trim($data['descripcion']) : null;
        //el responsable es opcional
        self::$responsable = (isset($data['responsable']) && trim($data['responsable']) !== '') ? trim($data['responsable']) : null;
        self::$estado = $data['estado'] ?? null;
    }
    //metodos gets
    final public static function getMantenimientoId(){return self::$mantenimiento_id;}
    final public static function getMaquinaId(){return self::$maquina_id;}
    final public static function getTipo(){return self::$tipo;}
    final public static function getFechaProgramada(){return self::$fecha_programada;}
    final public static function getDescripcion(){return self::$descripcion;}
    final public static function getResponsable(){return self::$responsable;}
    final public static function getEstado(){return self::$estado;}
    //metodos set
    final public static function setMantenimientoId($id){self::$mantenimiento_id = $id;}
    final public static function setEstado($estado){self::$estado = $estado;}

    //CREATE: programar un mantenimiento
    final public static function post(){
        if(!sql::verificarRegistro('SELECT maquina_id FROM maquinas WHERE maquina_id = :id', ':id', self::getMaquinaId())){
            return responseHTTP::status400('La maquina no existe');
        }
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_registrar_mantenimiento(:maquina, :tipo, :fecha, :descripcion, :responsable)");
            $stmt->execute([
                ':maquina' => self::getMaquinaId(),
                ':tipo' => self::getTipo(),
                ':fecha' => self::getFechaProgramada(),
                ':descripcion' => self::getDescripcion(),
                ':responsable' => self::getResponsable()
            ]);
            $res = responseHTTP::status201('El mantenimiento se programo exitosamente!');
            $res['data'] = $stmt->fetch(); //devolvemos el id
            return $res;
        } catch (\PDOException $e) {
            error_log('mantenimientoModel::post -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //READ: listar todos
    final public static function getAll(){
        $lista = sql::consultar('CALL sp_listar_mantenimientos()');
        $res = responseHTTP::status200(count($lista) > 0 ? 'Mantenimientos encontrados' : 'No hay mantenimientos registrados');
        $res['data'] = $lista;
        return $res;
    }

    //READ: consultar uno por id
    final public static function getById($id){
        $fila = sql::consultar('CALL sp_consultar_mantenimiento(:id)', [':id' => $id]);
        if(count($fila) == 0){
            return responseHTTP::status404('El mantenimiento no existe');
        }
        $res = responseHTTP::status200('Mantenimiento encontrado');
        $res['data'] = $fila[0];
        return $res;
    }

    //UPDATE: actualizar o marcar como Realizado (solo si sigue Programado)
    final public static function put(){
        $fila = sql::consultar('CALL sp_consultar_mantenimiento(:id)', [':id' => self::getMantenimientoId()]);
        if(count($fila) == 0){
            return responseHTTP::status404('El mantenimiento no existe');
        }else if($fila[0]['estado'] != 'Programado'){
            return responseHTTP::status400('El mantenimiento ya esta '.$fila[0]['estado'].', no se puede modificar');
        }
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_actualizar_mantenimiento(:id, :tipo, :fecha, :descripcion, :responsable, :estado)");
            $stmt->execute([
                ':id' => self::getMantenimientoId(),
                ':tipo' => self::getTipo(),
                ':fecha' => self::getFechaProgramada(),
                ':descripcion' => self::getDescripcion(),
                ':responsable' => self::getResponsable(),
                ':estado' => self::getEstado()
            ]);
            $mensaje = self::getEstado() == 'Realizado'
                ? 'Mantenimiento realizado: la maquina vuelve a disponible y sus horas de uso regresan a 0.'
                : 'El mantenimiento se actualizo exitosamente!';
            return responseHTTP::status200($mensaje);
        } catch (\PDOException $e) {
            error_log('mantenimientoModel::put -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //DELETE: borrado logico (estado Cancelado), solo si sigue Programado
    final public static function delete(){
        $fila = sql::consultar('CALL sp_consultar_mantenimiento(:id)', [':id' => self::getMantenimientoId()]);
        if(count($fila) == 0){
            return responseHTTP::status404('El mantenimiento no existe');
        }else if($fila[0]['estado'] != 'Programado'){
            return responseHTTP::status400('Solo se puede cancelar un mantenimiento Programado (este esta '.$fila[0]['estado'].')');
        }
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_cancelar_mantenimiento(:id)");
            $stmt->execute([':id' => self::getMantenimientoId()]);
            return responseHTTP::status200('El mantenimiento se cancelo exitosamente!');
        } catch (\PDOException $e) {
            error_log('mantenimientoModel::delete -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
