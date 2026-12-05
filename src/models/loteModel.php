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
    /*-------------------- P07 registro de ciclos y P08 control de produccion --------------------*/

    //error de la BD -> los SIGNAL '45000' de los procedimientos son errores de negocio (400)
    private static function errorBD(\PDOException $e, string $origen){
        if(isset($e->errorInfo[0]) && $e->errorInfo[0] === '45000'){
            return responseHTTP::status400($e->errorInfo[2]);
        }
        error_log($origen.' -> '.$e);
        die(json_encode(responseHTTP::status500()));
    }

    //maquinas con su estado y horas de uso
    final public static function getMaquinas(){
        $res = responseHTTP::status200('Lista de maquinas');
        $res['data'] = sql::consultar('CALL sp_listar_maquinas()');
        return $res;
    }

    //ordenes que todavia no se han lavado
    final public static function getOrdenesPendientes(){
        $ordenes = sql::consultar('CALL sp_listar_ordenes_pendientes()');
        $res = responseHTTP::status200(count($ordenes) > 0 ? 'Ordenes pendientes' : 'No hay ordenes pendientes');
        $res['data'] = $ordenes;
        return $res;
    }

    //lotes con orden, maquina, peso, consumos y costo
    final public static function getCiclos(){
        $res = responseHTTP::status200('Lista de lotes');
        $res['data'] = sql::consultar('CALL sp_listar_ciclos()');
        return $res;
    }

    //datos para P08: ordenes en proceso con su lote y las etapas iniciadas
    final public static function getControl(){
        $res = responseHTTP::status200('Control de produccion');
        $res['data'] = [
            'ordenes' => sql::consultar('CALL sp_listar_ordenes_en_proceso()'),
            'etapas' => sql::consultar('CALL sp_listar_etapas_control()'),
            'operadores' => sql::consultar('CALL sp_listar_operadores_planta()') //usuarios rol 3
        ];
        return $res;
    }

    //P07: registra el ciclo (crea el lote, asigna la orden y calcula el costo)
    final public static function registrarCiclo(array $d){
        //la orden tiene que estar Pendiente y sin lote
        if(!sql::verificarRegistro("SELECT orden_id FROM ordenes_trabajo WHERE orden_id = :id AND estado = 'Pendiente'", ':id', $d['orden_id'])){
            return responseHTTP::status400('La orden no existe o ya no esta Pendiente.');
        }else if(sql::verificarRegistro('SELECT orden_id FROM detalle_lote_ordenes WHERE orden_id = :id', ':id', $d['orden_id'])){
            return responseHTTP::status400('Esa orden ya esta asignada a un lote.');
        }
        //la maquina tiene que estar disponible y aguantar el peso
        $maquina = sql::consultar('SELECT estado, capacidad_kg FROM maquinas WHERE maquina_id = :id', [':id' => $d['maquina_id']]);
        if(count($maquina) == 0){
            return responseHTTP::status400('La maquina no existe.');
        }else if($maquina[0]['estado'] != 'disponible'){
            return responseHTTP::status400('La maquina no esta disponible (estado: '.$maquina[0]['estado'].').');
        }else if($d['peso_kg'] > $maquina[0]['capacidad_kg']){
            return responseHTTP::status400('El peso del lote ('.$d['peso_kg'].' kg) supera la capacidad de la maquina ('.$maquina[0]['capacidad_kg'].' kg).');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_registrar_ciclo(:orden, :maquina, :programa, :peso, :duracion, :agua, :energia, :q_cant, :q_unidad, :q_costo)");
            $stmt->execute([
                ':orden' => $d['orden_id'],
                ':maquina' => $d['maquina_id'],
                ':programa' => trim($d['programa']),
                ':peso' => $d['peso_kg'],
                ':duracion' => $d['duracion_min'],
                ':agua' => $d['consumo_agua_litros'],
                ':energia' => $d['consumo_energia_kwh'],
                ':q_cant' => $d['quimicos_cantidad'],
                ':q_unidad' => $d['quimicos_unidad'],
                ':q_costo' => $d['costo_quimicos']
            ]);
            $fila = $stmt->fetch();
            $mensaje = 'Ciclo registrado en el lote '.$fila['codigo_lote'].'. Costo total: L '.$fila['costo_total'].'.';
            //regla 4: aviso si la maquina paso a mantenimiento
            if(!empty($fila['mantenimiento_id'])){
                $mensaje .= ' La maquina llego a su limite de horas y paso a mantenimiento (mantenimiento #'.$fila['mantenimiento_id'].').';
            }
            $res = responseHTTP::status201($mensaje);
            $res['data'] = $fila;
            return $res;
        } catch (\PDOException $e) {
            return self::errorBD($e, 'loteModel::registrarCiclo');
        }
    }

    //P08: inicia una etapa (el orden y las reglas las revisa sp_iniciar_etapa)
    final public static function iniciarEtapa(int $loteId, string $etapa, int $operadorId){
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_iniciar_etapa(:lote, :etapa, :operador)");
            $stmt->execute([':lote' => $loteId, ':etapa' => $etapa, ':operador' => $operadorId]);
            $res = responseHTTP::status201('Etapa '.$etapa.' iniciada.');
            $res['data'] = $stmt->fetch();
            return $res;
        } catch (\PDOException $e) {
            return self::errorBD($e, 'loteModel::iniciarEtapa');
        }
    }

    //P08: finaliza una etapa; si es Empaque las ordenes del lote quedan Terminadas
    final public static function finalizarEtapa(int $etapaId){
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_finalizar_etapa(:id)");
            $stmt->execute([':id' => $etapaId]);
            $fila = $stmt->fetch();
            $mensaje = 'Etapa '.$fila['etapa'].' finalizada.';
            if((int)$fila['ordenes_terminadas'] > 0){
                $mensaje .= ' Se termino el empaque: '.$fila['ordenes_terminadas'].' orden(es) paso(aron) a Terminada.';
            }
            $res = responseHTTP::status200($mensaje);
            $res['data'] = $fila;
            return $res;
        } catch (\PDOException $e) {
            return self::errorBD($e, 'loteModel::finalizarEtapa');
        }
    }
}
