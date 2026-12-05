<?php
//MODULO 1: tarifas por prenda de cada contrato (CU03)
namespace App\models;

use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class tarifaPrendaModel extends connectionDB{
    //atributos segun la tabla tarifas_prenda
    private static $tarifa_id;
    private static $contrato_id;
    private static $tipo_prenda_id;
    private static $precio;

    //constructor
    public function __construct(array $data){
        self::$tarifa_id = $data['tarifa_id'] ?? null;
        self::$contrato_id = $data['contrato_id'] ?? null;
        self::$tipo_prenda_id = $data['tipo_prenda_id'] ?? null;
        self::$precio = $data['precio'] ?? null;
    }
    //metodos gets
    final public static function getTarifaId(){return self::$tarifa_id;}
    final public static function getContratoId(){return self::$contrato_id;}
    final public static function getTipoPrendaId(){return self::$tipo_prenda_id;}
    final public static function getPrecio(){return self::$precio;}
    //metodos set
    final public static function setTarifaId($tarifa_id){self::$tarifa_id = $tarifa_id;}
    final public static function setPrecio($precio){self::$precio = $precio;}

    //CREATE: registrar la tarifa de una prenda en un contrato
    final public static function post(){
        //revisamos que el contrato y la prenda existan y esten activos antes de guardar
        if(!sql::verificarRegistro('SELECT contrato_id FROM contratos WHERE contrato_id = :id AND activo = 1', ':id', self::getContratoId())){
            return responseHTTP::status400('El contrato no existe o esta inactivo');
        }else if(!sql::verificarRegistro('SELECT tipo_prenda_id FROM tipos_prenda WHERE tipo_prenda_id = :id AND activo = 1', ':id', self::getTipoPrendaId())){
            return responseHTTP::status400('El tipo de prenda no existe o esta inactivo');
            //una prenda solo tiene una tarifa activa por contrato
        }else if(sql::existeRegistro('SELECT tarifa_id FROM tarifas_prenda WHERE contrato_id = :c AND tipo_prenda_id = :t AND activo = 1',
                 [':c' => self::getContratoId(), ':t' => self::getTipoPrendaId()])){
            return responseHTTP::status400('Esa prenda ya tiene tarifa en ese contrato, use PUT para cambiar el precio');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_registrar_tarifa_prenda(:contrato_id, :tipo_prenda_id, :precio)");
            $stmt->execute([
                ':contrato_id' => self::getContratoId(),
                ':tipo_prenda_id' => self::getTipoPrendaId(),
                ':precio' => self::getPrecio()
            ]);
            $res = responseHTTP::status201('La tarifa se registro exitosamente!');
            $res['data'] = $stmt->fetch(); //devolvemos el id
            return $res;
        } catch (\PDOException $e) {
            error_log('tarifaPrendaModel::post -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //READ: listar las tarifas activas
    final public static function getAll(){
        $tarifas = sql::consultar('CALL sp_listar_tarifas_prenda()');
        $res = responseHTTP::status200(count($tarifas) > 0 ? 'Tarifas encontradas' : 'No hay tarifas registradas');
        $res['data'] = $tarifas;
        return $res;
    }

    //READ: consultar una tarifa por id
    final public static function getById($id){
        $tarifa = sql::consultar('CALL sp_consultar_tarifa_prenda(:id)', [':id' => $id]);
        if(count($tarifa) == 0){
            return responseHTTP::status404('La tarifa no existe');
        }
        $res = responseHTTP::status200('Tarifa encontrada');
        $res['data'] = $tarifa[0];
        return $res;
    }

    //UPDATE: cambiar el precio
    final public static function put(){
        if(!sql::verificarRegistro('CALL sp_consultar_tarifa_prenda(:id)', ':id', self::getTarifaId())){
            return responseHTTP::status404('La tarifa no existe');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_actualizar_tarifa_prenda(:id, :precio)");
            $stmt->execute([':id' => self::getTarifaId(), ':precio' => self::getPrecio()]);
            return responseHTTP::status200('La tarifa se actualizo exitosamente!');
        } catch (\PDOException $e) {
            error_log('tarifaPrendaModel::put -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //DELETE: borrado logico (activo = 0)
    final public static function delete(){
        if(!sql::verificarRegistro('CALL sp_consultar_tarifa_prenda(:id)', ':id', self::getTarifaId())){
            return responseHTTP::status404('La tarifa no existe');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_eliminar_tarifa_prenda(:id)");
            $stmt->execute([':id' => self::getTarifaId()]);

            if($stmt->rowCount() > 0){ //resp SGBD = 1
                return responseHTTP::status200('La tarifa se elimino exitosamente!');
            }else{
                return responseHTTP::status400('La tarifa no se pudo eliminar, verifique!');
            }
        } catch (\PDOException $e) {
            error_log('tarifaPrendaModel::delete -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
