<?php
//MODULO 5: facturacion mensual automatica (CU16, pantalla P11)
namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class facturacionModel extends connectionDB{

    //lo que hay para facturar a un cliente en un mes
    final public static function getPendientes(int $cliente, int $mes, int $anio){
        if(!sql::verificarRegistro('SELECT cliente_id FROM clientes WHERE cliente_id = :id AND activo = 1', ':id', $cliente)){
            return responseHTTP::status400('El cliente no existe o esta inactivo');
        }
        $p = sql::consultar('CALL sp_facturacion_pendientes(:cliente, :mes, :anio)', [':cliente' => $cliente, ':mes' => $mes, ':anio' => $anio])[0];

        //armamos los avisos para la pantalla
        $avisos = [];
        if($p['factura_existente']){ $avisos[] = 'El cliente ya tiene la factura #'.$p['factura_existente'].' de ese mes.'; }
        if(!$p['contrato_id']){ $avisos[] = 'El cliente no tiene un contrato activo.'; }
        if($p['conciliaciones_pendientes'] > 0){ $avisos[] = 'Hay '.$p['conciliaciones_pendientes'].' entrega(s) del mes sin conciliar.'; }
        if($p['entregas_por_facturar'] == 0 && !$p['factura_existente']){ $avisos[] = 'No hay entregas firmadas por facturar en ese mes.'; }

        $res = responseHTTP::status200(count($avisos) > 0 ? implode(' ', $avisos) : 'Todo listo para generar la factura.');
        $p['avisos'] = $avisos;
        $res['data'] = $p;
        return $res;
    }

    //genera la factura del mes con su detalle automatico
    final public static function generar(int $cliente, int $mes, int $anio){
        if(!sql::verificarRegistro('SELECT cliente_id FROM clientes WHERE cliente_id = :id AND activo = 1', ':id', $cliente)){
            return responseHTTP::status400('El cliente no existe o esta inactivo');
        }
        $p = sql::consultar('CALL sp_facturacion_pendientes(:cliente, :mes, :anio)', [':cliente' => $cliente, ':mes' => $mes, ':anio' => $anio])[0];

        //cada cliente se factura una sola vez por mes
        if($p['factura_existente']){
            return responseHTTP::status400('Ya existe la factura #'.$p['factura_existente'].' para ese cliente en ese mes');
        }else if(!$p['contrato_id']){
            return responseHTTP::status400('El cliente no tiene un contrato activo');
        }else if($p['entregas_por_facturar'] == 0){
            return responseHTTP::status400('No hay entregas firmadas por facturar en ese mes');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_generar_factura(:cliente, :contrato, :mes, :anio, :fecha)");
            $stmt->execute([
                ':cliente' => $cliente,
                ':contrato' => $p['contrato_id'],
                ':mes' => $mes,
                ':anio' => $anio,
                ':fecha' => date('Y-m-d') //se emite hoy
            ]);
            $facturaId = $stmt->fetch()['factura_id'];
            $stmt->closeCursor();
        } catch (\PDOException $e) {
            error_log('facturacionModel::generar -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }

        //devolvemos la factura completa para mostrarla en P11
        $mensaje = 'Se genero la factura #'.$facturaId.' exitosamente!';
        if($p['conciliaciones_pendientes'] > 0){
            $mensaje .= ' Ojo: habia '.$p['conciliaciones_pendientes'].' entrega(s) sin conciliar.';
        }
        $res = responseHTTP::status201($mensaje);
        $res['data'] = sql::consultar('CALL sp_consultar_factura(:id)', [':id' => $facturaId])[0];
        $res['data']['detalle'] = sql::consultar('CALL sp_portal_detalle_factura(:id)', [':id' => $facturaId]);
        $res['data']['reclamos'] = sql::consultar('CALL sp_portal_reclamos_factura(:id)', [':id' => $facturaId]);
        return $res;
    }

    //datos para el Formato de impresion 3 (lo usan P11 y P13). null si no existe o esta anulada
    final public static function impresion(int $facturaId){
        $f = sql::consultar('CALL sp_factura_imprimir(:id)', [':id' => $facturaId]);
        if(count($f) == 0){ return null; }
        return [
            'factura' => $f[0],
            'detalle' => sql::consultar('CALL sp_portal_detalle_factura(:id)', [':id' => $facturaId]),
            'reclamos' => sql::consultar('CALL sp_portal_reclamos_factura(:id)', [':id' => $facturaId])
        ];
    }

    //manda la factura en HTML lista para imprimir
    final public static function mostrarImpresion(array $datos){
        $factura = $datos['factura'];
        $detalle = $datos['detalle'];
        $reclamos = $datos['reclamos'];
        header('Content-Type: text/html; charset=utf-8');
        http_response_code(200);
        require dirname(__DIR__).'/views/factura.php';
        exit;
    }
}
