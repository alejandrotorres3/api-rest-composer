<?php

namespace App\models;

use App\db\connectionDB;
use App\config\responseHTTP;

//MODULO 4 - CU13: consultar una parada y marcarla como No entregada (tabla paradas_ruta)
class paradaModel extends connectionDB{

    //45000 = error de negocio del SP | 42S02 = falta una tabla de otro modulo
    private static function errorBD(\PDOException $e, $metodo){
        error_log('paradaModel::'.$metodo.' -> '.$e);
        if($e->getCode() == '45000'){
            return responseHTTP::status400($e->errorInfo[2]);
        }
        if($e->getCode() == '42S02'){
            return responseHTTP::status400('Esta operacion necesita tablas de los Modulos 2 y 3 que aun no estan integradas.');
        }
        die(json_encode(responseHTTP::status500()));
    }

    //GET parada/{id}/ -> datos de la parada + prendas recolectadas para digitar (P09 campos 5 y 6)
    //$conductor_id: si viene, la parada debe ser de una ruta de ese conductor
    final public static function getParada($parada_id, $conductor_id){
        try{
            $con = self::getConnection();

            $stmt = $con->prepare("CALL sp_consultar_parada_id(:parada_id)");
            $stmt->execute([':parada_id' => $parada_id]);
            $parada = $stmt->fetch(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if(!$parada){
                return responseHTTP::status404('No existe una parada con ese id.');
            }
            if($conductor_id !== null && (int)$parada['conductor_id'] !== $conductor_id){
                return responseHTTP::status401('Esta parada no pertenece a una ruta asignada a usted.');
            }

            //solo las paradas de entrega tienen prendas para digitar
            $prendas = [];
            if($parada['tipo_parada'] == 'Entrega'){
                $stmt = $con->prepare("CALL sp_consultar_prendas_parada(:parada_id)");
                $stmt->execute([':parada_id' => $parada_id]);
                $prendas = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                $stmt->closeCursor();
            }

            $res = responseHTTP::status200('Parada '.$parada['orden_visita'].' - '.$parada['cliente']);
            $res['data'] = ['parada' => $parada, 'prendas' => $prendas];
            return $res;
        }catch(\PDOException $e){
            return self::errorBD($e, 'getParada');
        }
    }

    //PATCH parada/{id}/ -> boton "Marcar como no entregada" (CU13 2a) -> sp_marcar_parada_no_entregada
    final public static function noEntregada($parada_id, $conductor_id, $motivo, $observacion){
        try{
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_marcar_parada_no_entregada(:parada_id, :conductor_id, :motivo, :observacion)");
            $stmt->execute([
                ':parada_id'    => $parada_id,
                ':conductor_id' => $conductor_id,
                ':motivo'       => $motivo,
                ':observacion'  => $observacion
            ]);
            $stmt->closeCursor();
            return responseHTTP::status200('La parada quedo como No entregada. Motivo: '.$motivo);
        }catch(\PDOException $e){
            return self::errorBD($e, 'noEntregada');
        }
    }
}
