<?php

namespace App\config; //nombre de espacios

use Dotenv\Dotenv; //variables de entorno
use Firebase\JWT\JWT; //para generar nuestro JWT https://github.com/firebase/php-jwt
use Firebase\JWT\Key; //clave + algoritmo para validar el JWT

class Security {

    private static $jwt_data; //Propiedad para guardar los datos decodificados del JWT

    /************Acceder a la secret key para crear el JWT*************/
    final public static function secretKey()
    {
        //creamos una variable de entorno
        $dotenv = Dotenv::createImmutable(dirname(__DIR__,2)); //nuestras variables de entorno estaran en la raiz
                    // del proyecto (el numero dos son los niveles a lo externo, para llegar al directorio raiz)
        $dotenv->load(); //cargando las variables de entorno
        return $_ENV['SECRET_KEY']; //retornamos el valor de la variable de entorno SECRET_KEY del archivo .env
    }

    /*METODO para Encriptar la contraseña del usuario*/
    final public static function createPassword(string $pass)
    {
        $pass = password_hash($pass,PASSWORD_DEFAULT); //metodo para encriptar mediante hash
        //recibe 2 parametros: la cadena (pass) y el metodo de encriptación (por defecto BCRYPT)
        return $pass;
    }

    /*Metodo para Validar que las contraseñas coincidan o sean iguales*/
    final public static function validatePassword(string $pw , string $pwh)
    {
        if (password_verify($pw,$pwh)) {
            return true;
        } else {
            error_log('La contraseña es incorrecta');
            return false;
        }
    }

    /*Metodo para crear JWT*/
    /*PARAM: 1. SECRET_KEY
             2. ARRAY con la data que queremos encriptar*/
    final public static function createTokenJwt(string $key , array $data)
    {
        $payload = array (
            "iat" => time(),  //clave que almacena el tiempo en el que creamos el JWT
            "exp" => time() + (60*60*6), //tiempo en segundos en que expira el JWT (6 horas)
            //si solo colocamos 10 entonces expirara en 10 segundos
            "data" => $data //clave que almacena la data encriptada
        );
        //creamos el JWT: nos interesa el payload y la key en el metodo encode de JWT
        $jwt = JWT::encode($payload,$key,'HS256'); //param1: payload, param2: clave, param3: algoritmo
        return $jwt;
    }

    /*Validamos que el JWT sea correcto*/
    //recibimos la KEY para decifrar nuestro JWT
    final public static function validateTokenJwt(string $key, ?array $token = null)
    {
        //usaremos el metodo getallheaders() que recupera todas las cabeceras de petición HTTP
        //(o el array de cabeceras que reciba el metodo, como indica el manual)
        //buscamos la cabecera Authorization sin importar mayusculas/minusculas:
        //Thunder Client la envia como 'authorization' y Postman/Insomnia como 'Authorization'
        $headers = array_change_key_case($token ?? getallheaders(), CASE_LOWER);
        if (!isset($headers['authorization'])) {
            //echo "El token de acceso es requerido";
            die(json_encode(responseHTTP::status400('El token de acceso es requerido')));
            exit;
        }
        try {
            //recibimos el token de acceso y creamos el array
            // $token = "Bearer token"; posicion 0 y posicion 1
            $jwt = explode(" " ,trim($headers['authorization']));
            $data = JWT::decode($jwt[1] ?? '',new Key($key,'HS256')); //param1: token, param2: clave, param3: algoritmo

            self::$jwt_data = $data; //guardamos el jwt decodificado y lo retornamos
            return $data;
            exit;
        } catch (\Exception $e) {
            error_log('Token invalido o expiro'. $e);
            die(json_encode(responseHTTP::status401('Token invalido o ha expirado'))); //manda el mensaje y termina
        }
    }

    /*Devolver los datos del JWT decodificados en un array asociativo*/
    final public static function getDataJwt()
    {
        $jwt_decoded_array = json_decode(json_encode(self::$jwt_data),true);
        return $jwt_decoded_array['data'];
        exit;
    }
}
