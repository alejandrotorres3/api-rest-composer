<?php
//MODULO 2: Recoleccion, Boleta Digital y Firma (CU05, CU06, CU07, CU08)
//Modelo: toda la comunicacion con la BD se hace con procedimientos almacenados
namespace App\models;

use App\db\connectionDB;
use App\config\responseHTTP;
use PDO;

class recoleccionModel extends connectionDB{

    /*Convierte un error de la BD en respuesta HTTP.
      Los SP lanzan SIGNAL SQLSTATE '45000' con un mensaje de negocio -> 400 con ese mensaje.
      Cualquier otro error se registra en src/logs/php-error.log -> 500*/
    private static function errorBD(\PDOException $e, string $origen){
        if(isset($e->errorInfo[0]) && $e->errorInfo[0] === '45000'){
            return responseHTTP::status400($e->errorInfo[2]);
        }
        error_log($origen.' -> '.$e);
        return responseHTTP::status500();
    }

    //respuesta 200/201 con datos
    private static function ok(string $mensaje, $data, bool $creado = false){
        $res = $creado ? responseHTTP::status201($mensaje) : responseHTTP::status200($mensaje);
        $res['data'] = $data;
        return $res;
    }

    //ejecuta un SP y devuelve todas las filas
    private static function consultar(string $sql, array $params = []){
        $con = self::getConnection();
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $stmt->closeCursor();
        return $rows;
    }

    //ejecuta un SP que no devuelve filas
    private static function ejecutar(string $sql, array $params = []){
        $con = self::getConnection();
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        $stmt->closeCursor();
    }

    /*-----------------------------------------------------------------
      Catalogos para la pantalla P05
    -----------------------------------------------------------------*/
    final public static function listarPrendas(){
        try{
            return self::ok('Tipos de prenda activos', self::consultar('CALL sp_listar_tipos_prenda_activos()'));
        }catch(\PDOException $e){
            return self::errorBD($e, 'recoleccionModel::listarPrendas');
        }
    }

    final public static function paradasConductor(int $conductor_id, string $fecha){
        try{
            $rows = self::consultar('CALL sp_paradas_recoleccion_conductor(:conductor, :fecha)',
                [':conductor' => $conductor_id, ':fecha' => $fecha]);
            return self::ok('Paradas de recoleccion del '.$fecha, $rows);
        }catch(\PDOException $e){
            return self::errorBD($e, 'recoleccionModel::paradasConductor');
        }
    }

    /*-----------------------------------------------------------------
      Consultas de boletas
    -----------------------------------------------------------------*/

    //encabezado de la boleta (o null si no existe) - se usa tambien para validar permisos
    final public static function encabezado(int $id){
        try{
            $rows = self::consultar('CALL sp_consultar_boleta_recoleccion(:id)', [':id' => $id]);
            return $rows[0] ?? null;
        }catch(\PDOException $e){
            error_log('recoleccionModel::encabezado -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    final public static function detalle(int $id){
        return self::consultar('CALL sp_consultar_detalle_recoleccion(:id)', [':id' => $id]);
    }

    //firma como data URI (para mostrarla en P06 o en la impresion)
    final public static function firma(int $id){
        $rows = self::consultar('CALL sp_obtener_firma_boleta(:id)', [':id' => $id]);
        $bin = $rows[0]['firma_cliente'] ?? null;
        if(empty($bin)){ return null; }
        $mime = (substr($bin, 0, 3) === "\xFF\xD8\xFF") ? 'image/jpeg' : 'image/png';
        return 'data:'.$mime.';base64,'.base64_encode($bin);
    }

    //boleta completa: encabezado + detalle (+ firma)
    final public static function obtener(int $id, ?array $encabezado = null){
        try{
            $boleta = $encabezado ?? self::encabezado($id);
            if(!$boleta){ return responseHTTP::status404('La boleta no existe'); }
            $boleta['numero'] = self::numeroBoleta($boleta['boleta_rec_id'], $boleta['fecha_hora']);
            $boleta['detalle'] = self::detalle($id);
            $boleta['firma'] = self::firma($id);
            return self::ok('Boleta de recoleccion', $boleta);
        }catch(\PDOException $e){
            return self::errorBD($e, 'recoleccionModel::obtener');
        }
    }

    final public static function listar(?string $estado, ?int $cliente_id, ?int $conductor_id, ?string $fecha){
        try{
            $rows = self::consultar('CALL sp_listar_boletas_recoleccion(:estado, :cliente, :conductor, :fecha)', [
                ':estado' => $estado, ':cliente' => $cliente_id, ':conductor' => $conductor_id, ':fecha' => $fecha
            ]);
            foreach($rows as &$r){ $r['numero'] = self::numeroBoleta($r['boleta_rec_id'], $r['fecha_hora']); }
            return self::ok('Boletas de recoleccion', $rows);
        }catch(\PDOException $e){
            return self::errorBD($e, 'recoleccionModel::listar');
        }
    }

    /*-----------------------------------------------------------------
      CU05 + CU06: registrar recoleccion y emitir boleta pendiente de firma
      Encabezado + detalle en una sola transaccion
    -----------------------------------------------------------------*/
    final public static function registrar(int $cliente_id, ?int $parada_id, int $conductor_id, ?string $observaciones, array $detalle){
        $con = self::getConnection();
        try{
            $con->beginTransaction();
            $id = self::insertarBoleta($con, $cliente_id, $parada_id, $conductor_id, $observaciones, $detalle);
            $con->commit();
            $res = self::obtener($id);
            $res['message'] = 'Recoleccion registrada. Boleta emitida, pendiente de firma del cliente.';
            http_response_code(201);
            return $res;
        }catch(\PDOException $e){
            if($con->inTransaction()){ $con->rollBack(); }
            return self::errorBD($e, 'recoleccionModel::registrar');
        }
    }

    private static function insertarBoleta(PDO $con, int $cliente_id, ?int $parada_id, int $conductor_id, ?string $observaciones, array $detalle){
        $stmt = $con->prepare('CALL sp_registrar_recoleccion(:cliente, :parada, :conductor, :obs)');
        $stmt->bindValue(':cliente', $cliente_id, PDO::PARAM_INT);
        $stmt->bindValue(':parada', $parada_id, $parada_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':conductor', $conductor_id, PDO::PARAM_INT);
        $stmt->bindValue(':obs', $observaciones, $observaciones === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();
        $id = (int)$stmt->fetch()['boleta_rec_id'];
        $stmt->closeCursor();

        $det = $con->prepare('CALL sp_agregar_detalle_recoleccion(:boleta, :prenda, :cantidad, :peso)');
        foreach($detalle as $linea){
            $det->execute([
                ':boleta' => $id,
                ':prenda' => (int)$linea['tipo_prenda_id'],
                ':cantidad' => (int)$linea['cantidad'],
                ':peso' => $linea['peso_kg']
            ]);
            $det->closeCursor();
        }
        return $id;
    }

    /*-----------------------------------------------------------------
      CU07: firma del cliente -> boleta Firmada + orden de trabajo
    -----------------------------------------------------------------*/
    final public static function firmar(array $boleta, string $firmaBinaria, string $nombreFirmante, int $usuario_id){
        //hash verificador (Formato de impresion 1): integra los datos de la boleta y la firma
        $hash = hash('sha256', implode('|', [
            $boleta['boleta_rec_id'], $boleta['cliente_id'], $boleta['total_piezas'],
            $boleta['peso_total_kg'], $nombreFirmante, base64_encode($firmaBinaria)
        ]));
        $con = self::getConnection();
        try{
            $con->beginTransaction();
            $stmt = $con->prepare('CALL sp_confirmar_firma_y_crear_orden(:id, :firma, :nombre, :hash, :usuario)');
            $stmt->bindValue(':id', (int)$boleta['boleta_rec_id'], PDO::PARAM_INT);
            $stmt->bindValue(':firma', $firmaBinaria, PDO::PARAM_LOB);
            $stmt->bindValue(':nombre', $nombreFirmante, PDO::PARAM_STR);
            $stmt->bindValue(':hash', $hash, PDO::PARAM_STR);
            $stmt->bindValue(':usuario', $usuario_id, PDO::PARAM_INT);
            $stmt->execute();
            $orden_id = (int)$stmt->fetch()['orden_id'];
            $stmt->closeCursor();
            $con->commit();
            return self::ok('Firma confirmada. Se creo la orden de trabajo #'.$orden_id, [
                'boleta_rec_id' => (int)$boleta['boleta_rec_id'],
                'estado' => 'Firmada',
                'orden_id' => $orden_id,
                'firma_hash' => $hash
            ]);
        }catch(\PDOException $e){
            if($con->inTransaction()){ $con->rollBack(); }
            return self::errorBD($e, 'recoleccionModel::firmar');
        }
    }

    /*-----------------------------------------------------------------
      CU07 flujo alterno 2a: el cliente no esta de acuerdo -> se anula la
      boleta pendiente y se emite una nueva con el conteo corregido
    -----------------------------------------------------------------*/
    final public static function corregir(array $boleta, array $detalle, ?string $observaciones, int $usuario_id){
        $con = self::getConnection();
        try{
            $con->beginTransaction();
            $an = $con->prepare('CALL sp_anular_boleta_recoleccion(:id, :usuario, :motivo)');
            $an->execute([':id' => $boleta['boleta_rec_id'], ':usuario' => $usuario_id, ':motivo' => 'Correccion de conteo']);
            $an->closeCursor();
            $nuevo = self::insertarBoleta($con, (int)$boleta['cliente_id'],
                $boleta['parada_id'] !== null ? (int)$boleta['parada_id'] : null,
                (int)$boleta['conductor_id'], $observaciones ?? $boleta['observaciones'], $detalle);
            $con->commit();
            $res = self::obtener($nuevo);
            $res['message'] = 'Boleta '.$boleta['boleta_rec_id'].' anulada. Se emitio la nueva boleta '.$nuevo.' pendiente de firma.';
            http_response_code(201);
            return $res;
        }catch(\PDOException $e){
            if($con->inTransaction()){ $con->rollBack(); }
            return self::errorBD($e, 'recoleccionModel::corregir');
        }
    }

    final public static function anular(int $id, int $usuario_id, string $motivo){
        try{
            self::ejecutar('CALL sp_anular_boleta_recoleccion(:id, :usuario, :motivo)',
                [':id' => $id, ':usuario' => $usuario_id, ':motivo' => $motivo]);
            return self::ok('Boleta anulada', ['boleta_rec_id' => $id, 'estado' => 'Anulada']);
        }catch(\PDOException $e){
            return self::errorBD($e, 'recoleccionModel::anular');
        }
    }

    /*CU06 flujo alterno 3a: el cliente se niega a firmar -> la boleta sigue
      Pendiente de firma y queda el aviso en bitacora para el supervisor*/
    final public static function registrarRechazo(int $id, int $usuario_id, string $motivo){
        try{
            self::ejecutar('CALL sp_registrar_bitacora(:usuario, :accion, :tabla)', [
                ':usuario' => $usuario_id,
                ':accion' => mb_substr('Cliente se nego a firmar boleta '.$id.': '.$motivo, 0, 100),
                ':tabla' => 'boletas_recoleccion'
            ]);
            return self::ok('Se notifico al supervisor. La boleta sigue Pendiente de firma y no se crea la orden de trabajo.',
                ['boleta_rec_id' => $id, 'estado' => 'Pendiente de firma']);
        }catch(\PDOException $e){
            return self::errorBD($e, 'recoleccionModel::registrarRechazo');
        }
    }

    //numero visible de la boleta, igual al formato de impresion: BOL-2026-0892
    final public static function numeroBoleta($id, $fecha){
        return 'BOL-'.date('Y', strtotime($fecha)).'-'.str_pad((string)$id, 4, '0', STR_PAD_LEFT);
    }
}
