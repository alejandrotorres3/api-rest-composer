<?php

namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class vehiculoModel extends connectionDB{
    //atributos segun la tabla vehiculos del diccionario de datos
    private static $vehiculo_id;
    private static $placa;
    private static $tipo;
    private static $capacidad_kg;

    public function __construct(array $data){
        self::$vehiculo_id = $data['vehiculo_id'] ?? null;
        self::$placa = $data['placa'] ?? null;
        self::$tipo = $data['tipo'] ?? null;
        self::$capacidad_kg = $data['capacidad_kg'] ?? null;
    }

    //metodos get
    final public static function getVehiculoId(){return self::$vehiculo_id;}
    final public static function getPlaca(){return self::$placa;}
    final public static function getTipo(){return self::$tipo;}
    final public static function getCapacidadKg(){return self::$capacidad_kg;}

    //CONSULTAR vehiculos en servicio (usa sp_listar_vehiculos_activos) - MODULO 4
    final public static function getAll(){
        try{
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_listar_vehiculos_activos()");
            $stmt->execute();
            $res = responseHTTP::status200('Vehiculos en servicio');
            $res['data'] = $stmt->fetchAll(\PDO::FETCH_ASSOC); //lista de vehiculos
            return $res;
        }catch(\PDOException $e){
            error_log('vehiculoModel::getAll -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //ACTUALIZAR TOTALMENTE vehiculo (usa sp_actualizar_vehiculo)
    final public static function put(){
        if(!sql::verificarRegistro('CALL sp_consultar_vehiculo_id(:vehiculo_id)', ':vehiculo_id', self::getVehiculoId())){
            return responseHTTP::status400('No existe un vehiculo con ese id.');
        }
        try{
            $con = self::getConnection();
            $query = "CALL sp_actualizar_vehiculo(:vehiculo_id, :placa, :tipo, :capacidad_kg)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':vehiculo_id' => self::getVehiculoId(),
                ':placa' => self::getPlaca(),
                ':tipo' => self::getTipo(),
                ':capacidad_kg' => self::getCapacidadKg()
            ]);
            return responseHTTP::status200('El vehiculo fue actualizado exitosamente!');
        }catch(\PDOException $e){
            error_log('vehiculoModel::put -> '.$e);
            if($e->getCode() == '23000'){ //la placa es unica
                return responseHTTP::status400('Ya existe otro vehiculo con esa placa.');
            }
            die(json_encode(responseHTTP::status500()));
        }
    }

    //ACTUALIZAR PARCIALMENTE vehiculo: solo la capacidad (usa sp_actualizar_capacidad_vehiculo)
    final public static function patch(){
        if(!sql::verificarRegistro('CALL sp_consultar_vehiculo_id(:vehiculo_id)', ':vehiculo_id', self::getVehiculoId())){
            return responseHTTP::status400('No existe un vehiculo con ese id.');
        }
        try{
            $con = self::getConnection();
            $query = "CALL sp_actualizar_capacidad_vehiculo(:vehiculo_id, :capacidad_kg)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':vehiculo_id' => self::getVehiculoId(),
                ':capacidad_kg' => self::getCapacidadKg()
            ]);
            return responseHTTP::status200('La capacidad del vehiculo fue actualizada exitosamente!');
        }catch(\PDOException $e){
            error_log('vehiculoModel::patch -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //ELIMINAR vehiculo (borrado logico: usa sp_desactivar_vehiculo, solo pone activo = 0)
    final public static function delete(){
        if(!sql::verificarRegistro('CALL sp_consultar_vehiculo_id(:vehiculo_id)', ':vehiculo_id', self::getVehiculoId())){
            return responseHTTP::status400('No existe un vehiculo con ese id.');
        }
        try{
            $con = self::getConnection();
            $query = "CALL sp_desactivar_vehiculo(:vehiculo_id)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':vehiculo_id' => self::getVehiculoId()
            ]);
            return responseHTTP::status200('El vehiculo fue desactivado exitosamente!');
        }catch(\PDOException $e){
            error_log('vehiculoModel::delete -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}