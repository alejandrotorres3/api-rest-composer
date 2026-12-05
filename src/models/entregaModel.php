<?php

namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

//MODULO 4 - CU13 Registrar entrega: tablas boletas_entrega y detalle_entrega
class entregaModel extends connectionDB{

    //45000 = error de negocio del SP | 42S02 = falta una tabla de otro modulo
    private static function errorBD(\PDOException $e, $metodo){
        error_log('entregaModel::'.$metodo.' -> '.$e);
        if($e->getCode() == '45000'){
            return responseHTTP::status400($e->errorInfo[2]);
        }
        if($e->getCode() == '42S02'){
            return responseHTTP::status400('Esta operacion necesita tablas de los Modulos 2 y 3 que aun no estan integradas.');
        }
        die(json_encode(responseHTTP::status500()));
    }

    //Lee la boleta con su cuadro recibido/entregado/diferencia (Formato de impresion 2)
    private static function leerBoleta($con, $boleta_ent_id){
        $stmt = $con->prepare("CALL sp_consultar_boleta_entrega(:boleta_ent_id)");
        $stmt->execute([':boleta_ent_id' => $boleta_ent_id]);
        $filas = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        return $filas;
    }

    //POST entrega/ -> boton "Registrar entrega" (CU13 pasos 2 a 6)
    //TRANSACCION de 3 pasos: si cualquiera falla, no se guarda nada.
    //  1) sp_registrar_boleta_entrega -> boleta Emitida
    //  2) sp_agregar_detalle_entrega  -> una fila por tipo de prenda
    //  3) sp_confirmar_entrega        -> firma, boleta Firmada, parada Completada, orden Entregada
    final public static function post($parada_id, $conductor_id, array $detalle, $firma, $observacion){
        $con = self::getConnection();
        try{
            $con->beginTransaction();

            //1) boleta
            $stmt = $con->prepare("CALL sp_registrar_boleta_entrega(:parada_id, :conductor_id)");
            $stmt->execute([':parada_id' => $parada_id, ':conductor_id' => $conductor_id]);
            $boleta_ent_id = (int)$stmt->fetch(\PDO::FETCH_ASSOC)['boleta_ent_id'];
            $stmt->closeCursor();

            //2) detalle (cantidad entregada por tipo de prenda)
            $stmt = $con->prepare("CALL sp_agregar_detalle_entrega(:boleta_ent_id, :tipo_prenda_id, :cantidad)");
            foreach($detalle as $fila){
                $stmt->execute([
                    ':boleta_ent_id'  => $boleta_ent_id,
                    ':tipo_prenda_id' => $fila['tipo_prenda_id'],
                    ':cantidad'       => $fila['cantidad']
                ]);
                $stmt->closeCursor();
            }

            //3) confirmar con la firma. La firma es binaria (imagen PNG): se envia como LOB
            $stmt = $con->prepare("CALL sp_confirmar_entrega(:boleta_ent_id, :firma, :observacion)");
            $stmt->bindValue(':boleta_ent_id', $boleta_ent_id, \PDO::PARAM_INT);
            $stmt->bindValue(':firma', $firma, \PDO::PARAM_LOB);
            $stmt->bindValue(':observacion', $observacion, $observacion === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
            $stmt->execute();
            $stmt->closeCursor();

            $con->commit(); //todo bien: se guarda

            $res = responseHTTP::status201('Entrega registrada. La parada quedo como Entregada.');
            $res['data'] = ['boleta_ent_id' => $boleta_ent_id, 'detalle' => self::leerBoleta($con, $boleta_ent_id)];
            return $res;
        }catch(\PDOException $e){
            if($con->inTransaction()){
                $con->rollBack(); //algo fallo: se deshace todo
            }
            return self::errorBD($e, 'post');
        }
    }

    //firma de la boleta de entrega como data URI (para el formato de impresion 2), o null
    final public static function firma(int $boleta_ent_id){
        $filas = sql::consultar('CALL sp_obtener_firma_entrega(:id)', [':id' => $boleta_ent_id]);
        $bin = $filas[0]['firma_cliente'] ?? null;
        if(empty($bin)){ return null; }
        return 'data:image/png;base64,'.base64_encode($bin);
    }

    //GET entrega/{id}/ -> boleta de entrega con su comparacion (para ver o imprimir)
    final public static function getBoleta($boleta_ent_id, $conductor_id){
        try{
            $con = self::getConnection();
            $filas = self::leerBoleta($con, $boleta_ent_id);
            if(count($filas) == 0){
                return responseHTTP::status404('No existe una boleta de entrega con ese numero.');
            }
            if($conductor_id !== null && (int)$filas[0]['conductor_id'] !== $conductor_id){
                return responseHTTP::status401('Esta boleta no es de una entrega suya.');
            }
            $res = responseHTTP::status200('Boleta de entrega '.$boleta_ent_id);
            $res['data'] = $filas;
            return $res;
        }catch(\PDOException $e){
            return self::errorBD($e, 'getBoleta');
        }
    }
}
