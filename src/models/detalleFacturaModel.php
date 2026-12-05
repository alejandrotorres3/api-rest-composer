<?php
namespace App\models;
use App\db\connectionDB;
use App\db\sql;
use App\config\responseHTTP;

class detalleFacturaModel extends connectionDB{
    //atributos segun la tabla detalle_factura del diccionario de datos
    //(el monto lo calcula la base de datos segun el tipo de tarifa del contrato)
    private static $detalle_fac_id;
    private static $factura_id;
    private static $boleta_ent_id;
    private static $tipo_prenda_id;
    private static $cantidad;
    private static $peso_kg;
    private static $tarifa_aplicada;

    //constructor
    public function __construct(array $data){
        self::$detalle_fac_id = $data['detalle_fac_id'] ?? null;
        self::$factura_id = $data['factura_id'] ?? null;
        self::$boleta_ent_id = $data['boleta_ent_id'] ?? null;
        self::$tipo_prenda_id = $data['tipo_prenda_id'] ?? null;
        self::$cantidad = $data['cantidad'] ?? null;
        self::$peso_kg = $data['peso_kg'] ?? null;
        self::$tarifa_aplicada = $data['tarifa_aplicada'] ?? null;
    }
    //metodos gets
    final public static function getDetalleFacId(){return self::$detalle_fac_id;}
    final public static function getFacturaId(){return self::$factura_id;}
    final public static function getBoletaEntId(){return self::$boleta_ent_id;}
    final public static function getTipoPrendaId(){return self::$tipo_prenda_id;}
    final public static function getCantidad(){return self::$cantidad;}
    final public static function getPesoKg(){return self::$peso_kg;}
    final public static function getTarifaAplicada(){return self::$tarifa_aplicada;}
    //metodos set
    final public static function setDetalleFacId($detalle_fac_id){self::$detalle_fac_id = $detalle_fac_id;}
    final public static function setFacturaId($factura_id){self::$factura_id = $factura_id;}
    final public static function setBoletaEntId($boleta_ent_id){self::$boleta_ent_id = $boleta_ent_id;}
    final public static function setTipoPrendaId($tipo_prenda_id){self::$tipo_prenda_id = $tipo_prenda_id;}
    final public static function setCantidad($cantidad){self::$cantidad = $cantidad;}
    final public static function setPesoKg($peso_kg){self::$peso_kg = $peso_kg;}
    final public static function setTarifaAplicada($tarifa_aplicada){self::$tarifa_aplicada = $tarifa_aplicada;}

    //CREATE: agregar un detalle a la factura
    final public static function post(){
        if(!sql::verificarRegistro('CALL sp_consultar_factura(:id)', ':id', self::getFacturaId())){
            return responseHTTP::status400('La factura no existe');
            //solo se pueden modificar facturas que siguen en estado Emitida
        }else if(!sql::verificarRegistro("SELECT factura_id FROM facturas WHERE factura_id = :id AND estado = 'Emitida'", ':id', self::getFacturaId())){
            return responseHTTP::status400('Solo se pueden agregar detalles a facturas en estado Emitida');
        }else if(!sql::verificarRegistro('SELECT boleta_ent_id FROM boletas_entrega WHERE boleta_ent_id = :id', ':id', self::getBoletaEntId())){
            return responseHTTP::status400('La boleta de entrega no existe');
        }else if(!sql::verificarRegistro('SELECT tipo_prenda_id FROM tipos_prenda WHERE tipo_prenda_id = :id AND activo = 1', ':id', self::getTipoPrendaId())){
            return responseHTTP::status400('El tipo de prenda no existe');
        }

        try {
            $con = self::getConnection();
            $query = "CALL sp_registrar_detalle_factura(:factura_id, :boleta_ent_id, :tipo_prenda_id, :cantidad, :peso_kg, :tarifa_aplicada)";
            $stmt = $con->prepare($query);
            $stmt->execute([
                ':factura_id' => self::getFacturaId(),
                ':boleta_ent_id' => self::getBoletaEntId(),
                ':tipo_prenda_id' => self::getTipoPrendaId(),
                ':cantidad' => self::getCantidad(),
                ':peso_kg' => self::getPesoKg(),
                ':tarifa_aplicada' => self::getTarifaAplicada()
            ]);

            if($stmt->rowCount() > 0){
                $res = responseHTTP::status201('El detalle se agrego a la factura exitosamente!');
                $res['data'] = $stmt->fetch(); //devolvemos el id generado
                return $res;
            }else{
                return responseHTTP::status500('Error al registrar el detalle!');
            }
        } catch (\PDOException $e) {
            error_log('detalleFacturaModel::post -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //READ: listar todos los detalles
    final public static function getAll(){
        $detalles = sql::consultar('CALL sp_listar_detalle_factura()');
        $res = responseHTTP::status200(count($detalles) > 0 ? 'Detalles encontrados' : 'No hay detalles registrados');
        $res['data'] = $detalles;
        return $res;
    }

    //READ: consultar un detalle por id
    final public static function getById($id){
        $detalle = sql::consultar('CALL sp_consultar_detalle_factura(:id)', [':id' => $id]);
        if(count($detalle) == 0){
            return responseHTTP::status404('El detalle no existe');
        }
        $res = responseHTTP::status200('Detalle encontrado');
        $res['data'] = $detalle[0];
        return $res;
    }

    //UPDATE: actualizar cantidad, peso y tarifa
    final public static function put(){
        if(!sql::verificarRegistro('CALL sp_consultar_detalle_factura(:id)', ':id', self::getDetalleFacId())){
            return responseHTTP::status404('El detalle no existe');
        }else if(!sql::verificarRegistro("SELECT d.detalle_fac_id FROM detalle_factura d INNER JOIN facturas f ON f.factura_id = d.factura_id WHERE d.detalle_fac_id = :id AND f.estado = 'Emitida'",
                 ':id', self::getDetalleFacId())){
            return responseHTTP::status400('Solo se pueden modificar detalles de facturas en estado Emitida');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_actualizar_detalle_factura(:detalle_fac_id, :cantidad, :peso_kg, :tarifa_aplicada)");
            $stmt->execute([
                ':detalle_fac_id' => self::getDetalleFacId(),
                ':cantidad' => self::getCantidad(),
                ':peso_kg' => self::getPesoKg(),
                ':tarifa_aplicada' => self::getTarifaAplicada()
            ]);
            return responseHTTP::status200('El detalle se actualizo exitosamente!');
        } catch (\PDOException $e) {
            error_log('detalleFacturaModel::put -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }

    //DELETE: eliminar un detalle (borrado logico: activo = 0, y se recalcula la factura)
    final public static function delete(){
        if(!sql::verificarRegistro('CALL sp_consultar_detalle_factura(:id)', ':id', self::getDetalleFacId())){
            return responseHTTP::status404('El detalle no existe');
        }else if(!sql::verificarRegistro("SELECT d.detalle_fac_id FROM detalle_factura d INNER JOIN facturas f ON f.factura_id = d.factura_id WHERE d.detalle_fac_id = :id AND f.estado = 'Emitida'",
                 ':id', self::getDetalleFacId())){
            return responseHTTP::status400('Solo se pueden eliminar detalles de facturas en estado Emitida');
        }

        try {
            $con = self::getConnection();
            $stmt = $con->prepare("CALL sp_eliminar_detalle_factura(:detalle_fac_id)");
            $stmt->execute([':detalle_fac_id' => self::getDetalleFacId()]);
            return responseHTTP::status200('El detalle se elimino exitosamente!');
        } catch (\PDOException $e) {
            error_log('detalleFacturaModel::delete -> '.$e);
            die(json_encode(responseHTTP::status500()));
        }
    }
}
