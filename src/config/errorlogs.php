<?php

namespace App\config;
class errorlogs{
    public static function activa_error_logs(){
        date_default_timezone_set('America/Tegucigalpa'); //agregamos la zona horaria
        error_reporting(E_ALL); //activamos todos los errores de php
        // $log = fopen('logs/error.log', 'a+');

        ini_set('ignore_repeated_errors', TRUE);
        ini_set('display_errors', FALSE); //no mostramos errores en la respuesta
        ini_set('log_errors', TRUE); //los guardamos en un archivo
        ini_set('error_log', dirname(__DIR__).'/logs/php-error.log'); //src/logs/php-error.log
    }
}
