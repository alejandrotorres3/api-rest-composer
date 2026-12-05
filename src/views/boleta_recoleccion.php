<?php
//CU08 - Formato de impresion 1: Boleta Digital de Recoleccion (Entrada a Planta)
//Variables disponibles: $boleta (encabezado), $detalle (lineas), $firma (data URI o null)
if(!isset($boleta, $detalle)){ http_response_code(404); exit; } //solo se usa desde recoleccionController::imprimir
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$anio = date('Y', strtotime($boleta['fecha_hora']));
$tratamientos = array_unique(array_filter(array_column($detalle, 'tratamiento')));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title><?= $e($boleta['numero']) ?> - Boleta de recolección</title>
<style>
  body{font-family:"Courier New",monospace;font-size:13px;color:#000;max-width:720px;margin:24px auto;padding:0 16px}
  h1{font-size:16px;text-align:center;margin:0}
  .centro{text-align:center}
  hr{border:0;border-top:1px dashed #000;margin:10px 0}
  hr.doble{border-top:3px double #000}
  table{width:100%;border-collapse:collapse}
  th,td{text-align:left;padding:3px 4px}
  td.n,th.n{text-align:right}
  tfoot td{font-weight:bold;border-top:1px solid #000}
  .firma img{max-height:110px;border-bottom:1px solid #000}
  .hash{word-break:break-all;font-size:11px}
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
  <strong>BOLETA DIGITAL DE RECOLECCIÓN EN RUTA NO: <?= $e($boleta['numero']) ?></strong>
  <span class="estado"><?= $e(mb_strtoupper($boleta['estado'])) ?></span><br>
  Fecha/Hora: <?= $e(date('d/m/Y h:i A', strtotime($boleta['fecha_hora']))) ?><br>
  Ruta No: <?= $boleta['ruta_id'] ? $e('RUTA-'.mb_strtoupper($boleta['zona'] ?? '').'-'.str_pad($boleta['ruta_id'], 2, '0', STR_PAD_LEFT)) : 'N/D' ?>
  &nbsp; Placa: <?= $e($boleta['placa'] ?? 'N/D') ?><br>
  Conductor: <?= $e($boleta['conductor']) ?> (ID: C-<?= $e($boleta['conductor_id']) ?>)
  <hr>
  <strong>DATOS DEL CLIENTE:</strong><br>
  Cliente: <?= $e($boleta['cliente']) ?> (ID: CLI-<?= $e(str_pad($boleta['cliente_id'], 4, '0', STR_PAD_LEFT)) ?>)<br>
  Contrato: <?= $boleta['contrato_id'] ? $e('CON-'.$anio.'-'.str_pad($boleta['contrato_id'], 3, '0', STR_PAD_LEFT).' (Tarifa '.$boleta['tipo_tarifa'].')') : 'N/D' ?><br>
  Dirección: <?= $e($boleta['direccion']) ?>
  <hr>
  <strong>DETALLE DE PRENDAS RECOLECTADAS:</strong>
  <table>
    <thead><tr><th>CÓDIGO</th><th>TIPO PRENDA</th><th class="n">CANT. PIEZAS</th><th class="n">PESO (KG)</th></tr></thead>
    <tbody>
    <?php foreach($detalle as $d): ?>
      <tr>
        <td>PRD-<?= $e(str_pad($d['tipo_prenda_id'], 2, '0', STR_PAD_LEFT)) ?></td>
        <td><?= $e($d['tipo_prenda']) ?></td>
        <td class="n"><?= $e($d['cantidad']) ?></td>
        <td class="n"><?= $e(number_format((float)$d['peso_kg'], 2)) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="2">TOTALES RECOLECTADOS:</td>
      <td class="n"><?= $e($boleta['total_piezas']) ?> Piezas</td>
      <td class="n"><?= $e(number_format((float)$boleta['peso_total_kg'], 2)) ?> Kg</td></tr></tfoot>
  </table>
  <hr>
  OBSERVACIONES: <?= $e($boleta['observaciones'] ?: 'Ninguna') ?><br>
  TRATAMIENTO: <?= $e($tratamientos ? implode('; ', $tratamientos) : 'N/D') ?>
  <hr>
  <strong>FIRMA DIGITAL DEL CLIENTE:</strong><br>
  <?php if($firma): ?>
    <div class="firma"><img src="<?= $e($firma) ?>" alt="Firma del cliente"></div>
    <div class="hash">HASH VERIFICADOR: <?= $e($boleta['firma_hash']) ?></div>
    Recibido por: <?= $e($boleta['nombre_firmante']) ?><br>
    Fecha de firma: <?= $e(date('d/m/Y h:i A', strtotime($boleta['fecha_firma']))) ?><br>
    Orden de trabajo: <?= $e($boleta['orden_id'] ? 'OT-'.str_pad($boleta['orden_id'], 4, '0', STR_PAD_LEFT) : 'N/D') ?>
  <?php else: ?>
    <br>____________________________________ (Pendiente de firma)<br>
  <?php endif; ?>
  <hr>
  <div class="centro">--Calidad e Higiene Textil Garantizada--</div>
</body>
</html>
