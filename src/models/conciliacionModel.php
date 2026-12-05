<?php

namespace App\models;

use App\db\connectionDB;
use App\config\responseHTTP;

//MODULO 4 - CU14 Conciliar piezas recibidas vs entregadas: tabla conciliaciones
class conciliacionModel extends connectionDB{

    //45000 = error de negocio del SP | 42S02 = falta una tabla de otro modulo
    private static function errorBD(\PDOException $e, $metodo){
        error_log('conciliacionModel::'.$metodo.' -> '.$e);
        if($e->getCode() == '45000'){
            return responseHTTP::status400($e->errorInfo[2]);
        }
        if($e->getCode() == '42S02'){
            return responseHTTP::status400('Esta operacion necesita tablas de los Modulos 2 y 3 que aun no estan integradas.');
        }
        die(json_encode(responseHTTP::status500()));
    }

    //cuenta cuantos renglones tienen diferencia distinta de cero
    private static function contarDiferencias(array $filas){
        $n = 0;
        foreach($filas as $f){
            if((int)$f['diferencia'] != 0) $n++;
        }
        return $n;
    }

    //POST conciliacion/ -> boton "Conciliar" (CU14 pasos 2 a 5) -> sp_conciliar_entrega
    final public static function post($cliente_id, $fecha_inicio, $fecha_fin){
        try{
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_conciliar_entrega(:cliente_id, :fecha_inicio, :fecha_fin)");
            $stmt->execute([
                ':cliente_id'   => $cliente_id,
                ':fecha_inicio' => $fecha_inicio,
                ':fecha_fin'    => $fecha_fin
            ]);
            $filas = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            $diferencias = self::contarDiferencias($filas);
            if($diferencias == 0){
                //CU14 4a: no hay diferencias -> conciliacion correcta
                $res = responseHTTP::status200('Conciliacion correcta: no hay diferencias.');
            }else{
                //CU14 5a: hay diferencias -> el supervisor puede iniciar un reclamo (P10)
                $res = responseHTTP::status200("Se encontraron $diferencias diferencias. Puede registrar un reclamo en P10.");
            }
            $res['data'] = [
                'resultado'   => $diferencias == 0 ? 'Correcta' : 'Con diferencias',
                'diferencias' => $diferencias,
                'detalle'     => $filas
            ];
            return $res;
        }catch(\PDOException $e){
            return self::errorBD($e, 'post');
        }
    }

    //GET conciliacion/?... -> boton "Reporte de diferencias" -> sp_consultar_conciliacion
    final public static function getAll($cliente_id, $fecha_inicio, $fecha_fin, $solo_diferencias){
        try{
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_consultar_conciliacion(:cliente_id, :fecha_inicio, :fecha_fin, :solo)");
            $stmt->execute([
                ':cliente_id'   => $cliente_id,
                ':fecha_inicio' => $fecha_inicio,
                ':fecha_fin'    => $fecha_fin,
                ':solo'         => $solo_diferencias
            ]);
            $filas = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if(count($filas) == 0){
                $mensaje = $solo_diferencias ? 'No hay diferencias registradas en ese periodo.'
                                             : 'No hay conciliaciones registradas en ese periodo.';
            }else{
                $mensaje = 'Reporte de conciliacion';
            }
            $res = responseHTTP::status200($mensaje);
            $res['data'] = $filas;
            return $res;
        }catch(\PDOException $e){
            return self::errorBD($e, 'getAll');
        }
    }
}
