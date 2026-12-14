<?php
/** Administración del catálogo de propiedades. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole(['admin','asistente','agente']);
$pdo = getDB();
$role = currentUser()['rol'];
$error = '';
$storedPhoto = null;

function storePropertyPhoto(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('La imagen debe pesar máximo 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($extensions[$mime]) || getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('La foto debe ser JPG, PNG o WEBP.');
    }
    $name = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__) . '/storage/photos/' . $name)) {
        throw new RuntimeException('No se pudo guardar la foto.');
    }
    return 'storage/photos/' . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin','asistente']);
    verifyCsrf();
    $title = trim($_POST['titulo'] ?? '');
    $address = trim($_POST['direccion'] ?? '');
    $type = $_POST['tipo'] ?? '';
    $mode = $_POST['modalidad'] ?? '';
    $price = filter_var($_POST['precio'] ?? '', FILTER_VALIDATE_FLOAT);
    $status = $_POST['estado'] ?? 'disponible';
    $allowedTypes = ['casa','departamento','local','oficina','edificio','terreno','otro'];
    if ($title === '' || $address === '' || !in_array($type, $allowedTypes, true) || !in_array($mode, ['venta','renta'], true) || !in_array($status, ['disponible','apartado'], true) || $price === false || $price <= 0) {
        $error = 'Revisa el título, la dirección, el tipo, la operación y el precio.';
    } else {
        try {
            $storedPhoto = storePropertyPhoto($_FILES['foto'] ?? []);
            $agentId = ($_POST['agente_id'] ?? '') !== '' ? (int)$_POST['agente_id'] : null;
            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO inmuebles(titulo,tipo,modalidad,descripcion,direccion,ciudad,precio,estado,agente_id,creado_por) VALUES(?,?,?,?,?,?,?,?,?,?)');
            $insert->execute([$title,$type,$mode,trim($_POST['descripcion'] ?? ''),$address,trim($_POST['ciudad'] ?? ''),$price,$status,$agentId,currentUser()['id']]);
            $propertyId = (int)$pdo->lastInsertId();
            if ($storedPhoto !== null) {
                $photoInsert = $pdo->prepare('INSERT INTO fotos_inmuebles(inmueble_id,ruta,texto_alt,portada) VALUES(?,?,?,1)');
                $photoInsert->execute([$propertyId,$storedPhoto,$title]);
            }
            $pdo->commit();
            flash('La propiedad quedó registrada.');
            header('Location: ?p=inmuebles');
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($storedPhoto !== null) @unlink(dirname(__DIR__) . '/' . $storedPhoto);
            $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'No se pudo guardar la propiedad. Comprueba los datos.';
        }
    }
}

if ($role === 'agente') {
    $query = $pdo->prepare('SELECT i.* FROM inmuebles i JOIN agentes a ON a.id=i.agente_id WHERE a.usuario_id=? ORDER BY i.creado_en DESC');
    $query->execute([currentUser()['id']]);
} else {
    $query = $pdo->query('SELECT * FROM inmuebles ORDER BY creado_en DESC');
}
$properties = $query->fetchAll();
$agents = $pdo->query('SELECT id,nombre FROM agentes WHERE activo=1 ORDER BY nombre')->fetchAll();
startLayout('Propiedades');
?>
<div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div><h1>Propiedades</h1>
<?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<?php if (in_array($role, ['admin','asistente'], true)): ?>
<form class="formgrid" method="post" enctype="multipart/form-data">
    <?= csrfField() ?>
    <label>Nombre<input name="titulo" required></label>
    <label>Tipo<select name="tipo"><?php foreach (['casa','departamento','local','oficina','edificio','terreno','otro'] as $type): ?><option value="<?= h($type) ?>"><?= h(ucfirst($type)) ?></option><?php endforeach; ?></select></label>
    <label>Venta o renta<select name="modalidad"><option value="venta">Venta</option><option value="renta">Renta</option></select></label>
    <label>Precio<input type="number" min="1" step="0.01" name="precio" required></label>
    <label>Dirección<input name="direccion" required></label><label>Ciudad<input name="ciudad"></label>
    <label>Agente<select name="agente_id"><option value="">Sin asignar</option><?php foreach ($agents as $agent): ?><option value="<?= (int)$agent['id'] ?>"><?= h($agent['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Disponibilidad<select name="estado"><option value="disponible">Disponible</option><option value="apartado">Apartado</option></select></label>
    <label>Foto<input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"></label>
    <label class="wide">Descripción<textarea name="descripcion" rows="3"></textarea></label>
    <button>Guardar propiedad</button>
</form>
<?php endif; ?>
<div class="tablewrap"><table><tr><th>Propiedad</th><th>Tipo</th><th>Operación</th><th>Precio</th><th>Estado</th><th>Ubicación</th></tr>
<?php foreach ($properties as $property): ?><tr><td><?= h($property['titulo']) ?></td><td><?= h(ucfirst($property['tipo'])) ?></td><td><?= h(ucfirst($property['modalidad'])) ?></td><td>$<?= number_format((float)$property['precio'],2) ?></td><td><?= h(ucfirst($property['estado'])) ?></td><td><?= h($property['ciudad'].' · '.$property['direccion']) ?></td></tr><?php endforeach; ?>
</table></div>
<?php if (!$properties): ?><p class="muted">Todavía no hay propiedades asignadas.</p><?php endif; ?>
<?php endLayout(); ?>
