<?php
//PROPOSITO: cargar las rutas (recursos) de la API de forma dinamica
use App\config\errorlogs;
use App\config\responseHTTP;
require dirname(__DIR__).'/vendor/autoload.php'; //cargamos las librerias de composer y el autoload de App\
header('Content-Type: application/json; charset=utf-8'); //todas las respuestas son JSON (la impresion de boletas lo cambia a HTML)
errorlogs::activa_error_logs(); //activamos el registro de errores en src/logs/php-error.log

//validamos que la variable route exista (la crea el .htaccess con la URL amigable)
if(isset($_GET['route'])){
    $url = explode('/',$_GET['route']); //separamos la ruta, ej: user/ -> ['user','']
    // lista de rutas permitidas, ordenadas por modulo
    $lista = [
        'auth', 'user', 'cliente', 'contrato', 'tarifa_prenda', 'tipo_prenda',  //Modulo 1: seguridad y datos maestros
        'recoleccion',                                                          //Modulo 2: recoleccion y boleta
        'lote',                                                                 //Modulo 3: lotes y produccion
        'vehiculo', 'conductor', 'ruta', 'parada', 'entrega', 'conciliacion',   //Modulo 4: rutas y entregas
        'reclamo', 'factura', 'detalle_factura',                                //Modulo 5: reclamos y facturacion
        'portal', 'indicadores', 'facturacion',                                 //Modulo 5: portal (CU17), KPIs (CU18) y factura automatica (P11)
        'mantenimiento'                                                         //Modulo 5: mantenimientos de maquinas (regla 4)
    ];
    $file = dirname(__DIR__).'/src/routes/'.$url[0].'.php'; //archivo del recurso en src/routes

    //validamos que la ruta este permitida
    if(!in_array($url[0], $lista)){
        //echo "LA ruta no existe";
        echo json_encode(responseHTTP::status400());
        //error_log('Esto es una prueba de un error');
        //header('HTTP/1.1 404 Not Found');
        exit; //finalizamos la ejecución
    }

    //validamos que el archivo exista y que es legible
    if(!file_exists($file) || !is_readable($file)){
        //echo "El archivo no existe o no es legible";
        echo json_encode(responseHTTP::status400());
    }else{
        require $file;
        exit;
    }

}else{
    echo json_encode(responseHTTP::status404());
}
