<?php

namespace App\models;
use App\config\responseHTTP;
use App\db\connectionDB;
use App\db\sql;

class clienteModel extends connectionDB{
    //propiedades de la clase (campos de la tabla clientes)
    private static $id;
    private static $nombre;
    private static $tipo_cliente;
    private static $rtn;
    private static $direccion;
    private static $zona;
    private static $telefono;
    private static $correo;
    private static $activo;

    public function __construct(array $data){
        self::$nombre = $data['nombre'];
        self::$tipo_cliente = $data['tipo_cliente'];
        self::$rtn = $data['rtn'];
        self::$direccion = $data['direccion'];
        self::$zona = $data['zona'];
        self::$telefono = $data['telefono'];
        self::$correo = $data['correo'];
    }
    //metodos gets
    final public static function getId(){return self::$id;}
    final public static function getNombre(){return self::$nombre;}
    final public static function getTipoCliente(){return self::$tipo_cliente;}
    final public static function getRtn(){return self::$rtn;}
    final public static function getDireccion(){return self::$direccion;}
    final public static function getZona(){return self::$zona;}
    final public static function getTelefono(){return self::$telefono;}
    final public static function getCorreo(){return self::$correo;}
    final public static function getActivo(){return self::$activo;}
    //metodos set
    final public static function setId($id){self::$id = $id;}
    final public static function setNombre($nombre){self::$nombre = $nombre;}
    final public static function setTipoCliente($tipo_cliente){self::$tipo_cliente = $tipo_cliente;}
    final public static function setRtn($rtn){self::$rtn = $rtn;}
    final public static function setDireccion($direccion){self::$direccion = $direccion;}
    final public static function setZona($zona){self::$zona = $zona;}
    final public static function setTelefono($telefono){self::$telefono = $telefono;}
    final public static function setCorreo($correo){self::$correo = $correo;}
    final public static function setActivo($activo){self::$activo = $activo;}

    //registrar un cliente
    final public static function post(){
        //validamos que el registro no se encuentre registrado en nuestra BD por el RTN
        if(sql::verificarRegistro('CALL sp_consultar_cliente_rtn(:rtn)',':rtn', self::getRtn())){
            return responseHTTP::status400('El RTN esta registrado en la BD');
        }else{
            //si no esta registrado procedemos a insertar el registro
            try {
                $con = self::getConnection();
                $query = "CALL sp_registrar_cliente(:nombre, :tipo_cliente, :rtn, :direccion, :zona, :telefono, :correo)";
                $stmt = $con->prepare($query);
                $stmt->execute([
                    ':nombre' => self::getNombre(),
                    ':tipo_cliente' => self::getTipoCliente(),
                    ':rtn' => self::getRtn(),
                    ':direccion' => self::getDireccion(),
                    ':zona' => self::getZona(),
                    ':telefono' => self::getTelefono(),
                    ':correo' => self::getCorreo()
                ]);

                if($stmt->rowCount() > 0){
                    return responseHTTP::status200('Se ha registrado el cliente exitosamente!!!');
                }else{
                    return responseHTTP::status500('Error al registrar el cliente!!!');
                }
            } catch (\PDOException $e) {
                error_log('clienteModel::post -> '.$e);
                die(json_encode(responseHTTP::status500()));
            }
        }
    }

    //traer todos los clientes
    final public static function getAll(){
        try {
            $con = self::getConnection(); //abrimos conexion
            $query = "CALL sp_listar_clientes()"; //hacemos la consulta
            $stmt = $con->prepare($query); //preparamos query
            $stmt->execute();
            $res['data'] = $stmt->fetchAll(\PDO::FETCH_ASSOC); //pasamos los resultados a un array
            return $res;
        } catch (\PDOException $e) {
            error_log("clienteModel::getAll -> ".$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //traer un cliente por su ID
    final public static function getCliente(){
        try {
            $con = self::getConnection(); //abrimos conexion
            $query = "CALL sp_consultar_cliente(:id)"; //hacemos la consulta
            $stmt = $con->prepare($query); //preparamos query
            $stmt->execute([ //pasamos los parametros
                ':id' => self::getId()
            ]);
            if($stmt->rowCount() > 0){
                $res['data'] = $stmt->fetchAll(\PDO::FETCH_ASSOC); //pasamos los resultados a un array
                return $res;
            }else{
                return responseHTTP::status400('No existe registro con el ID ingresado!');
            }
        } catch (\PDOException $e) {
            error_log("clienteModel::getCliente -> ".$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //actualizar TOTALMENTE un cliente
    final public static function putCliente(){
        //validamos que el cliente exista
        if(!sql::verificarRegistro('CALL sp_consultar_cliente(:id)',':id', self::getId())){
            return responseHTTP::status400('No existe registro con el ID ingresado!');
        }
        //el RTN no puede ser de otro cliente (es UNIQUE en la tabla)
        if(sql::existeRegistro('SELECT cliente_id FROM clientes WHERE rtn = :rtn AND cliente_id <> :id', [':rtn' => self::getRtn(), ':id' => self::getId()])){
            return responseHTTP::status400('El RTN ya esta registrado en otro cliente');
        }
        try {
            $con = self::getConnection();
            $query = "CALL sp_actualizar_cliente(:id, :nombre, :tipo_cliente, :rtn, :direccion, :zona, :telefono, :correo)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':id' => self::getId(),
                ':nombre' => self::getNombre(),
                ':tipo_cliente' => self::getTipoCliente(),
                ':rtn' => self::getRtn(),
                ':direccion' => self::getDireccion(),
                ':zona' => self::getZona(),
                ':telefono' => self::getTelefono(),
                ':correo' => self::getCorreo()
            ]);
            return responseHTTP::status200('Se ha actualizado el cliente exitosamente!!!');
        } catch (\PDOException $e) {
            error_log('clienteModel::putCliente -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //actualizar PARCIALMENTE un cliente (estado)
    final public static function patchEstado(){
        //validamos que el cliente exista (activo o inactivo, asi se puede volver a activar)
        if(!sql::verificarRegistro('SELECT cliente_id FROM clientes WHERE cliente_id = :id',':id', self::getId())){
            return responseHTTP::status400('No existe registro con el ID ingresado!');
        }
        try {
            $con = self::getConnection();
            $query = "CALL sp_actualizar_estado_cliente(:id, :activo)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':id' => self::getId(),
                ':activo' => self::getActivo()
            ]);
            return responseHTTP::status200('Se ha actualizado el estado del cliente exitosamente!!!');
        } catch (\PDOException $e) {
            error_log('clienteModel::patchEstado -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //eliminar un cliente (borrado logico: activo = 0)
    final public static function deleteCliente(){
        //validamos que el cliente exista
        if(!sql::verificarRegistro('CALL sp_consultar_cliente(:id)',':id', self::getId())){
            return responseHTTP::status400('No existe registro con el ID ingresado!');
        }
        //no se elimina si todavia tiene contratos activos (primero hay que eliminar o cancelar el contrato)
        if(sql::verificarRegistro("SELECT contrato_id FROM contratos WHERE cliente_id = :id AND activo = 1 AND estado = 'Activo'", ':id', self::getId())){
            return responseHTTP::status400('El cliente tiene contratos activos, no se puede eliminar.');
        }
        try {
            $con = self::getConnection();
            $query = "CALL sp_eliminar_cliente(:id)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':id' => self::getId()
            ]);
            if($stmt->rowCount() > 0){
                return responseHTTP::status200('Se ha eliminado el cliente exitosamente!!!');
            }else{
                return responseHTTP::status500('Error al eliminar el cliente!!!');
            }
        } catch (\PDOException $e) {
            error_log('clienteModel::deleteCliente -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
