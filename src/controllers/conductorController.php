<?php

namespace App\controllers;

use App\config\accesoRol;
use App\models\conductorModel;

//MODULO 4: recurso conductor/ (solo consulta; G6 no define alta de conductores en P09)
class conductorController{
    private $method;
    private $route;
    private $params;
    private $data;
    private $headers;

    public function __construct($method,$route,$params,$data,$headers){
        $this->method = $method;
        $this->route = $route;
        $this->params = $params;
        $this->data = $data;
        $this->headers = $headers;
    }

    //CONSULTAR conductores (GET conductor/)
    final public function getAll($endpoint){
        if($this->method == 'get' && $endpoint == $this->route){
            accesoRol::validar($this->headers, [accesoRol::SUPERVISOR]); //CU12: lo usa el supervisor
            echo json_encode(conductorModel::getAll());
            exit;
        }
    }
}
