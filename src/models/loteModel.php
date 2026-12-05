<?php
//MODULO 3: Lotes de lavado y control de produccion (CU09, CU10, CU11)
//Modelo: se comunica con la BD usando procedimientos almacenados
namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class loteModel extends connectionDB{
    //atributos segun las tablas lotes_lavado, detalle_lote_ordenes y etapas_produccion
    private static $lote_id;
    private static $orden_id;
    private static $peso_kg;
    private static $consumo_agua_litros;
    private static $consumo_energia_kwh;
    private static $costo_insumos;
    private static $tarifa_agua;
    private static $tarifa_energia;
    private static $etapa_id;
    private static $nombre_etapa;
    private static $estado;
    private static $es_reproceso;
    private static $motivo_reproceso;

    //constructor: guarda solo lo que venga en el array
    public function __construct(array $data){
        self::$lote_id = $data['lote_id'] ?? null;
        self::$orden_id = $data['orden_id'] ?? null;
        self::$peso_kg = $data['peso_kg'] ?? null;
        self::$consumo_agua_litros = $data['consumo_agua_litros'] ?? null;
        self::$consumo_energia_kwh = $data['consumo_energia_kwh'] ?? null;
        self::$costo_insumos = $data['costo_insumos'] ?? null;
        self::$tarifa_agua = $data['tarifa_agua'] ?? null;
        self::$tarifa_energia = $data['tarifa_energia'] ?? null;
        self::$etapa_id = $data['etapa_id'] ?? null;
        self::$nombre_etapa = isset($data['nombre_etapa']) ? trim($data['nombre_etapa']) : null;
        self::$estado = $data['estado'] ?? null;
        self::$es_reproceso = (int)($data['es_reproceso'] ?? 0);
        //si no es reproceso no se guarda motivo
        $motivo = isset($data['motivo_reproceso']) ? trim($data['motivo_reproceso']) : '';
        self::$motivo_reproceso = $motivo === '' ? null : $motivo;
    }
    //metodos gets
    final public static function getLoteId(){return self::$lote_id;}
    final public static function getOrdenId(){return self::$orden_id;}
    final public static function getPesoKg(){return self::$peso_kg;}
    final public static function getConsumoAgua(){return self::$consumo_agua_litros;}
    final public static function getConsumoEnergia(){return self::$consumo_energia_kwh;}
    final public static function getCostoInsumos(){return self::$costo_insumos;}
    final public static function getTarifaAgua(){return self::$tarifa_agua;}
    final public static function getTarifaEnergia(){return self::$tarifa_energia;}
    final public static function getEtapaId(){return self::$etapa_id;}
    final public static function getNombreEtapa(){return self::$nombre_etapa;}
    final public static function getEstado(){return self::$estado;}
    final public static function getEsReproceso(){return self::$es_reproceso;}
    final public static function getMotivoReproceso(){return self::$motivo_reproceso;}
    //metodos set
    final public static function setLoteId($lote_id){self::$lote_id = $lote_id;}
    final public static function setEtapaId($etapa_id){self::$etapa_id = $etapa_id;}
    final public static function setEstado($estado){self::$estado = $estado;}

    //agrega al mensaje si con esta etapa se terminaron las ordenes del lote (lo decide sp_cerrar_lote_si_termino)
    private static function mensajeCierre(string $mensaje, $fila){
        $n = (int)($fila['ordenes_terminadas'] ?? 0);
        if($n > 0){
            $mensaje .= ' Se completo la ultima etapa: '.$n.' orden(es) del lote paso(aron) a Terminada.';
        }
        return $mensaje;
    }

    //listar todos los lotes
    final public static function getAll(){
        $lotes = sql::consultar('CALL sp_listar_lotes()');
        $res = responseHTTP::status200(count($lotes) > 0 ? 'Consulta de lotes exitosa' : 'No hay lotes registrados');
        $res['data'] = $lotes;
        return $res;
    }

    //un lote con sus ordenes asignadas y sus etapas
    final public static function getById($id){
        $lote = sql::consultar('CALL sp_consultar_lote(:id)', [':id' => $id]);
        if(count($lote) == 0){
            return responseHTTP::status404('El lote no existe');
        }
        $res = responseHTTP::status200('Lote encontrado');
        $res['data'] = $lote[0];
        $res['data']['ordenes'] = sql::consultar('CALL sp_listar_ordenes_lote(:id)', [':id' => $id]);
        $res['data']['etapas'] = sql::consultar('CALL sp_listar_etapas_lote(:id)', [':id' => $id]);
        return $res;
    }

    //CU09: asignar una orden de trabajo a un lote
    final public static function asignarOrden(){
        //revisamos que el lote y la orden existan antes de guardar
        if(!sql::verificarRegistro('SELECT lote_id FROM lotes_lavado WHERE lote_id = :id', ':id', self::getLoteId())){
            return responseHTTP::status400('El lote indicado no existe.');
        }else if(!sql::verificarRegistro('SELECT orden_id FROM ordenes_trabajo WHERE orden_id = :id', ':id', self::getOrdenId())){
            return responseHTTP::status400('La orden de trabajo indicada no existe.');
        }else if(sql::existeRegistro('SELECT detalle_lote_id FROM detalle_lote_ordenes WHERE lote_id = :l AND orden_id = :o',
                 [':l' => self::getLoteId(), ':o' => self::getOrdenId()])){
            return responseHTTP::status400('Esa orden ya se encuentra asignada a este lote.');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_asignar_orden_lote(:lote_id, :orden_id, :peso_kg)");
            $stmt->execute([
                ':lote_id' => self::getLoteId(),
                ':orden_id' => self::getOrdenId(),
                ':peso_kg' => self::getPesoKg()
            ]);
            $res = responseHTTP::status201('Orden asignada al lote correctamente.');
            $res['data'] = $stmt->fetch(); //id del detalle generado
            return $res;
        } catch (\PDOException $e) {
            error_log('loteModel::asignarOrden -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //CU10: registrar consumo del ciclo; el costo total lo calcula el procedimiento
    final public static function registrarConsumo(){
        if(!sql::verificarRegistro('SELECT lote_id FROM lotes_lavado WHERE lote_id = :id', ':id', self::getLoteId())){
            return responseHTTP::status400('El lote indicado no existe.');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_registrar_consumo_lote(:lote_id, :agua, :energia, :insumos, :tarifa_agua, :tarifa_energia)");
            $stmt->execute([
                ':lote_id' => self::getLoteId(),
                ':agua' => self::getConsumoAgua(),
                ':energia' => self::getConsumoEnergia(),
                ':insumos' => self::getCostoInsumos(),
                ':tarifa_agua' => self::getTarifaAgua(),
                ':tarifa_energia' => self::getTarifaEnergia()
            ]);
            $res = responseHTTP::status200('Consumo y costo del lote registrados correctamente.');
            $res['data'] = $stmt->fetch(); //lote_id y costo_total calculado
            return $res;
        } catch (\PDOException $e) {
            error_log('loteModel::registrarConsumo -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //CU11: registrar una etapa de produccion o un reproceso
    final public static function registrarEtapa(){
        if(!sql::verificarRegistro('SELECT lote_id FROM lotes_lavado WHERE lote_id = :id', ':id', self::getLoteId())){
            return responseHTTP::status400('El lote indicado no existe.');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_registrar_etapa(:lote_id, :nombre, :estado, :reproceso, :motivo)");
            $stmt->execute([
                ':lote_id' => self::getLoteId(),
                ':nombre' => self::getNombreEtapa(),
                ':estado' => self::getEstado(),
                ':reproceso' => self::getEsReproceso(),
                ':motivo' => self::getEsReproceso() == 1 ? self::getMotivoReproceso() : null
            ]);
            $fila = $stmt->fetch(); //id de la etapa y ordenes terminadas
            $mensaje = self::getEsReproceso() == 1 ? 'Reproceso registrado en el lote correctamente.' : 'Etapa de produccion registrada correctamente.';
            $res = responseHTTP::status201(self::mensajeCierre($mensaje, $fila));
            $res['data'] = $fila;
            return $res;
        } catch (\PDOException $e) {
            error_log('loteModel::registrarEtapa -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //editar todos los datos de una etapa
    final public static function editarEtapa(){
        if(!sql::verificarRegistro('CALL sp_consultar_etapa(:id)', ':id', self::getEtapaId())){
            return responseHTTP::status404('No se encontro la etapa indicada.');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_editar_etapa(:id, :nombre, :estado, :reproceso, :motivo)");
            $stmt->execute([
                ':id' => self::getEtapaId(),
                ':nombre' => self::getNombreEtapa(),
                ':estado' => self::getEstado(),
                ':reproceso' => self::getEsReproceso(),
                ':motivo' => self::getEsReproceso() == 1 ? self::getMotivoReproceso() : null
            ]);
            $res = responseHTTP::status200(self::mensajeCierre('Etapa de produccion editada correctamente.', $stmt->fetch()));
            return $res;
        } catch (\PDOException $e) {
            error_log('loteModel::editarEtapa -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //cambiar solo el estado de una etapa (si trae motivo tambien lo guarda)
    final public static function actualizarEstadoEtapa(){
        if(!sql::verificarRegistro('CALL sp_consultar_etapa(:id)', ':id', self::getEtapaId())){
            return responseHTTP::status404('No se encontro la etapa indicada.');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_actualizar_estado_etapa(:id, :estado, :motivo)");
            $stmt->execute([
                ':id' => self::getEtapaId(),
                ':estado' => self::getEstado(),
                ':motivo' => self::getMotivoReproceso()
            ]);
            $res = responseHTTP::status200(self::mensajeCierre('Estado de la etapa actualizado correctamente.', $stmt->fetch()));
            return $res;
        } catch (\PDOException $e) {
            error_log('loteModel::actualizarEstadoEtapa -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //eliminar una etapa (borrado logico: activo = 0)
    final public static function eliminarEtapa(){
        if(!sql::verificarRegistro('CALL sp_consultar_etapa(:id)', ':id', self::getEtapaId())){
            return responseHTTP::status404('No se encontro la etapa para eliminar.');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_eliminar_etapa(:id)");
            $stmt->execute([':id' => self::getEtapaId()]);
            $res = responseHTTP::status200(self::mensajeCierre('Etapa de produccion eliminada correctamente.', $stmt->fetch()));
            return $res;
        } catch (\PDOException $e) {
            error_log('loteModel::eliminarEtapa -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
