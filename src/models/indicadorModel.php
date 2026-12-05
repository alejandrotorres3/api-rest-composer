<?php
//MODULO 5: dashboard de KPIs (CU18)
//Los calculos se hacen en los procedimientos sp_kpi_tarjetas y sp_kpi_clientes
namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class indicadorModel extends connectionDB{

    //los 4 numeros rapidos del menu P02 (solo lectura)
    final public static function getMenu(){
        $res = responseHTTP::status200('Indicadores del menu');
        $res['data'] = sql::consultar('CALL sp_indicadores_menu()')[0];
        return $res;
    }

    //tarjetas (productividad y consumos por kg) y tabla comparativa por cliente
    final public static function getIndicadores($clienteId, string $inicio, string $fin){
        //si mandan un cliente, revisamos que exista y este activo
        if($clienteId !== null && !sql::verificarRegistro('SELECT cliente_id FROM clientes WHERE cliente_id = :id AND activo = 1', ':id', $clienteId)){
            return responseHTTP::status400('El cliente no existe o esta inactivo');
        }
        $params = [':cliente' => $clienteId, ':inicio' => $inicio, ':fin' => $fin];
        $tarjetas = sql::consultar('CALL sp_kpi_tarjetas(:cliente, :inicio, :fin)', $params);
        $clientes = sql::consultar('CALL sp_kpi_clientes(:cliente, :inicio, :fin)', $params);

        //flujo alterno 3a: si no hubo lotes ni entregas, los indicadores salen en cero y se avisa
        $hayDatos = $tarjetas[0]['lotes'] > 0 || array_sum(array_column($clientes, 'entregas')) > 0;
        $mensaje = $hayDatos ? 'Indicadores calculados' : 'No hay datos en el periodo seleccionado, los indicadores salen en cero.';

        $res = responseHTTP::status200($mensaje);
        $res['data'] = [
            'tarjetas' => $tarjetas[0],
            'clientes' => $clientes
        ];
        return $res;
    }
}
