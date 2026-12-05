<?php

namespace App\db;
use App\config\responseHTTP;

class sql extends connectionDB{

    //metodo que permite verificar si existe un registro en nuestra base de datos bajo ciertos parametros y condiciones
    public static function verificarRegistro($sql, $condicion, $params){
        try {
            //abrimos la conexion
            $con  = self::getConnection();
            $query = $con->prepare($sql); //preparamos la consulta que viene en el parametro $sql
            $query->execute([
                $condicion=>$params   //pasamos la condicion de la consulta y el parametro a traves de un array asociativo
            ]);                       // ej: CALL sp_consultar_usuario_correo(:correo)

            //ahora recorremos y contamos los datos retornados
            $res = ($query->rowCount() == 0) ? false : true; //es lo mismo que:
                                                              //if($query->rowCount() == 0){false}else{true}
            return $res; //retornamos la respuesta
        } catch (\PDOException  $e) {
            //mandamos un error y especificamos la clase y el metodo ademas del error correspondiente
            error_log("sql::verificarRegistro -> ".$e);
            //retornamos el error correspondiente del server
            die(json_encode(responseHTTP::status500()));
        }
    }

    //metodo que verifica si existe un registro usando varios parametros
    //ej: sql::existeRegistro('SELECT ... WHERE a = :a AND b = :b', [':a' => 1, ':b' => 2])
    public static function existeRegistro($sql, array $params){
        try {
            $con = self::getConnection();
            $query = $con->prepare($sql);
            $query->execute($params);
            return ($query->rowCount() > 0); //true si encontro al menos un registro
        } catch (\PDOException $e) {
            error_log("sql::existeRegistro -> ".$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //metodo que ejecuta una consulta (o un CALL) y retorna todos los registros como array asociativo
    public static function consultar($sql, array $params = []){
        try {
            $con = self::getConnection();
            $query = $con->prepare($sql);
            $query->execute($params);
            return $query->fetchAll(); //FETCH_ASSOC ya esta configurado en connectionDB
        } catch (\PDOException $e) {
            error_log("sql::consultar -> ".$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
