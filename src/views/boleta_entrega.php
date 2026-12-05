<?php
//P09 - Formato de impresion 2: Boleta de Entrega con cuadro comparativo
//Variables disponibles: $boleta (encabezado), $filas (una por prenda), $firma (data URI o null)
if(!isset($boleta, $filas)){ http_response_code(404); exit; } //solo se usa desde entregaController::getImprimir
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
//numero de la boleta de recoleccion igual que en el formato 1 (BOL-AAAA-0000)
$numRec = 'BOL-'.date('Y', strtotime($boleta['fecha_recoleccion'])).'-'.str_pad($boleta['boleta_rec_id'], 4, '0', STR_PAD_LEFT);
$numEnt = 'ENT-'.date('Y', strtotime($boleta['fecha_hora'])).'-'.str_pad($boleta['boleta_ent_id'], 4, '0', STR_PAD_LEFT);
//totales del cuadro
$tRecibido = array_sum(array_column($filas, 'cant_recibida'));
$tEntregado = array_sum(array_column($filas, 'cant_entregada'));
$tDiferencia = $tRecibido - $tEntregado;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title><?= $e($numEnt) ?> - Boleta de entrega</title>
<style>
  body{font-family:"Courier New",monospace;font-size:13px;color:#000;max-width:720px;margin:24px auto;padding:0 16px}
  h1{font-size:16px;text-align:center;margin:0}
  .centro{text-align:center}
  hr{border:0;border-top:1px dashed #000;margin:10px 0}
  hr.doble{border-top:3px double #000}
  table{width:100%;border-collapse:collapse}
  th,td{text-align:left;padding:3px 4px}
  td.n,th.n{text-align:right}
  thead th{border-bottom:1px solid #000}
  tfoot td{font-weight:bold;border-top:1px solid #000}
  .firma img{max-height:110px;border-bottom:1px solid #000}
  .estado{display:inline-block;border:1px solid #000;padding:1px 6px}
  .acciones{text-align:center;margin:18px 0}
  @media print{.acciones{display:none} body{margin:0}}
</style>
</head>
<body>
  <div class="acciones"><button onclick="window.print()">Imprimir / Guardar como PDF</button></div>

  <h1>LAVANDERÍA INDUSTRIAL S.A. DE C.V.</h1>
  <div class="centro">RTN: 08019012345678 - Tel: (504) 9327-2347</div>
  <hr class="doble">
  <strong>BOLETA DE ENTREGA NO: <?= $e($numEnt) ?></strong>
  <span class="estado"><?= $e(mb_strtoupper($boleta['estado'])) ?></span><br>
  Referencia boleta de recolección: <?= $e($numRec) ?> (Orden OT-<?= $e(str_pad($boleta['orden_id'], 4, '0', STR_PAD_LEFT)) ?>)<br>
  Fecha de entrega: <?= $e(date('d/m/Y h:i A', strtotime($boleta['fecha_hora']))) ?><br>
  Ruta: <?= $e($boleta['nombre_ruta']) ?>
  <hr>
  <strong>DATOS DEL CLIENTE:</strong><br>
  Cliente: <?= $e($boleta['cliente']) ?> (ID: CLI-<?= $e(str_pad($boleta['cliente_id'], 4, '0', STR_PAD_LEFT)) ?>)<br>
  Dirección: <?= $e($boleta['direccion']) ?>
  <hr>
  <strong>CUADRO COMPARATIVO DE PRENDAS:</strong>
  <table>
    <thead><tr><th>PRENDA</th><th class="n">RECIBIDO</th><th class="n">ENTREGADO</th><th class="n">DIFERENCIA</th><th>ESTADO</th></tr></thead>
    <tbody>
    <?php foreach($filas as $f): ?>
      <tr>
        <td><?= $e($f['tipo_prenda']) ?></td>
        <td class="n"><?= $e($f['cant_recibida']) ?></td>
        <td class="n"><?= $e($f['cant_entregada']) ?></td>
        <td class="n"><?= $e($f['diferencia']) ?></td>
        <td><?= (int)$f['diferencia'] === 0 ? 'CONCILIADO' : 'DIFERENCIA' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td>TOTALES:</td>
      <td class="n"><?= $e($tRecibido) ?></td>
      <td class="n"><?= $e($tEntregado) ?></td>
      <td class="n"><?= $e($tDiferencia) ?></td>
      <td><?= $tDiferencia === 0 ? 'CONCILIADO' : 'DIFERENCIA' ?></td></tr></tfoot>
  </table>
  <hr>
  OBSERVACIONES: <?= $e($boleta['observacion'] ?: 'Ninguna') ?>
  <hr>
  <strong>FIRMA DEL CLIENTE (RECIBIDO CONFORME):</strong><br>
  <?php if($firma): ?>
    <div class="firma"><img src="<?= $e($firma) ?>" alt="Firma del cliente"></div>
  <?php else: ?>
    <br><br>____________________________________<br>
  <?php endif; ?>
  Nombre y firma
  <hr>
  <div class="centro">--Calidad e Higiene Textil Garantizada--</div>
</body>
</html>
