<?php

namespace App\models;

use App\db\connectionDB;
use App\config\responseHTTP;

//MODULO 4 - CU12 Planificar rutas: tablas rutas y paradas_ruta
class rutaModel extends connectionDB{

    //Convierte los errores de la BD en una respuesta entendible
    //45000 = error de negocio lanzado con SIGNAL en el procedimiento (ej: horario cruzado)
    //42S02 = falta una tabla de otro modulo (todavia no integrada)
    private static function errorBD(\PDOException $e, $metodo){
        error_log('rutaModel::'.$metodo.' -> '.$e);
        if($e->getCode() == '45000'){
            return responseHTTP::status400($e->errorInfo[2]); //mensaje escrito en el SP
        }
        if($e->getCode() == '42S02'){
            return responseHTTP::status400('Esta operacion necesita tablas de los Modulos 2 y 3 que aun no estan integradas.');
        }
        die(json_encode(responseHTTP::status500()));
    }

    //Ejecuta un SP de consulta y devuelve sus filas dentro de 'data'
    private static function consultar($sql, array $parametros, $mensaje, $metodo){
        try{
            $con = self::getConnection();
            $stmt = $con->prepare($sql);
            $stmt->execute($parametros);
            $res = responseHTTP::status200($mensaje);
            $res['data'] = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $res;
        }catch(\PDOException $e){
            return self::errorBD($e, $metodo);
        }
    }

    //Zonas (P09 campo 2) -> sp_listar_zonas
    final public static function getZonas(){
        return self::consultar("CALL sp_listar_zonas()", [], 'Zonas', 'getZonas');
    }

    //Clientes activos de una zona (para agregar paradas) -> sp_listar_clientes_zona
    final public static function getClientes($zona){
        return self::consultar("CALL sp_listar_clientes_zona(:zona)", [':zona' => $zona],
            'Clientes de la zona', 'getClientes');
    }

    //Ordenes empacadas de un cliente (para paradas de entrega) -> sp_listar_ordenes_para_entrega
    final public static function getOrdenes($cliente_id){
        return self::consultar("CALL sp_listar_ordenes_para_entrega(:cliente_id)", [':cliente_id' => $cliente_id],
            'Ordenes listas para entrega', 'getOrdenes');
    }

    //Rutas de una fecha. $conductor_id = null -> todas (supervisor) -> sp_listar_rutas
    final public static function getAll($fecha, $conductor_id){
        return self::consultar("CALL sp_listar_rutas(:fecha, :conductor_id)",
            [':fecha' => $fecha, ':conductor_id' => $conductor_id], 'Rutas del dia '.$fecha, 'getAll');
    }

    //Una ruta con sus paradas (tabla de P09) -> sp_consultar_ruta_id + sp_consultar_paradas_ruta
    //$conductor_id: si viene, solo puede ver la ruta si es suya
    final public static function getRuta($ruta_id, $conductor_id){
        try{
            $con = self::getConnection();

            $stmt = $con->prepare("CALL sp_consultar_ruta_id(:ruta_id)");
            $stmt->execute([':ruta_id' => $ruta_id]);
            $ruta = $stmt->fetch(\PDO::FETCH_ASSOC);
            $stmt->closeCursor(); //liberamos el resultado antes de llamar otro SP

            if(!$ruta){
                return responseHTTP::status404('No existe una ruta con ese id.');
            }
            if($conductor_id !== null && (int)$ruta['conductor_id'] !== $conductor_id){
                return responseHTTP::status401('Esta ruta no esta asignada a usted.');
            }

            $stmt = $con->prepare("CALL sp_consultar_paradas_ruta(:ruta_id)");
            $stmt->execute([':ruta_id' => $ruta_id]);
            $paradas = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            $res = responseHTTP::status200('Ruta '.$ruta['nombre_ruta']);
            $res['data'] = ['ruta' => $ruta, 'paradas' => $paradas];
            return $res;
        }catch(\PDOException $e){
            return self::errorBD($e, 'getRuta');
        }
    }

    //CREAR ruta con sus paradas (CU12 pasos 2 a 5).
    //Se usa una TRANSACCION: si una parada falla, no se guarda nada (ni la ruta).
    final public static function post(array $ruta){
        $con = self::getConnection();
        try{
            $con->beginTransaction(); //inicio de la transaccion

            //1) la ruta (el SP valida horarios cruzados, vehiculo y conductor)
            $stmt = $con->prepare("CALL sp_crear_ruta(:nombre_ruta, :fecha, :hora_inicio, :hora_fin, :zona, :vehiculo_id, :conductor_id)");
            $stmt->execute([
                ':nombre_ruta'  => $ruta['nombre_ruta'],
                ':fecha'        => $ruta['fecha'],
                ':hora_inicio'  => $ruta['hora_inicio'],
                ':hora_fin'     => $ruta['hora_fin'],
                ':zona'         => $ruta['zona'],
                ':vehiculo_id'  => $ruta['vehiculo_id'],
                ':conductor_id' => $ruta['conductor_id']
            ]);
            $ruta_id = (int)$stmt->fetch(\PDO::FETCH_ASSOC)['ruta_id'];
            $stmt->closeCursor();

            //2) cada parada, en estado Pendiente
            $stmt = $con->prepare("CALL sp_agregar_parada(:ruta_id, :cliente_id, :orden_id, :orden_visita, :tipo_parada, :hora_estimada)");
            foreach($ruta['paradas'] as $parada){
                $stmt->execute([
                    ':ruta_id'       => $ruta_id,
                    ':cliente_id'    => $parada['cliente_id'],
                    ':orden_id'      => $parada['orden_id'],
                    ':orden_visita'  => $parada['orden_visita'],
                    ':tipo_parada'   => $parada['tipo_parada'],
                    ':hora_estimada' => $parada['hora_estimada']
                ]);
                $stmt->closeCursor();
            }

            $con->commit(); //todo salio bien: guardamos
            $res = responseHTTP::status201('La ruta fue planificada y asignada al conductor!');
            $res['data'] = ['ruta_id' => $ruta_id];
            return $res;
        }catch(\PDOException $e){
            if($con->inTransaction()){
                $con->rollBack(); //algo fallo: deshacemos todo
            }
            return self::errorBD($e, 'post');
        }
    }
}
