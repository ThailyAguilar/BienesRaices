<?php
/** El administrador crea cuentas para asistentes y agentes del local. */
requireRole(['admin']);
$pdo = getDB();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['rol'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || !in_array($role, ['asistente','agente'], true)) {
        $error = 'Revisa los datos. La contraseña debe tener al menos 10 caracteres.';
    } else {
        try {
            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO usuarios(nombre,correo,password_hash,rol) VALUES(?,?,?,?)');
            $insert->execute([$name,$email,password_hash($password, PASSWORD_DEFAULT),$role]);
            if ($role === 'agente') {
                $agent = $pdo->prepare('INSERT INTO agentes(usuario_id,nombre,telefono,correo) VALUES(?,?,?,?)');
                $agent->execute([(int)$pdo->lastInsertId(),$name,trim($_POST['telefono'] ?? ''),$email]);
            }
            $pdo->commit();
            flash('La cuenta quedó creada.');
            header('Location: ?p=usuarios');
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'No se pudo crear la cuenta. Comprueba que el correo no esté registrado.';
        }
    }
}
$users = $pdo->query('SELECT id,nombre,correo,rol,activo FROM usuarios ORDER BY creado_en DESC')->fetchAll();
startLayout('Usuarios');
?>
<div class="eyebrow">CUENTAS DEL LOCAL</div><h1>Usuarios</h1>
<p class="muted">Desde aquí puedes crear cuentas para asistentes y agentes.</p>
<?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form class="formgrid" method="post">
    <?= csrfField() ?>
    <label>Nombre completo<input name="nombre" required></label>
    <label>Correo<input type="email" name="correo" required></label>
    <label>Contraseña (mínimo 10 caracteres)<input type="password" name="password" minlength="10" required></label>
    <label>Tipo de usuario<select name="rol"><option value="asistente">Asistente</option><option value="agente">Agente</option></select></label>
    <label>Teléfono<input name="telefono"></label>
    <button>Crear usuario</button>
</form>
<div class="tablewrap"><table><tr><th>Nombre</th><th>Correo</th><th>Tipo</th><th>Estado</th></tr>
<?php foreach ($users as $user): ?><tr><td><?= h($user['nombre']) ?></td><td><?= h($user['correo']) ?></td><td><?= h(ucfirst($user['rol'])) ?></td><td><?= $user['activo'] ? 'Activo' : 'Inactivo' ?></td></tr><?php endforeach; ?>
</table></div>
<?php endLayout(); ?>
