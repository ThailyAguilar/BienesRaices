<?php
/** Operación segura de renta o venta con sus documentos de respaldo. */
requireRole(['admin','asistente']);
$pdo = getDB();
$error = '';
$uploadedFiles = [];

function savePrivateFile(string $field): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Adjunta todos los documentos solicitados.');
    }
    $file = $_FILES[$field];
    if ($file['size'] > 10 * 1024 * 1024) {
        throw new RuntimeException('Cada documento debe pesar máximo 10 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Los documentos deben ser PDF, JPG o PNG.');
    }
    $name = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
    $folder = dirname(__DIR__) . '/storage/private';
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $name)) {
        throw new RuntimeException('No se pudo guardar uno de los documentos.');
    }
    return ['path'=>$name, 'original'=>basename($file['name'])];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $propertyId = (int)($_POST['inmueble_id'] ?? 0);
    $clientId = (int)($_POST['cliente_id'] ?? 0);
    $type = $_POST['tipo'] ?? '';
    try {
        if (!in_array($type, ['renta','venta'], true) || $propertyId < 1 || $clientId < 1) {
            throw new RuntimeException('Selecciona la operación, la propiedad y el cliente.');
        }
        $pdo->beginTransaction();
        $check = $pdo->prepare('SELECT modalidad,estado FROM inmuebles WHERE id=? FOR UPDATE');
        $check->execute([$propertyId]);
        $property = $check->fetch();
        if (!$property || $property['estado'] !== 'disponible' || $property['modalidad'] !== $type) {
            throw new RuntimeException('La propiedad no está disponible para esa operación.');
        }
        $clientCheck = $pdo->prepare('SELECT id FROM clientes WHERE id=?');
        $clientCheck->execute([$clientId]);
        if (!$clientCheck->fetch()) {
            throw new RuntimeException('Selecciona un cliente válido.');
        }

        if ($type === 'renta') {
            $monthlyRent = filter_var($_POST['renta_mensual'] ?? '', FILTER_VALIDATE_FLOAT);
            $deposit = filter_var($_POST['deposito'] ?? '', FILTER_VALIDATE_FLOAT);
            $months = filter_var($_POST['meses'] ?? '', FILTER_VALIDATE_INT);
            $incomeType = $_POST['tipo_ingresos'] ?? '';
            $startDate = DateTime::createFromFormat('Y-m-d', $_POST['fecha_inicio'] ?? '');
            if ($monthlyRent === false || $monthlyRent <= 0 || $deposit === false || $deposit < 0 || $months === false || $months < 1 || $months > 120 || !$startDate || !in_array($incomeType,['nomina','aval_bancario','contrato_laboral'],true)) {
                throw new RuntimeException('Revisa la fecha, el plazo, la renta, el depósito y la forma de comprobar ingresos.');
            }
            $incomeFile = savePrivateFile('comprobante_ingresos');
            $uploadedFiles[] = $incomeFile['path'];
            $contractFile = savePrivateFile('contrato_renta');
            $uploadedFiles[] = $contractFile['path'];
            $insert = $pdo->prepare('INSERT INTO rentas(inmueble_id,cliente_id,fecha_inicio,meses,renta_mensual,deposito,notas) VALUES(?,?,?,?,?,?,?)');
            $insert->execute([$propertyId,$clientId,$startDate->format('Y-m-d'),$months,$monthlyRent,$deposit,trim($_POST['notas'] ?? '')]);
            $rentalId = (int)$pdo->lastInsertId();
            $document = $pdo->prepare('INSERT INTO documentos_renta(renta_id,tipo,ruta_privada,nombre_original) VALUES(?,?,?,?)');
            $document->execute([$rentalId,$incomeType,$incomeFile['path'],$incomeFile['original']]);
            $document->execute([$rentalId,'contrato_renta',$contractFile['path'],$contractFile['original']]);
            $newStatus = 'rentado';
        } else {
            $salePrice = filter_var($_POST['precio_final'] ?? '', FILTER_VALIDATE_FLOAT);
            if ($salePrice === false || $salePrice <= 0 || empty($_POST['fecha_compra'])) {
                throw new RuntimeException('Indica el precio final y la fecha de compra.');
            }
            $paymentFile = savePrivateFile('comprobante_pago');
            $uploadedFiles[] = $paymentFile['path'];
            $contractFile = savePrivateFile('contrato_venta');
            $uploadedFiles[] = $contractFile['path'];
            $insert = $pdo->prepare('INSERT INTO ventas(inmueble_id,cliente_id,precio_final,fecha_compra,referencia_pago,ruta_comprobante,ruta_contrato,notas) VALUES(?,?,?,?,?,?,?,?)');
            $insert->execute([$propertyId,$clientId,$salePrice,$_POST['fecha_compra'],trim($_POST['referencia_pago'] ?? ''),$paymentFile['path'],$contractFile['path'],trim($_POST['notas'] ?? '')]);
            $newStatus = 'vendido';
        }
        $update = $pdo->prepare('UPDATE inmuebles SET estado=? WHERE id=?');
        $update->execute([$newStatus,$propertyId]);
        $pdo->commit();
        flash('La operación quedó registrada.');
        header('Location: ?p=operaciones');
        exit;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($uploadedFiles as $file) {
            @unlink(dirname(__DIR__) . '/storage/private/' . $file);
        }
        $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'No se pudo guardar la operación. Revisa los datos e inténtalo de nuevo.';
    }
}

$properties = $pdo->query("SELECT id,titulo,modalidad,precio FROM inmuebles WHERE estado='disponible' ORDER BY titulo")->fetchAll();
$clients = $pdo->query('SELECT id,nombre,apellidos FROM clientes ORDER BY apellidos,nombre')->fetchAll();
$rentals = $pdo->query("SELECT r.*,i.titulo,c.nombre,c.apellidos,(SELECT d.id FROM documentos_renta d WHERE d.renta_id=r.id AND d.tipo='contrato_renta' LIMIT 1) AS contract_doc_id,(SELECT d.id FROM documentos_renta d WHERE d.renta_id=r.id AND d.tipo IN ('nomina','aval_bancario','contrato_laboral') LIMIT 1) AS income_doc_id FROM rentas r JOIN inmuebles i ON i.id=r.inmueble_id JOIN clientes c ON c.id=r.cliente_id ORDER BY r.creado_en DESC")->fetchAll();
$sales = $pdo->query('SELECT v.*,i.titulo,c.nombre,c.apellidos FROM ventas v JOIN inmuebles i ON i.id=v.inmueble_id JOIN clientes c ON c.id=v.cliente_id ORDER BY v.creado_en DESC')->fetchAll();
startLayout('Operaciones');
?>
<div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div><h1>Operaciones</h1>
<p class="muted">Registra ventas y rentas. Los contratos y comprobantes se guardan en una carpeta privada del sistema.</p>
<?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form class="formgrid" method="post" enctype="multipart/form-data" id="operationForm">
    <?= csrfField() ?>
    <label>Tipo<select name="tipo" id="operationType"><option value="renta">Renta</option><option value="venta">Venta</option></select></label>
    <label>Propiedad<select name="inmueble_id" required><option value="">Selecciona</option><?php foreach ($properties as $property): ?><option value="<?= (int)$property['id'] ?>" data-mode="<?= h($property['modalidad']) ?>"><?= h($property['titulo'].' · '.ucfirst($property['modalidad'])) ?></option><?php endforeach; ?></select></label>
    <label>Cliente<select name="cliente_id" required><option value="">Selecciona</option><?php foreach ($clients as $client): ?><option value="<?= (int)$client['id'] ?>"><?= h($client['apellidos'].', '.$client['nombre']) ?></option><?php endforeach; ?></select></label>
    <div class="rentalFields">
        <label>Fecha de inicio<input type="date" name="fecha_inicio" value="<?= date('Y-m-d') ?>"></label>
        <label>Renta mensual<input type="number" name="renta_mensual" min="1" step="0.01"></label>
        <label>Depósito (MXN)<input type="number" name="deposito" min="0" step="0.01" required></label>
        <label>Duración (meses)<input type="number" name="meses" min="1" max="120" step="1" required></label>
        <label>Comprobar ingresos<select name="tipo_ingresos"><option value="nomina">Comprobante de nómina</option><option value="aval_bancario">Aval bancario</option><option value="contrato_laboral">Contrato laboral</option></select></label>
        <label>Comprobante de ingresos<input type="file" name="comprobante_ingresos" accept=".pdf,.jpg,.jpeg,.png"></label>
        <label>Contrato de renta<input type="file" name="contrato_renta" accept=".pdf,.jpg,.jpeg,.png"></label>
    </div>
    <div class="saleFields" hidden>
        <label>Fecha de compra<input type="date" name="fecha_compra" value="<?= date('Y-m-d') ?>"></label>
        <label>Precio final<input type="number" name="precio_final" min="1" step="0.01"></label>
        <label>Referencia de pago<input name="referencia_pago"></label>
        <label>Comprobante de pago<input type="file" name="comprobante_pago" accept=".pdf,.jpg,.jpeg,.png"></label>
        <label>Contrato de compraventa<input type="file" name="contrato_venta" accept=".pdf,.jpg,.jpeg,.png"></label>
    </div>
    <label class="wide">Notas<textarea name="notas" rows="2"></textarea></label>
    <button>Guardar operación</button>
</form>
<h2>Rentas</h2><div class="tablewrap"><table><tr><th>Propiedad</th><th>Cliente</th><th>Inicio</th><th>Plazo</th><th>Renta</th><th>Depósito</th><th>Documentos</th></tr>
<?php foreach ($rentals as $rental): ?><tr><td><?= h($rental['titulo']) ?></td><td><?= h($rental['nombre'].' '.$rental['apellidos']) ?></td><td><?= h($rental['fecha_inicio']) ?></td><td><?= (int)$rental['meses'] ?> meses</td><td>$<?= number_format((float)$rental['renta_mensual'],2) ?></td><td>$<?= number_format((float)$rental['deposito'],2) ?></td><td><a href="?p=documento&amp;tipo=renta&amp;id=<?= (int)$rental['id'] ?>&amp;doc_id=<?= (int)$rental['income_doc_id'] ?>">Ingresos</a> · <a href="?p=documento&amp;tipo=renta&amp;id=<?= (int)$rental['id'] ?>&amp;doc_id=<?= (int)$rental['contract_doc_id'] ?>">Contrato</a></td></tr><?php endforeach; ?>
</table></div>
<h2>Ventas</h2><div class="tablewrap"><table><tr><th>Propiedad</th><th>Cliente</th><th>Fecha</th><th>Precio</th><th>Pago</th><th>Contrato</th></tr>
<?php foreach ($sales as $sale): ?><tr><td><?= h($sale['titulo']) ?></td><td><?= h($sale['nombre'].' '.$sale['apellidos']) ?></td><td><?= h($sale['fecha_compra']) ?></td><td>$<?= number_format((float)$sale['precio_final'],2) ?></td><td><?= $sale['ruta_comprobante'] ? '<a href="?p=documento&amp;tipo=venta&amp;id='.(int)$sale['id'].'&amp;archivo=pago">Descargar</a>' : 'Sin archivo' ?></td><td><?= $sale['ruta_contrato'] ? '<a href="?p=documento&amp;tipo=venta&amp;id='.(int)$sale['id'].'&amp;archivo=contrato">Descargar</a>' : 'Sin archivo' ?></td></tr><?php endforeach; ?>
</table></div><script>
const operationType = document.getElementById('operationType');
const propertyOptions = document.querySelectorAll('[data-mode]');
function updateOperationFields() {
    const isRental = operationType.value === 'renta';
    document.querySelector('.rentalFields').hidden = !isRental;
    document.querySelector('.saleFields').hidden = isRental;
    document.querySelectorAll('.rentalFields input,.rentalFields select').forEach((field) => field.required = isRental && field.type !== 'number' ? true : (isRental && ['renta_mensual','deposito','meses','comprobante_ingresos','contrato_renta'].includes(field.name)));
    document.querySelectorAll('.saleFields input').forEach((field) => field.required = !isRental && ['fecha_compra','precio_final','comprobante_pago','contrato_venta'].includes(field.name));
    propertyOptions.forEach((option) => option.hidden = option.dataset.mode !== operationType.value);
}
operationType.addEventListener('change', updateOperationFields);
updateOperationFields();
</script>
<?php endLayout(); ?>
