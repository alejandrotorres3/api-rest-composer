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
}
