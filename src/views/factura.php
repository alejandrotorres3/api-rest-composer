<?php
//P11 y P13 - Formato de impresion 3: Factura mensual
//Variables disponibles: $factura (encabezado), $detalle (servicios), $reclamos (descontados)
if(!isset($factura, $detalle, $reclamos)){ http_response_code(404); exit; } //solo se usa desde facturacionModel::mostrarImpresion
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$l = fn($n) => 'L '.number_format((float)$n, 2); //montos en lempiras
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : 'N/D';
$meses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$numero = 'FAC-'.$factura['periodo_anio'].'-'.str_pad($factura['factura_id'], 4, '0', STR_PAD_LEFT);
$porKilo = $factura['tipo_tarifa'] === 'Por kilogramo';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title><?= $e($numero) ?> - Factura</title>
<style>
  body{font-family:"Courier New",monospace;font-size:13px;color:#000;max-width:760px;margin:24px auto;padding:0 16px}
  h1{font-size:16px;text-align:center;margin:0}
  .centro{text-align:center}
  hr{border:0;border-top:1px dashed #000;margin:10px 0}
  hr.doble{border-top:3px double #000}
  table{width:100%;border-collapse:collapse}
  th,td{text-align:left;padding:3px 4px}
  td.n,th.n{text-align:right}
  thead th{border-bottom:1px solid #000}
  .totales{width:auto;margin-left:auto}
  .totales td{padding:2px 6px}
  .totales tr.total td{font-weight:bold;border-top:1px solid #000;font-size:14px}
  .estado{display:inline-block;border:1px solid #000;padding:1px 6px}
  .acciones{text-align:center;margin:18px 0}
  @media print{.acciones{display:none} body{margin:0}}
</style>
</head>
<body>
  <div class="acciones"><button onclick="window.print()">Imprimir / Guardar como PDF</button></div>

  <h1>LAVANDERÍA INDUSTRIAL S.A. DE C.V.</h1>
  <div class="centro">RTN: 08019012345678 - Tel: (504) 9327-2347<br>Tegucigalpa, Honduras - facturacion@lavanderia.hn</div>
  <hr class="doble">
  <strong>FACTURA NO: <?= $e($numero) ?></strong>
  <span class="estado"><?= $e(mb_strtoupper($factura['estado'])) ?></span><br>
  Período facturado: <?= $e($meses[$factura['periodo_mes'] - 1].' '.$factura['periodo_anio']) ?><br>
  Fecha de emisión: <?= $e($fecha($factura['fecha_emision'])) ?> &nbsp; Fecha de vencimiento: <?= $e($fecha($factura['fecha_vencimiento'])) ?>
  <hr>
  <strong>DATOS DEL CLIENTE:</strong><br>
  Cliente: <?= $e($factura['cliente']) ?> (ID: CLI-<?= $e(str_pad($factura['cliente_id'], 4, '0', STR_PAD_LEFT)) ?>)<br>
  RTN: <?= $e($factura['rtn']) ?><br>
  Dirección: <?= $e($factura['direccion']) ?><br>
  Contrato: CON-<?= $e($factura['periodo_anio'].'-'.str_pad($factura['contrato_id'], 3, '0', STR_PAD_LEFT)) ?> (Tarifa <?= $e($factura['tipo_tarifa']) ?>)
  &nbsp; Días de crédito: <?= $e($factura['dias_credito']) ?>
  <hr>
  <strong>DETALLE DE SERVICIOS:</strong>
  <table>
    <thead><tr><th>FECHA</th><th>ENTREGA</th><th>PRENDA</th><th class="n">CANT.</th><th class="n">PESO (KG)</th><th class="n">TARIFA</th><th class="n">MONTO</th></tr></thead>
    <tbody>
    <?php foreach($detalle as $d): ?>
      <tr>
        <td><?= $e($fecha($d['fecha_entrega'])) ?></td>
        <td>#<?= $e($d['boleta_ent_id']) ?></td>
        <td><?= $e($d['prenda']) ?></td>
        <td class="n"><?= $e($d['cantidad']) ?></td>
        <td class="n"><?= $e(number_format((float)$d['peso_kg'], 2)) ?></td>
        <td class="n"><?= $e($l($d['tarifa_aplicada'])) ?><?= $porKilo ? '/kg' : '/pza' ?></td>
        <td class="n"><?= $e($l($d['monto'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if(count($detalle) == 0): ?>
      <tr><td colspan="7" class="centro">Sin servicios</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  <?php if(count($reclamos) > 0): ?>
    <hr>
    <strong>RECLAMOS DESCONTADOS:</strong>
    <table>
      <tbody>
      <?php foreach($reclamos as $r): ?>
        <tr>
          <td>Reclamo #<?= $e($r['reclamo_id']) ?> - <?= $e($r['tipo_reclamo']) ?> (<?= $e($r['cantidad']) ?> <?= $e($r['prenda']) ?>)</td>
          <td class="n">- <?= $e($l($r['monto_compensacion'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <hr>
  <table class="totales">
    <tr><td>SUBTOTAL:</td><td class="n"><?= $e($l($factura['subtotal'])) ?></td></tr>
    <tr><td>DESCUENTO POR RECLAMOS:</td><td class="n">- <?= $e($l($factura['descuento_reclamos'])) ?></td></tr>
    <tr><td>ISV 15%:</td><td class="n"><?= $e($l($factura['impuesto'])) ?></td></tr>
    <tr class="total"><td>TOTAL A PAGAR:</td><td class="n"><?= $e($l($factura['total'])) ?></td></tr>
  </table>
  <hr>
  <div class="centro">Pague antes del <?= $e($fecha($factura['fecha_vencimiento'])) ?>. ¡Gracias por su preferencia!<br>--Calidad e Higiene Textil Garantizada--</div>
</body>
</html>
