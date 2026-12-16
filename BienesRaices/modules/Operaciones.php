<?php
/** Ventas, rentas y finalización de arrendamientos. */
requireRole(['admin','asistente']);
require_once __DIR__.'/../includes/gestion.php';
$pdo = getDB();
$error = '';
$files = [];
function guardarComprobante(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0)>10*1024*1024) throw new RuntimeException('Adjunta el comprobante solicitado, de máximo 10 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    if (!isset($types[$mime])) throw new RuntimeException('El comprobante debe ser PDF, JPG o PNG.');
    $name=bin2hex(random_bytes(20)).'.'.$types[$mime];
    if (!move_uploaded_file($file['tmp_name'],dirname(__DIR__).'/storage/private/'.$name)) throw new RuntimeException('No se pudo guardar el comprobante.');
    return $name;
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    try {
        $action=$_POST['accion'] ?? 'guardar';
        if ($action==='generar_contrato') {
            $kind=$_POST['tipo_contrato'] ?? ''; $id=(int)($_POST['operacion_id'] ?? 0);
            if (!in_array($kind,['renta','venta'],true) || $id<1) throw new RuntimeException('Selecciona una operación válida.');
            $table=$kind==='renta'?'rentas':'ventas';
            $pdo->beginTransaction();
            $stmt=$pdo->prepare("SELECT * FROM $table WHERE id=? FOR UPDATE"); $stmt->execute([$id]); $operation=$stmt->fetch();
            if (!$operation) throw new RuntimeException('La operación no existe.');
            if (!$operation['contrato_texto']) {
                $stmt=$pdo->prepare('SELECT * FROM inmuebles WHERE id=?'); $stmt->execute([$operation['inmueble_id']]); $property=$stmt->fetch();
                $stmt=$pdo->prepare('SELECT * FROM clientes WHERE id=?'); $stmt->execute([$operation['cliente_id']]); $client=$stmt->fetch();
                if (!$property || !$client) throw new RuntimeException('Faltan datos de la operación.');
                $operation['referencia_pago']=$operation['referencia_pago'] ?? '';
                $contract=$kind==='renta'?contratoRenta($property,$client,$operation,currentUser()['nombre']):contratoVenta($property,$client,$operation,currentUser()['nombre']);
                $pdo->prepare("UPDATE $table SET contrato_texto=? WHERE id=?")->execute([$contract,$id]);
            }
            $pdo->commit();
            $_SESSION['contrato_descarga']=['tipo'=>$kind,'id'=>$id];
            flash('Contrato de texto generado.');
        } elseif ($action==='renovar') {
            $id=(int)($_POST['renta_id'] ?? 0);
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('SELECT r.*,i.estado AS estado_inmueble FROM rentas r JOIN inmuebles i ON i.id=r.inmueble_id WHERE r.id=? FOR UPDATE');
            $stmt->execute([$id]); $rental=$stmt->fetch();
            if (!$rental || $rental['estado']!=='vigente' || $rental['estado_inmueble']!=='rentado') throw new RuntimeException('Solo se puede renovar una renta vigente.');
            $stmt=$pdo->prepare('SELECT * FROM renovaciones_renta WHERE renta_id=? ORDER BY numero DESC LIMIT 1');
            $stmt->execute([$id]); $last=$stmt->fetch();
            if ($last && $last['fecha_inicio']>date('Y-m-d')) throw new RuntimeException('Ya hay una renovación programada para esta renta.');
            $number=$last?(int)$last['numero']+1:1;
            $months=(int)$rental['meses'];
            $start=aniversarioRenta($rental['fecha_inicio'],$months+12*($number-1))->format('Y-m-d');
            $end=aniversarioRenta($rental['fecha_inicio'],$months+12*$number)->modify('-1 day')->format('Y-m-d');
            $stmt=$pdo->prepare('SELECT * FROM inmuebles WHERE id=?'); $stmt->execute([$rental['inmueble_id']]); $property=$stmt->fetch();
            $stmt=$pdo->prepare('SELECT * FROM clientes WHERE id=?'); $stmt->execute([$rental['cliente_id']]); $client=$stmt->fetch();
            if (!$property || !$client) throw new RuntimeException('Faltan datos de la renta.');
            $terms=['fecha_inicio'=>$start,'meses'=>12,'renta_mensual'=>$rental['renta_mensual'],'deposito'=>$rental['deposito']];
            $contract="RENOVACIÓN N.º {$number} DE ARRENDAMIENTO\nRenta original n.º {$id}\nPeríodo renovado del {$start} al {$end}.\n\n".contratoRenta($property,$client,$terms,currentUser()['nombre']);
            $pdo->prepare('INSERT INTO renovaciones_renta(renta_id,numero,fecha_inicio,fecha_fin,contrato_texto) VALUES(?,?,?,?,?)')->execute([$id,$number,$start,$end,$contract]);
            $renewalId=(int)$pdo->lastInsertId();
            $pdo->commit();
            $_SESSION['contrato_descarga']=['tipo'=>'renovacion','id'=>$renewalId];
            flash('Renovación de 12 meses registrada. El documento está disponible para descargar.');
        } elseif ($action==='finalizar') {
            $id=(int)($_POST['renta_id'] ?? 0);
            $end=$_POST['fecha_fin'] ?? date('Y-m-d');
            $date=DateTime::createFromFormat('!Y-m-d',$end);
            if (!$date || $date->format('Y-m-d')!==$end || $end>date('Y-m-d')) throw new RuntimeException('Indica una fecha de finalización válida.');
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('SELECT r.*,i.estado AS estado_inmueble FROM rentas r JOIN inmuebles i ON i.id=r.inmueble_id WHERE r.id=? FOR UPDATE');
            $stmt->execute([$id]); $rental=$stmt->fetch();
            if (!$rental || $rental['estado']!=='vigente' || $end<$rental['fecha_inicio']) throw new RuntimeException('La renta no está vigente o la fecha es anterior al inicio.');
            $pdo->prepare("UPDATE rentas SET estado='finalizada',fecha_fin=? WHERE id=?")->execute([$end,$id]);
            if ($rental['estado_inmueble']==='rentado') $pdo->prepare("UPDATE inmuebles SET estado='disponible' WHERE id=?")->execute([$rental['inmueble_id']]);
            $pdo->commit();
            flash('Renta finalizada. Se conservó el historial.');
        } elseif ($action==='guardar') {
            $type=$_POST['tipo'] ?? '';
            $propertyId=(int)($_POST['inmueble_id'] ?? 0);
            $clientId=(int)($_POST['cliente_id'] ?? 0);
            if (!in_array($type,['renta','venta'],true) || $propertyId<1 || $clientId<1) throw new RuntimeException('Selecciona la operación, propiedad y cliente.');
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('SELECT * FROM inmuebles WHERE id=? FOR UPDATE'); $stmt->execute([$propertyId]); $property=$stmt->fetch();
            if (!$property || !$property['activo'] || $property['estado']!=='disponible' || $property['modalidad']!==$type) throw new RuntimeException('La propiedad no está disponible para esa operación.');
            $stmt=$pdo->prepare('SELECT * FROM clientes WHERE id=? AND activo=1'); $stmt->execute([$clientId]); $client=$stmt->fetch();
            if (!$client) throw new RuntimeException('Selecciona un cliente activo.');
            if ($type==='renta') {
                if (!$client['identificacion_archivo'] || !$client['identificacion']) throw new RuntimeException('Agrega la identificación del inquilino en Clientes antes de rentar.');
                $monthly=filter_var($_POST['renta_mensual'] ?? '',FILTER_VALIDATE_FLOAT);
                $deposit=filter_var($_POST['deposito'] ?? '',FILTER_VALIDATE_FLOAT);
                $months=12;
                $start=$_POST['fecha_inicio'] ?? '';
                $date=DateTime::createFromFormat('!Y-m-d',$start);
                $income=$_POST['tipo_ingresos'] ?? '';
                if ($monthly===false || $monthly<=0 || $deposit===false || $deposit<0 || $months===false || $months<1 || $months>120 || !$date || $date->format('Y-m-d')!==$start || !in_array($income,['nomina','aval_bancario','contrato_laboral'],true)) throw new RuntimeException('Revisa los datos de la renta y la forma de comprobar ingresos.');
                $files[]=guardarComprobante($_FILES['comprobante_ingresos'] ?? []);
                $data=['fecha_inicio'=>$start,'renta_mensual'=>$monthly,'deposito'=>$deposit,'meses'=>$months];
                $contract=contratoRenta($property,$client,$data,currentUser()['nombre']);
                $pdo->prepare('INSERT INTO rentas(inmueble_id,cliente_id,fecha_inicio,meses,renta_mensual,deposito,notas,contrato_texto) VALUES(?,?,?,?,?,?,?,?)')->execute([$propertyId,$clientId,$start,$months,$monthly,$deposit,trim($_POST['notas'] ?? ''),$contract]);
                $rentalId=(int)$pdo->lastInsertId();
                $operationId=$rentalId;
                $pdo->prepare('INSERT INTO documentos_renta(renta_id,tipo,ruta_privada,nombre_original) VALUES(?,?,?,?)')->execute([$rentalId,$income,$files[0],basename($_FILES['comprobante_ingresos']['name'])]);
                $status='rentado';
            } else {
                $price=filter_var($_POST['precio_final'] ?? '',FILTER_VALIDATE_FLOAT);
                $dateText=$_POST['fecha_compra'] ?? '';
                $date=DateTime::createFromFormat('!Y-m-d',$dateText);
                if ($price===false || $price<=0 || !$date || $date->format('Y-m-d')!==$dateText) throw new RuntimeException('Indica el precio y una fecha de compra válida.');
                $files[]=guardarComprobante($_FILES['comprobante_pago'] ?? []);
                $reference=trim($_POST['referencia_pago'] ?? '');
                $contract=contratoVenta($property,$client,['precio_final'=>$price,'fecha_compra'=>$dateText,'referencia_pago'=>$reference],currentUser()['nombre']);
                $pdo->prepare('INSERT INTO ventas(inmueble_id,cliente_id,precio_final,fecha_compra,referencia_pago,ruta_comprobante,notas,contrato_texto) VALUES(?,?,?,?,?,?,?,?)')->execute([$propertyId,$clientId,$price,$dateText,$reference,$files[0],trim($_POST['notas'] ?? ''),$contract]);
                $operationId=(int)$pdo->lastInsertId();
                $status='vendido';
            }
            $pdo->prepare('UPDATE inmuebles SET estado=? WHERE id=?')->execute([$status,$propertyId]);
            $pdo->commit();
            $_SESSION['contrato_descarga']=['tipo'=>$type,'id'=>$operationId];
            flash('Operación guardada. El contrato de texto está disponible en el historial.');
        } else throw new RuntimeException('Acción desconocida.');
        header('Location: ?p=operaciones'); exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($files as $file) @unlink(dirname(__DIR__).'/storage/private/'.$file);
        $error=$e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'No se pudo guardar la operación.';
    }
}
$properties=$pdo->query("SELECT id,titulo,modalidad,precio FROM inmuebles WHERE activo=1 AND estado='disponible' ORDER BY titulo")->fetchAll();
$clients=$pdo->query('SELECT id,nombre,apellidos,identificacion_archivo FROM clientes WHERE activo=1 ORDER BY apellidos,nombre')->fetchAll();
$rentals=$pdo->query("SELECT r.*,i.titulo,c.nombre,c.apellidos,(SELECT d.id FROM documentos_renta d WHERE d.renta_id=r.id AND d.tipo IN ('nomina','aval_bancario','contrato_laboral') LIMIT 1) AS income_doc_id,(SELECT d.id FROM documentos_renta d WHERE d.renta_id=r.id AND d.tipo='contrato_renta' LIMIT 1) AS old_contract_id FROM rentas r JOIN inmuebles i ON i.id=r.inmueble_id JOIN clientes c ON c.id=r.cliente_id ORDER BY r.creado_en DESC")->fetchAll();
$renewals=[];
foreach ($pdo->query('SELECT id,renta_id,numero,fecha_inicio,fecha_fin FROM renovaciones_renta ORDER BY numero')->fetchAll() as $renewal) {
    $renewals[(int)$renewal['renta_id']][]=$renewal;
}
$sales=$pdo->query('SELECT v.*,i.titulo,c.nombre,c.apellidos FROM ventas v JOIN inmuebles i ON i.id=v.inmueble_id JOIN clientes c ON c.id=v.cliente_id ORDER BY v.creado_en DESC')->fetchAll();
$download=$_SESSION['contrato_descarga'] ?? null;
unset($_SESSION['contrato_descarga']);
startLayout('Operaciones');
?>
<div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div><h1>Operaciones</h1>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<?php if ($download && in_array($download['tipo'],['renta','venta','renovacion'],true)): ?>
<p>Tu contrato está listo. <a class="button small" id="descargarContrato" download href="?p=documento&amp;tipo=<?= h($download['tipo']) ?>&amp;id=<?= (int)$download['id'] ?>&amp;archivo=contrato">Descargar contrato TXT</a></p>
<script>document.getElementById('descargarContrato').click();</script>
<?php endif; ?>
<form class="formgrid" method="post" enctype="multipart/form-data" id="operationForm">
    <?= csrfField() ?><input type="hidden" name="accion" value="guardar">
    <label>Tipo<select name="tipo" id="operationType"><option value="renta">Renta</option><option value="venta">Venta</option></select></label>
    <label>Propiedad<select name="inmueble_id" id="propertySelect" required><option value="">Selecciona</option><?php foreach ($properties as $p): ?><option value="<?= (int)$p['id'] ?>" data-mode="<?= h($p['modalidad']) ?>" data-price="<?= h($p['precio']) ?>"><?= h($p['titulo'].' · '.ucfirst($p['modalidad'])) ?></option><?php endforeach; ?></select></label>
    <label>Cliente<select name="cliente_id" required><option value="">Selecciona</option><?php foreach ($clients as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['apellidos'].', '.$c['nombre']) ?></option><?php endforeach; ?></select></label>
    <div class="rentalFields">
        <label>Fecha de inicio<input type="date" name="fecha_inicio" value="<?= date('Y-m-d') ?>"></label>
        <label>Renta mensual (MXN)<input type="number" name="renta_mensual" min="1" step="0.01"></label>
        <label>Depósito (MXN)<input type="number" name="deposito" min="0" step="0.01" value="10000"></label>
        <label>Duración del contrato<input value="12 meses" readonly></label>
        <label>Comprobar ingresos<select name="tipo_ingresos"><option value="nomina">Nómina</option><option value="aval_bancario">Aval bancario</option><option value="contrato_laboral">Contrato de trabajo</option></select></label>
        <label>Comprobante de ingresos<input type="file" name="comprobante_ingresos" accept=".pdf,.jpg,.jpeg,.png"></label>
    </div>
    <div class="saleFields" hidden>
        <label>Fecha de compra<input type="date" name="fecha_compra" value="<?= date('Y-m-d') ?>"></label>
        <label>Precio final (MXN)<input type="number" name="precio_final" min="1" step="0.01"></label>
        <label>Referencia de pago<input name="referencia_pago"></label>
        <label>Comprobante de pago<input type="file" name="comprobante_pago" accept=".pdf,.jpg,.jpeg,.png"></label>
    </div>
    <label class="wide">Notas<textarea name="notas" rows="2"></textarea></label>
    <button>Guardar operación</button>
</form>
<h2>Rentas</h2><div class="tablewrap"><table><tr><th>Propiedad</th><th>Inquilino</th><th>Inicio</th><th>Renta mensual</th><th>Estado</th><th>Documentos y acciones</th></tr>
<?php foreach ($rentals as $r): ?><tr><td><?= h($r['titulo']) ?></td><td><?= h($r['nombre'].' '.$r['apellidos']) ?></td><td><?= h($r['fecha_inicio']) ?></td><td>$<?= number_format((float)$r['renta_mensual'],2) ?></td><td><?= h($r['estado']) ?> <?= h($r['fecha_fin'] ?? '') ?>
<?php $periods=$renewals[(int)$r['id']] ?? []; $last=$periods ? end($periods) : null;
$expiry=$last['fecha_fin'] ?? aniversarioRenta($r['fecha_inicio'],(int)$r['meses'])->modify('-1 day')->format('Y-m-d'); ?>
<br><small>Plazo hasta <?= h($expiry) ?></small>
</td><td class="rowactions">
<?php if ($r['contrato_texto']): ?><a class="button secondary small" href="?p=documento&amp;tipo=renta&amp;id=<?= (int)$r['id'] ?>&amp;archivo=contrato">Descargar contrato TXT</a><?php else: ?>
<form method="post"><?= csrfField() ?><input type="hidden" name="accion" value="generar_contrato"><input type="hidden" name="tipo_contrato" value="renta"><input type="hidden" name="operacion_id" value="<?= (int)$r['id'] ?>"><button class="small">Generar contrato TXT</button></form>
<?php if ($r['old_contract_id']): ?><a class="button secondary small" href="?p=documento&amp;tipo=renta&amp;id=<?= (int)$r['id'] ?>&amp;doc_id=<?= (int)$r['old_contract_id'] ?>">Contrato anterior</a><?php endif; endif; ?>
<?php if ($r['income_doc_id']): ?><a class="button secondary small" href="?p=documento&amp;tipo=renta&amp;id=<?= (int)$r['id'] ?>&amp;doc_id=<?= (int)$r['income_doc_id'] ?>">Ingresos</a><?php endif; ?>
<?php foreach ($periods as $period): ?>
<p><a class="button secondary small" href="?p=documento&amp;tipo=renovacion&amp;id=<?= (int)$period['id'] ?>">Renovación <?= (int)$period['numero'] ?> TXT</a>
<small><?= h($period['fecha_inicio']) ?> a <?= h($period['fecha_fin']) ?></small></p>
<?php endforeach; ?>
<?php if ($r['estado']==='vigente' && (!$last || $last['fecha_inicio']<=date('Y-m-d'))): ?>
<form method="post" onsubmit="return confirm('¿Registrar una renovación por 12 meses con la misma renta y depósito?')">
<?= csrfField() ?><input type="hidden" name="accion" value="renovar"><input type="hidden" name="renta_id" value="<?= (int)$r['id'] ?>">
<button class="small">Renovar 12 meses</button></form>
<?php endif; ?>
<?php if ($r['estado']==='vigente'): ?><form method="post" onsubmit="return confirm('¿Finalizar esta renta?')"><?= csrfField() ?><input type="hidden" name="accion" value="finalizar"><input type="hidden" name="renta_id" value="<?= (int)$r['id'] ?>"><label>Fecha de salida<input type="date" name="fecha_fin" value="<?= date('Y-m-d') ?>" required></label><button class="small">Desalquilar</button></form><?php endif; ?>
</td></tr><?php endforeach; ?></table></div>
<h2>Ventas</h2><div class="tablewrap"><table><tr><th>Propiedad</th><th>Comprador</th><th>Fecha</th><th>Precio</th><th>Documentos</th></tr>
<?php foreach ($sales as $s): ?><tr><td><?= h($s['titulo']) ?></td><td><?= h($s['nombre'].' '.$s['apellidos']) ?></td><td><?= h($s['fecha_compra']) ?></td><td>$<?= number_format((float)$s['precio_final'],2) ?></td><td class="rowactions">
<?php if ($s['contrato_texto']): ?><a class="button secondary small" href="?p=documento&amp;tipo=venta&amp;id=<?= (int)$s['id'] ?>&amp;archivo=contrato">Descargar contrato TXT</a><?php else: ?>
<form method="post"><?= csrfField() ?><input type="hidden" name="accion" value="generar_contrato"><input type="hidden" name="tipo_contrato" value="venta"><input type="hidden" name="operacion_id" value="<?= (int)$s['id'] ?>"><button class="small">Generar contrato TXT</button></form>
<?php if ($s['ruta_contrato']): ?><a class="button secondary small" href="?p=documento&amp;tipo=venta&amp;id=<?= (int)$s['id'] ?>&amp;archivo=contrato">Contrato anterior</a><?php endif; endif; ?>
<?php if ($s['ruta_comprobante']): ?><a class="button secondary small" href="?p=documento&amp;tipo=venta&amp;id=<?= (int)$s['id'] ?>&amp;archivo=pago">Comprobante de pago</a><?php endif; ?></td></tr><?php endforeach; ?></table></div>
<script>
const type=document.getElementById('operationType'), props=document.getElementById('propertySelect');
function updateFields(){
    const rental=type.value==='renta';
    for(const [selector,enabled] of [['.rentalFields',rental],['.saleFields',!rental]]){
        const group=document.querySelector(selector); group.hidden=!enabled;
        group.querySelectorAll('input,select').forEach(el=>{el.disabled=!enabled; el.required=enabled && !['referencia_pago'].includes(el.name);});
    }
    Array.from(props.options).forEach(o=>{if(o.value){o.hidden=o.dataset.mode!==type.value; o.disabled=o.hidden;}});
    if(props.selectedOptions[0]?.disabled) props.value='';
}
type.addEventListener('change',updateFields);
props.addEventListener('change',()=>{const price=props.selectedOptions[0]?.dataset.price; if(price) document.querySelector(type.value==='renta'?'[name=renta_mensual]':'[name=precio_final]').value=price;});
updateFields();
</script>
<?php endLayout(); ?>
