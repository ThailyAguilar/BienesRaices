<?php
/** Alta, consulta, modificación y baja de propiedades. */
require_once __DIR__.'/../includes/gestion.php';
requireRole(['admin','asistente','agente']);
$pdo = getDB();
$role = currentUser()['rol'];
$manage = in_array($role, ['admin','asistente'], true);
$error = '';
$types = ['casa','departamento','local','oficina','edificio','terreno','otro'];

function fotoInmueble(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) throw new RuntimeException('La foto debe pesar máximo 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($types[$mime]) || getimagesize($file['tmp_name']) === false) throw new RuntimeException('La foto debe ser JPG, PNG o WEBP.');
    $name = bin2hex(random_bytes(20)).'.'.$types[$mime];
    if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__).'/storage/photos/'.$name)) throw new RuntimeException('No se pudo guardar la foto.');
    return 'storage/photos/'.$name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin','asistente']);
    verifyCsrf();
    $action = $_POST['accion'] ?? 'guardar';
    $id = (int)($_POST['id'] ?? 0);
    $photo = null;
    try {
        if (in_array($action, ['baja','reactivar'], true)) {
            if ($id < 1) throw new RuntimeException('Selecciona una propiedad.');
            $stmt = $pdo->prepare('UPDATE inmuebles SET activo=? WHERE id=?');
            $stmt->execute([$action === 'reactivar' ? 1 : 0, $id]);
            flash($action === 'baja' ? 'La propiedad se dio de baja.' : 'La propiedad se reactivó.');
        } elseif ($action === 'guardar') {
            $title = trim($_POST['titulo'] ?? '');
            $address = trim($_POST['direccion'] ?? '');
            $type = $_POST['tipo'] ?? '';
            $mode = $_POST['modalidad'] ?? '';
            $price = filter_var($_POST['precio'] ?? '', FILTER_VALIDATE_FLOAT);
            $status = $_POST['estado'] ?? '';
            $agent = ($_POST['agente_id'] ?? '') !== '' ? (int)$_POST['agente_id'] : null;
            if ($title === '' || $address === '' || !in_array($type,$types,true) || !in_array($mode,['venta','renta'],true) || $price === false || $price <= 0 || !in_array($status,['disponible','apartado'],true)) {
                throw new RuntimeException('Revisa el nombre, dirección, tipo, operación, precio y disponibilidad.');
            }
            if ($agent !== null) {
                $a = $pdo->prepare('SELECT id FROM agentes WHERE id=? AND activo=1');
                $a->execute([$agent]);
                if (!$a->fetch()) throw new RuntimeException('Selecciona un agente activo.');
            }
            $pdo->beginTransaction();
            if ($id > 0) {
                $old = $pdo->prepare('SELECT estado,modalidad FROM inmuebles WHERE id=? FOR UPDATE');
                $old->execute([$id]);
                $old = $old->fetch();
                if (!$old) throw new RuntimeException('La propiedad no existe.');
                if (in_array($old['estado'], ['rentado','vendido'], true)) {
                    $status = $old['estado'];
                    $mode = $old['modalidad'];
                }
                $stmt = $pdo->prepare('UPDATE inmuebles SET titulo=?,tipo=?,modalidad=?,descripcion=?,direccion=?,ciudad=?,precio=?,estado=?,agente_id=? WHERE id=?');
                $stmt->execute([$title,$type,$mode,trim($_POST['descripcion'] ?? ''),$address,trim($_POST['ciudad'] ?? ''),$price,$status,$agent,$id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO inmuebles(titulo,tipo,modalidad,descripcion,direccion,ciudad,precio,estado,agente_id,creado_por) VALUES(?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$title,$type,$mode,trim($_POST['descripcion'] ?? ''),$address,trim($_POST['ciudad'] ?? ''),$price,$status,$agent,currentUser()['id']]);
                $id = (int)$pdo->lastInsertId();
            }
            $photo = fotoInmueble($_FILES['foto'] ?? []);
            if ($photo !== null) {
                $pdo->prepare('UPDATE fotos_inmuebles SET portada=0 WHERE inmueble_id=?')->execute([$id]);
                $pdo->prepare('INSERT INTO fotos_inmuebles(inmueble_id,ruta,texto_alt,portada) VALUES(?,?,?,1)')->execute([$id,$photo,$title]);
            }
            $pdo->commit();
            flash('La propiedad quedó guardada.');
        } else {
            throw new RuntimeException('Acción desconocida.');
        }
        header('Location: ?p=inmuebles');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($photo !== null) @unlink(dirname(__DIR__).'/'.$photo);
        $error = $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'No se pudo guardar la propiedad.';
    }
}

$detailId = (int)($_GET['ver'] ?? $_GET['editar'] ?? 0);
$detail = null;
if ($detailId > 0) {
    $sql = 'SELECT i.*, (SELECT ruta FROM fotos_inmuebles WHERE inmueble_id=i.id ORDER BY portada DESC,id LIMIT 1) foto FROM inmuebles i WHERE i.id=?';
    if ($role === 'agente') $sql .= ' AND EXISTS (SELECT 1 FROM agentes a WHERE a.id=i.agente_id AND a.usuario_id=?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($role === 'agente' ? [$detailId,currentUser()['id']] : [$detailId]);
    $detail = $stmt->fetch();
    if (!$detail) { http_response_code(404); exit('La propiedad no está disponible.'); }
}
$editing = $manage && isset($_GET['editar']) && $detail;
$form = $editing ? $detail : ['titulo'=>'','tipo'=>'casa','modalidad'=>'venta','descripcion'=>'','direccion'=>'','ciudad'=>'','precio'=>'','estado'=>'disponible','agente_id'=>''];
if ($error && ($_POST['accion'] ?? '') === 'guardar') $form = array_merge($form, $_POST);
if ($role === 'agente') {
    $stmt = $pdo->prepare('SELECT i.* FROM inmuebles i JOIN agentes a ON a.id=i.agente_id WHERE a.usuario_id=? ORDER BY i.creado_en DESC');
    $stmt->execute([currentUser()['id']]);
} else $stmt = $pdo->query('SELECT * FROM inmuebles ORDER BY creado_en DESC');
$properties = $stmt->fetchAll();
$agents = $pdo->query('SELECT id,nombre FROM agentes WHERE activo=1 ORDER BY nombre')->fetchAll();
startLayout('Propiedades');
?>
<div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div><h1>Propiedades</h1>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<?php if ($detail && !$editing): ?>
<section class="narrow"><h2><?= h($detail['titulo']) ?></h2>
<?php if ($detail['foto']): ?><img class="detailphoto" src="<?= h($detail['foto']) ?>" alt="<?= h($detail['titulo']) ?>"><?php endif; ?>
<p><?= h(ucfirst($detail['tipo']).' · '.ucfirst($detail['modalidad'])) ?></p>
<p><?= h($detail['direccion'].', '.$detail['ciudad']) ?></p><p><?= h($detail['descripcion']) ?></p>
<p>$<?= number_format((float)$detail['precio'],2) ?> MXN · <?= h(ucfirst($detail['estado'])) ?><?= !$detail['activo'] ? ' · Baja' : '' ?></p>
<a class="button secondary small" href="?p=inmuebles">Volver a propiedades</a></section>
<?php endif; ?>
<?php if ($manage && (!$detail || $editing)): ?>
<h2><?= $editing ? 'Modificar propiedad' : 'Dar de alta propiedad' ?></h2>
<form class="formgrid" method="post" enctype="multipart/form-data">
    <?= csrfField() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= $editing ? (int)$detail['id'] : 0 ?>">
    <label>Nombre<input name="titulo" value="<?= h($form['titulo']) ?>" required></label>
    <label>Tipo<select name="tipo"><?php foreach ($types as $type): ?><option value="<?= h($type) ?>" <?= $form['tipo']===$type?'selected':'' ?>><?= h(ucfirst($type)) ?></option><?php endforeach; ?></select></label>
    <label>Operación<select name="modalidad"><?php foreach (['venta'=>'A la venta','renta'=>'En renta'] as $key=>$label): ?><option value="<?= $key ?>" <?= $form['modalidad']===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
    <label>Precio<input type="number" min="1" step="0.01" name="precio" value="<?= h($form['precio']) ?>" required></label>
    <label>Dirección<input name="direccion" value="<?= h($form['direccion']) ?>" required></label>
    <label>Ciudad<input name="ciudad" value="<?= h($form['ciudad']) ?>"></label>
    <label>Agente<select name="agente_id"><option value="">Sin asignar</option><?php foreach ($agents as $agent): ?><option value="<?= (int)$agent['id'] ?>" <?= (string)$form['agente_id']===(string)$agent['id']?'selected':'' ?>><?= h($agent['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Disponibilidad<select name="estado">
    <?php if ($editing && in_array($detail['estado'],['rentado','vendido'],true)): ?>
        <option value="disponible"><?= h(ucfirst($detail['estado'])) ?> (se conserva)</option>
    <?php else: foreach (['disponible'=>'Disponible','apartado'=>'Apartado'] as $key=>$label): ?>
        <option value="<?= $key ?>" <?= $form['estado']===$key?'selected':'' ?>><?= $label ?></option>
    <?php endforeach; endif; ?></select></label>
    <label>Foto<input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"></label>
    <label class="wide">Descripción<textarea name="descripcion" rows="3"><?= h($form['descripcion']) ?></textarea></label>
    <button><?= $editing ? 'Guardar cambios' : 'Dar de alta' ?></button>
    <?php if ($editing): ?><a class="button secondary" href="?p=inmuebles">Cancelar</a><?php endif; ?>
</form>
<?php endif; ?>
<div class="tablewrap"><table><tr><th>Propiedad</th><th>Tipo</th><th>Operación</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr>
<?php foreach ($properties as $p): ?><tr><td><?= h($p['titulo']) ?></td><td><?= h(ucfirst($p['tipo'])) ?></td><td><?= h(ucfirst($p['modalidad'])) ?></td><td>$<?= number_format((float)$p['precio'],2) ?></td><td><?= h(ucfirst($p['estado'])) ?><?= !$p['activo']?' · Baja':'' ?></td>
<td class="rowactions"><a class="button secondary small" href="?p=inmuebles&amp;ver=<?= (int)$p['id'] ?>">Consultar</a>
<?php if ($manage): ?><a class="button secondary small" href="?p=inmuebles&amp;editar=<?= (int)$p['id'] ?>">Modificar</a>
<form method="post" onsubmit="return confirm('¿Confirmas el cambio de estado?')"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="small" name="accion" value="<?= $p['activo']?'baja':'reactivar' ?>"><?= $p['activo']?'Dar de baja':'Reactivar' ?></button></form>
<?php endif; ?></td></tr><?php endforeach; ?></table></div>
<?php if (!$properties): ?><p class="muted">Todavía no hay propiedades.</p><?php endif; ?>
<?php endLayout(); ?>
