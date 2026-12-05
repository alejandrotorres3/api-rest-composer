<?php
//MODULO 5: portal del cliente (CU17)
namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class portalModel extends connectionDB{

    //facturas del cliente en el periodo, con un resumen de lo facturado, pagado y pendiente
    final public static function getFacturas(int $clienteId, string $inicio, string $fin){
        $facturas = sql::consultar('CALL sp_portal_facturas(:cliente, :inicio, :fin)',
                    [':cliente' => $clienteId, ':inicio' => $inicio, ':fin' => $fin]);

        //sumamos los totales para el resumen (Emitida y Vencida cuentan como saldo pendiente)
        $facturado = 0; $pagado = 0; $pendiente = 0;
        foreach($facturas as $f){
            $facturado += $f['total'];
            if($f['estado'] == 'Pagada'){ $pagado += $f['total']; }
            else { $pendiente += $f['total']; }
        }

        //flujo alterno 4a: si no hay facturas en el periodo, mensaje informativo
        $mensaje = count($facturas) > 0 ? 'Facturas encontradas' : 'No hay facturas en el periodo seleccionado.';
        $res = responseHTTP::status200($mensaje);
        $res['data'] = [
            'resumen' => [
                'facturas' => count($facturas),
                'total_facturado' => round($facturado, 2),
                'total_pagado' => round($pagado, 2),
                'saldo_pendiente' => round($pendiente, 2)
            ],
            'facturas' => $facturas
        ];
        return $res;
    }

    //una factura del cliente con su detalle de servicios y los reclamos que se descontaron
    final public static function getFactura(int $clienteId, $facturaId){
        //el procedimiento solo la devuelve si la factura es de ese cliente
        $factura = sql::consultar('CALL sp_portal_factura(:cliente, :factura)', [':cliente' => $clienteId, ':factura' => $facturaId]);
        if(count($factura) == 0){
            return responseHTTP::status404('La factura no existe o no es suya.');
        }
        $res = responseHTTP::status200('Detalle de la factura');
        $res['data'] = $factura[0];
        $res['data']['detalle'] = sql::consultar('CALL sp_portal_detalle_factura(:id)', [':id' => $facturaId]);
        $res['data']['reclamos'] = sql::consultar('CALL sp_portal_reclamos_factura(:id)', [':id' => $facturaId]);
        return $res;
    }
}
