<?php
//RECURSO LOTE - MODULO 3: Lotes de lavado y control de produccion (CU09, CU10, CU11)
//Responsable: Maria Rosaura Escobar Benitez
use App\controllers\loteController; //clase controlador del modulo 3
use App\config\responseHTTP;

$method = strtolower($_SERVER['REQUEST_METHOD']); //metodo de la peticion en minusculas
$data = json_decode(file_get_contents('php://input'), true); //body JSON como array asociativo
$route = $_GET['route']; //ruta de la peticion, ej: lote/etapa/5/
$params = explode('/', $_GET['route']); //separamos la ruta: ['lote','etapa','5','']
$headers = getallheaders(); //cabeceras (Authorization: Bearer <token>)

$lote = new loteController($method, $route, $params, $data, $headers);

switch($method){
    case 'get':
        //(las rutas con nombre van antes de getById para que no se confundan con un id)
        $lote->getMaquinas('lote/maquinas/');                    //P07: maquinas con su estado y horas
        $lote->getOrdenesPendientes('lote/ordenes-pendientes/'); //P07: ordenes que faltan lavar
        $lote->getCiclos('lote/ciclos/');                        //P07: lista de lotes con consumos
        $lote->getControl('lote/control/');                      //P08: ordenes en proceso y etapas
        $lote->getAll('lote/'); //listar lotes
        $lote->getById();       //lote/{id}/ -> lote con sus ordenes y etapas
        break;
    case 'post':
        $lote->postAsignarOrden('lote/asignar-orden/'); //CU09 asignar orden a lote
        $lote->postConsumo('lote/consumo-costo/');      //CU10 consumo del ciclo y costo
        $lote->postEtapa('lote/etapa/');                //CU11 etapa o reproceso
        $lote->postCiclo('lote/ciclo/');                //P07: registrar ciclo (crea el lote completo)
        $lote->postIniciarEtapa('lote/etapa/iniciar/'); //P08: iniciar etapa
        break;
    case 'put':
        $lote->putEtapa(); //lote/etapa/{id}/ -> editar la etapa completa
        break;
    case 'patch':
        $lote->patchFinalizarEtapa(); //P08: lote/etapa/{id}/finalizar/
        $lote->patchEtapa(); //lote/etapa/{id}/ -> cambiar solo el estado
        break;
    case 'delete':
        $lote->deleteEtapa(); //lote/etapa/{id}/ -> eliminar etapa
        break;
    default:
        echo json_encode(responseHTTP::status404('Metodo no permitido!'));
        exit;
}

echo json_encode(responseHTTP::status404()); //si la ruta no coincide con ningun endpoint
