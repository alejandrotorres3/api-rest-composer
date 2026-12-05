<?php

namespace App\config; //mismo espacio de nombres que Security y responseHTTP

//PROPOSITO (Modulo 4): revisar el token JWT y el ROL de quien hace la peticion.
//NO crea tokens, NO hace login y NO reemplaza a Security:
//solo usa los metodos del sistema general (validateTokenJwt y getDataJwt).
class accesoRol{

    //numeros de rol segun la tabla roles (database/lavanderia_bd.sql)
    const ADMINISTRADOR = 1;
    const CONDUCTOR = 2;
    const SUPERVISOR = 4;

    //valida el token y que el rol este dentro de los permitidos
    //PARAM: 1. $headers -> cabeceras de la peticion (las recibe cada controlador)
    //       2. $rolesPermitidos -> ej: [accesoRol::SUPERVISOR, accesoRol::CONDUCTOR]
    //RETORNA: ['usuario_id' => ..., 'rol' => ...]
    final public static function validar($headers, array $rolesPermitidos){
        //1) validamos el JWT igual que el resto del sistema
        //   (si no viene o expiro, Security responde el error y termina la peticion)
        //(en el proyecto unido Security recibe primero la clave y despues las cabeceras)
        Security::validateTokenJwt(Security::secretKey(), $headers);

        //2) leemos los datos que el login guardo dentro del token
        //   el login del proyecto unido guarda usuario_id y rol_id
        $datos = Security::getDataJwt();
        $usuario_id = $datos['usuario_id'] ?? null;
        $rol = isset($datos['rol_id']) ? (int)$datos['rol_id'] : 0;

        //3) si el rol no esta permitido, respondemos 401 y terminamos
        if(empty($usuario_id) || !in_array($rol, $rolesPermitidos, true)){
            die(json_encode(responseHTTP::status401('No tiene privilegios para acceder al recurso!')));
        }

        return ['usuario_id' => (int)$usuario_id, 'rol' => $rol];
    }
}
