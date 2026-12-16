<?php
/** Gestión de clientes e identificaciones privadas. */
requireRole(['admin','asistente']);
require_once __DIR__.'/../includes/gestion.php';
$pdo = getDB();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['accion'] ?? 'guardar';
    $id = (int)($_POST['id'] ?? 0);
    $file = null;
    try {
        if (in_array($action,['baja','reactivar'],true) && $id > 0) {
            $pdo->prepare('UPDATE clientes SET activo=? WHERE id=?')->execute([$action==='reactivar'?1:0,$id]);
            flash($action==='baja'?'Cliente dado de baja.':'Cliente reactivado.');
        } elseif ($action === 'guardar') {
            $name = trim($_POST['nombre'] ?? '');
            $surname = trim($_POST['apellidos'] ?? '');
            $identity = trim($_POST['identificacion'] ?? '');
            $email = trim($_POST['correo'] ?? '');
            $age = ($_POST['edad'] ?? '') === '' ? null : filter_var($_POST['edad'], FILTER_VALIDATE_INT);
            if ($name==='' || $surname==='' || $identity==='' || ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) || ($age!==null && ($age===false || $age<18 || $age>120))) {
                throw new RuntimeException('Revisa el nombre, apellidos, identificación, edad y correo.');
            }
            $oldFile = null;
            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT identificacion_archivo FROM clientes WHERE id=?');
                $stmt->execute([$id]);
                $old = $stmt->fetch();
                if (!$old) throw new RuntimeException('El cliente no existe.');
                $oldFile = $old['identificacion_archivo'];
            }
            $upload = $_FILES['identificacion_archivo'] ?? [];
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE || !$oldFile) {
                $file = guardarIdentificacion($upload);
            }
            $values = [$name,$surname,$age,trim($_POST['sexo'] ?? ''),$identity,trim($_POST['profesion'] ?? ''),trim($_POST['empleo'] ?? ''),trim($_POST['telefono'] ?? ''),$email ?: null,$file ?: $oldFile];
            if ($id > 0) {
                $values[] = $id;
                $pdo->prepare('UPDATE clientes SET nombre=?,apellidos=?,edad=?,sexo=?,identificacion=?,profesion=?,empleo=?,telefono=?,correo=?,identificacion_archivo=? WHERE id=?')->execute($values);
            } else {
                $pdo->prepare('INSERT INTO clientes(nombre,apellidos,edad,sexo,identificacion,profesion,empleo,telefono,correo,identificacion_archivo) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute($values);
            }
            flash('El cliente quedó guardado.');
        } else throw new RuntimeException('Acción desconocida.');
        header('Location: ?p=clientes'); exit;
    } catch (Throwable $e) {
        if ($file) @unlink(dirname(__DIR__).'/storage/private/'.$file);
        $error = $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'No se pudo guardar el cliente.';
    }
}
$id = (int)($_GET['ver'] ?? $_GET['editar'] ?? 0);
$detail = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id=?'); $stmt->execute([$id]); $detail=$stmt->fetch();
    if (!$detail) { http_response_code(404); exit('Cliente no encontrado.'); }
}
$editing = $detail && isset($_GET['editar']);
$form = $editing ? $detail : array_fill_keys(['nombre','apellidos','edad','sexo','identificacion','profesion','empleo','telefono','correo'], '');
if ($error && ($_POST['accion'] ?? 'guardar')==='guardar') $form=array_merge($form,$_POST);
$clients=$pdo->query('SELECT * FROM clientes ORDER BY creado_en DESC')->fetchAll();
startLayout('Clientes');
?>
<div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div><h1>Clientes</h1>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<?php if ($detail && !$editing): ?>
<section class="narrow"><h2><?= h($detail['nombre'].' '.$detail['apellidos']) ?></h2>
<?php foreach (['edad'=>'Edad','sexo'=>'Sexo','identificacion'=>'Identificación','profesion'=>'Profesión','empleo'=>'Empleo','telefono'=>'Teléfono','correo'=>'Correo'] as $key=>$label): ?>
<p><strong><?= h($label) ?></strong> · <?= h($detail[$key] ?? 'Sin dato') ?></p><?php endforeach; ?>
<?php if ($detail['identificacion_archivo']): ?><a class="button secondary small" href="?p=documento&amp;tipo=cliente&amp;id=<?= (int)$detail['id'] ?>">Descargar identificación</a><?php endif; ?>
<p><a class="button secondary small" href="?p=clientes">Volver</a></p></section>
<?php else: ?>
<h2><?= $editing?'Modificar cliente':'Dar de alta cliente' ?></h2>
<form class="formgrid" method="post" enctype="multipart/form-data">
    <?= csrfField() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= $editing?(int)$detail['id']:0 ?>">
    <?php foreach (['nombre'=>'Nombre','apellidos'=>'Apellidos','sexo'=>'Sexo','identificacion'=>'Número o referencia de identificación','profesion'=>'Profesión','empleo'=>'Empleo','telefono'=>'Teléfono','correo'=>'Correo'] as $key=>$label): ?>
    <label><?= h($label) ?><input name="<?= $key ?>" type="<?= $key==='correo'?'email':'text' ?>" value="<?= h($form[$key] ?? '') ?>" <?= in_array($key,['nombre','apellidos','identificacion'],true)?'required':'' ?>></label>
    <?php endforeach; ?>
    <label>Edad<input type="number" min="18" max="120" name="edad" value="<?= h($form['edad'] ?? '') ?>"></label>
    <label>Archivo de identificación (PDF, JPG o PNG)<input type="file" name="identificacion_archivo" accept=".pdf,.jpg,.jpeg,.png" <?= !$editing || !$detail['identificacion_archivo']?'required':'' ?>></label>
    <button><?= $editing?'Guardar cambios':'Guardar cliente' ?></button>
    <?php if ($editing): ?><a class="button secondary" href="?p=clientes">Cancelar</a><?php endif; ?>
</form>
<?php endif; ?>
<div class="tablewrap"><table><tr><th>Cliente</th><th>Contacto</th><th>Identificación</th><th>Estado</th><th>Acciones</th></tr>
<?php foreach ($clients as $c): ?><tr><td><?= h($c['nombre'].' '.$c['apellidos']) ?></td><td><?= h($c['telefono'].' · '.$c['correo']) ?></td><td><?= $c['identificacion_archivo']?'Adjunta':'Pendiente' ?></td><td><?= $c['activo']?'Activo':'Baja' ?></td>
<td class="rowactions"><a class="button secondary small" href="?p=clientes&amp;ver=<?= (int)$c['id'] ?>">Consultar</a><a class="button secondary small" href="?p=clientes&amp;editar=<?= (int)$c['id'] ?>">Modificar</a>
<form method="post" onsubmit="return confirm('¿Confirmas el cambio de estado?')"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="small" name="accion" value="<?= $c['activo']?'baja':'reactivar' ?>"><?= $c['activo']?'Dar de baja':'Reactivar' ?></button></form></td></tr><?php endforeach; ?>
</table></div>
<?php endLayout(); ?>
