<?php
//MODULO 1: catalogo de prendas (CU04)
namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class tipoPrendaModel extends connectionDB{
    //atributos segun la tabla tipos_prenda
    private static $tipo_prenda_id;
    private static $nombre;
    private static $peso_promedio_kg;
    private static $tratamiento;
    private static $tarifa_especial;

    //constructor
    public function __construct(array $data){
        self::$tipo_prenda_id = $data['tipo_prenda_id'] ?? null;
        self::$nombre = isset($data['nombre']) ? trim($data['nombre']) : null;
        self::$peso_promedio_kg = $data['peso_promedio_kg'] ?? null;
        //si no mandan tratamiento se guarda vacio (NULL)
        self::$tratamiento = (isset($data['tratamiento']) && trim($data['tratamiento']) !== '') ? trim($data['tratamiento']) : null;
        //la tarifa especial es opcional: si no viene se guarda NULL
        self::$tarifa_especial = (isset($data['tarifa_especial']) && $data['tarifa_especial'] !== '') ? $data['tarifa_especial'] : null;
    }
    //metodos gets
    final public static function getTipoPrendaId(){return self::$tipo_prenda_id;}
    final public static function getNombre(){return self::$nombre;}
    final public static function getPesoPromedio(){return self::$peso_promedio_kg;}
    final public static function getTratamiento(){return self::$tratamiento;}
    final public static function getTarifaEspecial(){return self::$tarifa_especial;}
    //metodos set
    final public static function setTipoPrendaId($tipo_prenda_id){self::$tipo_prenda_id = $tipo_prenda_id;}
    final public static function setNombre($nombre){self::$nombre = $nombre;}
    final public static function setPesoPromedio($peso){self::$peso_promedio_kg = $peso;}
    final public static function setTratamiento($tratamiento){self::$tratamiento = $tratamiento;}
    final public static function setTarifaEspecial($tarifa){self::$tarifa_especial = $tarifa;}

    //CREATE: registrar un tipo de prenda
    final public static function post(){
        //no se puede repetir el nombre de una prenda activa
        if(sql::verificarRegistro('SELECT tipo_prenda_id FROM tipos_prenda WHERE nombre = :n AND activo = 1', ':n', self::getNombre())){
            return responseHTTP::status400('Ya existe un tipo de prenda con ese nombre');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_registrar_tipo_prenda(:nombre, :peso, :tratamiento, :tarifa)");
            $stmt->execute([
                ':nombre' => self::getNombre(),
                ':peso' => self::getPesoPromedio(),
                ':tratamiento' => self::getTratamiento(),
                ':tarifa' => self::getTarifaEspecial()
            ]);
            $res = responseHTTP::status201('El tipo de prenda se registro exitosamente!');
            $res['data'] = $stmt->fetch(); //devolvemos el id
            return $res;
        } catch (\PDOException $e) {
            error_log('tipoPrendaModel::post -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //READ: listar los tipos de prenda activos
    final public static function getAll(){
        $prendas = sql::consultar('CALL sp_listar_tipos_prenda()');
        $res = responseHTTP::status200(count($prendas) > 0 ? 'Tipos de prenda encontrados' : 'No hay tipos de prenda registrados');
        $res['data'] = $prendas;
        return $res;
    }

    //READ: consultar un tipo de prenda por id
    final public static function getById($id){
        $prenda = sql::consultar('CALL sp_consultar_tipo_prenda(:id)', [':id' => $id]);
        if(count($prenda) == 0){
            return responseHTTP::status404('El tipo de prenda no existe');
        }
        $res = responseHTTP::status200('Tipo de prenda encontrado');
        $res['data'] = $prenda[0];
        return $res;
    }

    //UPDATE: actualizar nombre, peso y tratamiento
    final public static function put(){
        if(!sql::verificarRegistro('CALL sp_consultar_tipo_prenda(:id)', ':id', self::getTipoPrendaId())){
            return responseHTTP::status404('El tipo de prenda no existe');
            //el nombre no puede ser de otra prenda (aunque este eliminada, el nombre es UNIQUE)
        }else if(sql::existeRegistro('SELECT tipo_prenda_id FROM tipos_prenda WHERE nombre = :n AND tipo_prenda_id <> :id',
                 [':n' => self::getNombre(), ':id' => self::getTipoPrendaId()])){
            return responseHTTP::status400('Ya existe otro tipo de prenda con ese nombre');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_actualizar_tipo_prenda(:id, :nombre, :peso, :tratamiento, :tarifa)");
            $stmt->execute([
                ':id' => self::getTipoPrendaId(),
                ':nombre' => self::getNombre(),
                ':peso' => self::getPesoPromedio(),
                ':tratamiento' => self::getTratamiento(),
                ':tarifa' => self::getTarifaEspecial()
            ]);
            return responseHTTP::status200('El tipo de prenda se actualizo exitosamente!');
        } catch (\PDOException $e) {
            error_log('tipoPrendaModel::put -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //DELETE: borrado logico (activo = 0)
    final public static function delete(){
        if(!sql::verificarRegistro('CALL sp_consultar_tipo_prenda(:id)', ':id', self::getTipoPrendaId())){
            return responseHTTP::status404('El tipo de prenda no existe');
            //si un contrato todavia le cobra esa prenda, primero hay que eliminar la tarifa
        }else if(sql::verificarRegistro('SELECT tarifa_id FROM tarifas_prenda WHERE tipo_prenda_id = :id AND activo = 1', ':id', self::getTipoPrendaId())){
            return responseHTTP::status400('No se puede eliminar: la prenda tiene tarifas activas en algun contrato');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_eliminar_tipo_prenda(:id)");
            $stmt->execute([':id' => self::getTipoPrendaId()]);

            if($stmt->rowCount() > 0){ //resp SGBD = 1
                return responseHTTP::status200('El tipo de prenda se elimino exitosamente!');
            }else{
                return responseHTTP::status400('El tipo de prenda no se pudo eliminar, verifique!');
            }
        } catch (\PDOException $e) {
            error_log('tipoPrendaModel::delete -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
