<?php

namespace App\models;

use App\db\connectionDB;
use App\config\responseHTTP;

//MODULO 4: tabla conductores (G6 4.10)
class conductorModel extends connectionDB{

    //CONSULTAR conductores con usuario activo (usa sp_listar_conductores) -> lista "Conductor" de P09
    final public static function getAll(){
        try{
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_listar_conductores()");
            $stmt->execute();
            $res = responseHTTP::status200('Conductores activos');
            $res['data'] = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $res;
        }catch(\PDOException $e){
            error_log('conductorModel::getAll -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //Traduce el usuario del token (IDToken) a su conductor_id. Devuelve null si no es conductor.
    //(usa sp_consultar_conductor_usuario) - lo usan rutaModel, entregaModel y paradaModel
    final public static function idPorUsuario($usuario_id){
        try{
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_consultar_conductor_usuario(:usuario_id)");
            $stmt->execute([':usuario_id' => $usuario_id]);
            $fila = $stmt->fetch(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            return $fila ? (int)$fila['conductor_id'] : null;
        }catch(\PDOException $e){
            error_log('conductorModel::idPorUsuario -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
