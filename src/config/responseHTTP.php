<?php
//creamos un espacio de nombres
//configurado en composer.json para que el autoload pueda cargarlo de forma dinamica
namespace App\config; //este sera nuestro espacio de nombres

class responseHTTP{
    //definimos una variable llamada mensaje que sera un array asociativo
    public static $mensaje = array(
        'status' => '',
        'message' => '',
        'data' => ''
    );

    //200: la peticion se realizo correctamente
    final public static function status200(string $res = 'OK'){
        self::$mensaje['status'] = 'OK';
        self::$mensaje['message'] = $res; //la variable res es el mensaje/respuesta que proviene del usuario
        http_response_code(200);
        return self::$mensaje;
    }

    //201: se creo un recurso correctamente
    final public static function status201(string $res = 'Recurso creado!'){
        self::$mensaje['status'] = 'OK';
        self::$mensaje['message'] = $res;
        http_response_code(201);
        return self::$mensaje;
    }

    //400: la solicitud tiene un formato o datos incorrectos
    final public static function status400(string $res = 'Formato de solicitud incorrecto!'){
        self::$mensaje['status'] = 'ERROR';
        self::$mensaje['message'] = $res;
        http_response_code(400);
        return self::$mensaje;
    }

    //401: no autorizado (token invalido o expirado)
    final public static function status401(string $res = 'No tiene privilegios para acceder al recurso!'){
        self::$mensaje['status'] = 'ERROR';
        self::$mensaje['message'] = $res;
        http_response_code(401);
        return self::$mensaje;
    }

    //404: el recurso no existe
    final public static function status404(string $res = 'No existe el recurso solicitado!'){
        self::$mensaje['status'] = 'ERROR';
        self::$mensaje['message'] = $res;
        http_response_code(404);
        return self::$mensaje;
    }

    //500: error interno del servidor
    final public static function status500(string $res = 'Se ha producido un error en el servidor!'){
        self::$mensaje['status'] = 'ERROR';
        self::$mensaje['message'] = $res;
        http_response_code(500);
        return self::$mensaje;
    }
}
