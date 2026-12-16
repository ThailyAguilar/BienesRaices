<?php
/** Administración de cuentas del local. */
requireRole(['admin']);
$pdo=getDB();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $id=(int)($_POST['id'] ?? 0);
    try {
        $action=$_POST['accion'] ?? 'guardar';
        $pdo->beginTransaction();
        $old=null;
        if ($id) {
            $stmt=$pdo->prepare('SELECT * FROM usuarios WHERE id=? FOR UPDATE'); $stmt->execute([$id]); $old=$stmt->fetch();
            if (!$old) throw new RuntimeException('La cuenta no existe.');
        }
        if (in_array($action,['baja','reactivar'],true) && $old) {
            if ($id===(int)currentUser()['id']) throw new RuntimeException('No puedes dar de baja tu propia cuenta.');
            if ($action==='baja' && $old['rol']==='admin') {
                $admins=$pdo->query("SELECT id FROM usuarios WHERE rol='admin' AND activo=1 FOR UPDATE")->fetchAll();
                if (count($admins)<=1) throw new RuntimeException('Debe quedar un administrador activo.');
            }
            $active=$action==='reactivar'?1:0;
            $pdo->prepare('UPDATE usuarios SET activo=? WHERE id=?')->execute([$active,$id]);
            $pdo->prepare('UPDATE agentes SET activo=? WHERE usuario_id=?')->execute([$active && $old['rol']==='agente'?1:0,$id]);
        } elseif ($action==='guardar') {
            $name=trim($_POST['nombre'] ?? ''); $email=trim($_POST['correo'] ?? '');
            $password=$_POST['password'] ?? ''; $role=$old && $old['rol']==='admin'?'admin':($_POST['rol'] ?? '');
            if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || !in_array($role,['admin','asistente','agente'],true) || ((!$old || $password!=='') && strlen($password)<10)) {
                throw new RuntimeException('Revisa los datos. La contraseña debe tener al menos 10 caracteres.');
            }
            if ($old) {
                $pdo->prepare('UPDATE usuarios SET nombre=?,correo=?,rol=? WHERE id=?')->execute([$name,$email,$role,$id]);
                if ($password!=='') $pdo->prepare('UPDATE usuarios SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
            } else {
                $pdo->prepare('INSERT INTO usuarios(nombre,correo,password_hash,rol) VALUES(?,?,?,?)')->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]);
                $id=(int)$pdo->lastInsertId();
            }
            if ($role==='agente') {
                $pdo->prepare('INSERT INTO agentes(usuario_id,nombre,telefono,correo,activo) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE nombre=VALUES(nombre),telefono=VALUES(telefono),correo=VALUES(correo),activo=VALUES(activo)')->execute([$id,$name,trim($_POST['telefono'] ?? ''),$email,$old?(int)$old['activo']:1]);
            } else $pdo->prepare('UPDATE agentes SET activo=0 WHERE usuario_id=?')->execute([$id]);
        } else throw new RuntimeException('Acción desconocida.');
        $pdo->commit();
        flash($action==='baja'?'Cuenta eliminada del acceso. Se conservó el historial.':($action==='reactivar'?'Cuenta reactivada.':'Cuenta guardada.'));
        header('Location: ?p=usuarios'); exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error=$e instanceof RuntimeException && !($e instanceof PDOException)?$e->getMessage():'No se pudo guardar. Revisa si el correo ya existe.';
    }
}
$id=(int)($_GET['ver'] ?? $_GET['editar'] ?? 0); $detail=null;
if ($id) {
    $stmt=$pdo->prepare('SELECT u.id,u.nombre,u.correo,u.rol,u.activo,a.telefono FROM usuarios u LEFT JOIN agentes a ON a.usuario_id=u.id WHERE u.id=?');
    $stmt->execute([$id]); $detail=$stmt->fetch();
    if (!$detail) { http_response_code(404); exit('Usuario no encontrado.'); }
}
$editing=$detail && isset($_GET['editar']);
$form=$editing?$detail:['nombre'=>'','correo'=>'','rol'=>'asistente','telefono'=>''];
if ($error && ($_POST['accion'] ?? 'guardar')==='guardar') $form=array_merge($form,$_POST);
$users=$pdo->query('SELECT id,nombre,correo,rol,activo FROM usuarios ORDER BY creado_en DESC')->fetchAll();
startLayout('Usuarios');
?>
<div class="eyebrow">CUENTAS DEL LOCAL</div><h1>Usuarios</h1>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<?php if ($detail && !$editing): ?>
<section class="narrow"><h2><?= h($detail['nombre']) ?></h2><p><?= h($detail['correo']) ?></p><p><?= h(ucfirst($detail['rol'])) ?> · <?= $detail['activo']?'Activo':'Baja' ?></p><p><?= h($detail['telefono'] ?? '') ?></p><a class="button secondary small" href="?p=usuarios">Volver</a></section>
<?php else: ?>
<h2><?= $editing?'Modificar usuario':'Crear usuario' ?></h2>
<form class="formgrid" method="post">
<?= csrfField() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= $editing?(int)$detail['id']:0 ?>">
<label>Nombre completo<input name="nombre" value="<?= h($form['nombre']) ?>" required></label>
<label>Correo<input type="email" name="correo" value="<?= h($form['correo']) ?>" required></label>
<label>Contraseña<?= $editing?' (dejar vacía para conservarla)':' (mínimo 10 caracteres)' ?><input type="password" name="password" minlength="10" autocomplete="new-password" <?= $editing?'':'required' ?>></label>
<label>Tipo de usuario<select name="rol"><?php foreach (($editing && $detail['rol']==='admin'?['admin']:['asistente','agente','admin']) as $role): ?><option value="<?= $role ?>" <?= $form['rol']===$role?'selected':'' ?>><?= h(ucfirst($role)) ?></option><?php endforeach; ?></select></label>
<label>Teléfono<input name="telefono" value="<?= h($form['telefono'] ?? '') ?>"></label>
<button><?= $editing?'Guardar cambios':'Crear usuario' ?></button>
<?php if ($editing): ?><a class="button secondary" href="?p=usuarios">Cancelar</a><?php endif; ?>
</form>
<?php endif; ?>
<div class="tablewrap"><table><tr><th>Nombre</th><th>Correo</th><th>Tipo</th><th>Estado</th><th>Acciones</th></tr>
<?php foreach ($users as $u): ?><tr><td><?= h($u['nombre']) ?></td><td><?= h($u['correo']) ?></td><td><?= h(ucfirst($u['rol'])) ?></td><td><?= $u['activo']?'Activo':'Baja' ?></td>
<td class="rowactions"><a class="button secondary small" href="?p=usuarios&amp;ver=<?= (int)$u['id'] ?>">Consultar</a><a class="button secondary small" href="?p=usuarios&amp;editar=<?= (int)$u['id'] ?>">Modificar</a>
<?php if ((int)$u['id']!==(int)currentUser()['id']): ?>
<form method="post" onsubmit="return confirm('¿Confirmas el cambio de acceso?')"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="small" name="accion" value="<?= $u['activo']?'baja':'reactivar' ?>"><?= $u['activo']?'Eliminar acceso':'Reactivar' ?></button></form>
<?php endif; ?></td></tr><?php endforeach; ?></table></div>
<?php endLayout(); ?>
