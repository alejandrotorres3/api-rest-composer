<?php
namespace App\models;
use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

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

    //constructor
    public function __construct(array $data){
        self::$nombre_usuario = $data['nombre_usuario'];
        self::$nombre_completo = $data['nombre_completo'];
        self::$correo = $data['correo'];
        self::$rol = $data['rol'];
        self::$cliente_id = $data['cliente_id'] ?? null; //solo aplica si el usuario es de tipo cliente
        self::$clave = $data['clave'];
        self::$confirmaClave = $data['confirmaClave'];
    }
    //metodos gets
    final public static function getNombreUsuario(){return self::$nombre_usuario;}
    final public static function getNombreCompleto(){return self::$nombre_completo;}
    final public static function getCorreo(){return self::$correo;}
    final public static function getRol(){return self::$rol;}
    final public static function getClienteId(){return self::$cliente_id;}
    final public static function getClave(){return self::$clave;}
    final public static function getConfirmaClave(){return self::$confirmaClave;}
    final public static function getFecha(){return self::$fecha;}
    //metodos set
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
}
