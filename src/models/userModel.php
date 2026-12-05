<?php
namespace App\models;
use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;
use App\config\Security; //para validar la clave y crear el token en el login

class userModel extends connectionDB{
    //atributos segun la tabla usuarios del diccionario de datos
    private static $nombre_usuario;
    private static $nombre_completo;
    private static $correo;
    private static $rol;
    private static $cliente_id;
    private static $clave;
    private static $confirmaClave;
    private static $fecha;
    private static $usuario_id;

    //constructor
    public function __construct(array $data){
        self::$usuario_id = $data['usuario_id'] ?? null;
        self::$nombre_usuario = $data['nombre_usuario'];
        self::$nombre_completo = $data['nombre_completo'];
        self::$correo = $data['correo'];
        self::$rol = $data['rol'];
        self::$cliente_id = $data['cliente_id'] ?? null; //solo aplica si el usuario es de tipo cliente
        self::$clave = $data['clave'];
        self::$confirmaClave = $data['confirmaClave'];
    }
    //metodos gets
    final public static function getUsuarioId(){return self::$usuario_id;}
    final public static function getNombreUsuario(){return self::$nombre_usuario;}
    final public static function getNombreCompleto(){return self::$nombre_completo;}
    final public static function getCorreo(){return self::$correo;}
    final public static function getRol(){return self::$rol;}
    final public static function getClienteId(){return self::$cliente_id;}
    final public static function getClave(){return self::$clave;}
    final public static function getConfirmaClave(){return self::$confirmaClave;}
    final public static function getFecha(){return self::$fecha;}
    //metodos set
    final public static function setUsuarioId($usuario_id){self::$usuario_id = $usuario_id;}
    final public static function setNombreUsuario($nombre_usuario){self::$nombre_usuario = $nombre_usuario;}
    final public static function setNombreCompleto($nombre_completo){self::$nombre_completo = $nombre_completo;}
    final public static function setCorreo($correo){self::$correo = $correo;}
    final public static function setRol($rol){self::$rol = $rol;}
    final public static function setClienteId($cliente_id){self::$cliente_id = $cliente_id;}
    final public static function setClave($clave){self::$clave = $clave;}
    final public static function setConfirmaClave($confirmaClave){self::$confirmaClave = $confirmaClave;}
    final public static function setFecha($fecha){self::$fecha = $fecha;}

    //metodo para registrar un usuario (forma recomendada: procedimientos almacenados)
    final public static function post(){
        //validamos que el registro no se encuentre en nuestra BD, doble validación por nombre de usuario o correo
        if(sql::verificarRegistro('CALL sp_consultar_usuario_nombre(:nombre_usuario)',':nombre_usuario', self::getNombreUsuario())){
            return responseHTTP::status400('El nombre de usuario esta registrado en la BD');
        }else if(sql::verificarRegistro('CALL sp_consultar_usuario_correo(:correo)', ':correo',self::getCorreo())){
            return responseHTTP::status400('El correo esta registrado en la BD');
        }else{
            //si no esta registrado procedemos a insertar el registro
            self::setFecha(date("Y-m-d H:i:s")); //fecha de creacion (formato DATETIME de MySQL)

            try {
                $con = self::getConnection();
                //$query = "INSERT INTO usuarios (rol_id, cliente_id, nombre_usuario, nombre_completo, correo, contrasena_hash, fecha_creacion)
                //VALUES (:rol, :cliente_id, :nombre_usuario, :nombre_completo, :correo, :clave, :fecha)";
                $query = "CALL sp_registrar_usuario(:rol, :cliente_id, :nombre_usuario, :nombre_completo, :correo, :clave, :fecha)";
                $stmt = $con->prepare($query);
                $stmt->execute([
                    ':rol' => self::getRol(),
                    ':cliente_id' => self::getClienteId(),
                    ':nombre_usuario' => self::getNombreUsuario(),
                    ':nombre_completo' => self::getNombreCompleto(),
                    ':correo' => self::getCorreo(),
                    ':clave' => password_hash(self::getClave(), PASSWORD_DEFAULT), //guardamos la contraseña cifrada
                    ':fecha' => self::getFecha()
                ]);

                if($stmt->rowCount() > 0){
                    return responseHTTP::status200('Se ha registrado el usuario exitosamente!!!');
                }else{
                    return responseHTTP::status500('Error al registrar el usuario!!!');
                }
            } catch (\PDOException $e) {
                error_log('userModel::post -> '.$e);
                die(json_encode(responseHTTP::status500()));
            }
        }
    }
    //metodo para traer todos los usuarios activos (sin la contraseña)
    final public static function getAll(){
        $usuarios = sql::consultar('CALL sp_listar_usuarios()');
        $res = responseHTTP::status200(count($usuarios) > 0 ? 'Usuarios encontrados' : 'No hay usuarios registrados');
        $res['data'] = $usuarios; //pasamos los resultados a un array
        return $res;
    }

    //metodo para traer un usuario por su id (sin la contraseña)
    final public static function getUser(){
        $usuario = sql::consultar('CALL sp_consultar_usuario(:id)', [':id' => self::getUsuarioId()]);
        if(count($usuario) == 0){
            return responseHTTP::status404('No existe un usuario activo con el id ingresado!');
        }
        $res = responseHTTP::status200('Usuario encontrado');
        $res['data'] = $usuario[0];
        return $res;
    }

    //metodo para actualizar solo la contraseña (pide la clave actual)
    final public static function patchPassword(string $claveActual){
        //traemos la clave cifrada para compararla con la clave actual que nos envian
        $fila = sql::consultar('CALL sp_consultar_clave_usuario(:id)', [':id' => self::getUsuarioId()]);
        if(count($fila) == 0){
            return responseHTTP::status404('No existe un usuario activo con el id ingresado!');
        }
        if(!Security::validatePassword($claveActual, $fila[0]['contrasena_hash'])){
            return responseHTTP::status400('La clave actual es incorrecta.');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_actualizar_clave_usuario(:id, :clave)");
            $stmt->execute([
                ':id' => self::getUsuarioId(),
                ':clave' => Security::createPassword(self::getClave()) //guardamos la nueva contraseña cifrada
            ]);
            return responseHTTP::status200('La contraseña se actualizo exitosamente!');
        } catch (\PDOException $e) {
            error_log('userModel::patchPassword -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //metodo para actualizar un usuario completo
    final public static function put(){
        //revisamos que el usuario exista y siga activo
        if(!sql::verificarRegistro('CALL sp_consultar_usuario(:id)', ':id', self::getUsuarioId())){
            return responseHTTP::status404('No existe un usuario activo con el id ingresado!');
            //el correo no puede ser de otro usuario
        }else if(sql::existeRegistro('SELECT usuario_id FROM usuarios WHERE correo = :correo AND usuario_id <> :id',
                 [':correo' => self::getCorreo(), ':id' => self::getUsuarioId()])){
            return responseHTTP::status400('El correo esta registrado en otro usuario');
            //si es rol Cliente revisamos que el cliente exista y este activo
        }else if(self::getClienteId() != null && !sql::verificarRegistro('SELECT cliente_id FROM clientes WHERE cliente_id = :id AND activo = 1', ':id', self::getClienteId())){
            return responseHTTP::status400('El cliente no existe o esta inactivo');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_actualizar_usuario(:id, :rol, :cliente_id, :nombre_completo, :correo)");
            $stmt->execute([
                ':id' => self::getUsuarioId(),
                ':rol' => self::getRol(),
                ':cliente_id' => self::getClienteId(),
                ':nombre_completo' => self::getNombreCompleto(),
                ':correo' => self::getCorreo()
            ]);
            return responseHTTP::status200('El usuario se actualizo exitosamente!');
        } catch (\PDOException $e) {
            error_log('userModel::put -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //metodo para eliminar un usuario (borrado logico: activo = 0)
    final public static function UserDelete(){
        //revisamos que el usuario exista y siga activo
        if(!sql::verificarRegistro('SELECT usuario_id FROM usuarios WHERE usuario_id = :id AND activo = 1', ':id', self::getUsuarioId())){
            return responseHTTP::status404('El usuario no existe o ya fue eliminado');
        }
        try{
            $con = self::getConnection();
            $query = "CALL sp_eliminar_usuario(:usuario_id)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':usuario_id' => self::getUsuarioId()
            ]);

            if($stmt->rowCount() > 0){ //resp SGBD = 1
                return responseHTTP::status200("El usuario fue eliminado exitosamente!");
            }else{
                return responseHTTP::status400("El usuario no se elimino, por favor verifique!");
            }
        }catch(\PDOException $e){
            error_log('Error en el userModel: '.$e);
            die(json_encode(responseHTTP::status500("Hubo un error al eliminar el usuario, verifique!")));
        }
    }
    //CU01 - login: revisa usuario (o correo) y clave, y devuelve el token JWT
    //(viene del Modulo 2: cuenta los intentos fallidos y bloquea la cuenta a los 5)
    final public static function login(string $usuario, string $clave){
        $maxIntentos = 5; //bloqueo de cuenta (campo intentos_fallidos)
        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_login_usuario(:usuario)");
            $stmt->execute([':usuario' => $usuario]);
            $row = $stmt->fetch();
            $stmt->closeCursor();

            if(!$row){
                return responseHTTP::status400('Usuario o contraseña incorrectos');
            }
            if(!$row['activo']){
                return responseHTTP::status401('La cuenta esta inactiva, comuniquese con el administrador.');
            }
            if($row['intentos_fallidos'] >= $maxIntentos){
                return responseHTTP::status401('La cuenta esta bloqueada por intentos fallidos.');
            }

            //guardamos si la clave estuvo bien o mal (suma o reinicia los intentos)
            $ok = Security::validatePassword($clave, $row['contrasena_hash']);
            $upd = $con->prepare("CALL sp_login_resultado(:id, :ok)");
            $upd->execute([':id' => $row['usuario_id'], ':ok' => $ok ? 1 : 0]);
            $upd->closeCursor();

            if(!$ok){
                return responseHTTP::status400('Usuario o contraseña incorrectos');
            }

            //datos que viajan dentro del token (todos los modulos leen rol_id y usuario_id)
            $payload = [
                'usuario_id' => (int)$row['usuario_id'],
                'nombre_usuario' => $row['nombre_usuario'],
                'nombre_completo' => $row['nombre_completo'],
                'rol_id' => (int)$row['rol_id'],
                'rol' => $row['rol'],
                'cliente_id' => $row['cliente_id'] !== null ? (int)$row['cliente_id'] : null,
                'conductor_id' => $row['conductor_id'] !== null ? (int)$row['conductor_id'] : null
            ];
            $res = responseHTTP::status200('Autenticacion exitosa');
            $res['data'] = [
                'token' => Security::createTokenJwt(Security::secretKey(), $payload),
                'usuario' => $payload
            ];
            return $res;
        } catch (\PDOException $e) {
            error_log('userModel::login -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
