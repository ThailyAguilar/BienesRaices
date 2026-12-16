<?php
/** Registro de demostración en XAMPP local. */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'],true)) {
    http_response_code(403); exit('El registro de demostración está disponible en la computadora local.');
}
if (isLoggedIn()) { header('Location: ?p=panel'); exit; }
$error=''; $name=''; $email=''; $role='asistente';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $name=trim($_POST['nombre'] ?? '');
    $email=trim($_POST['correo'] ?? '');
    $role=$_POST['rol'] ?? '';
    $password=$_POST['password'] ?? '';
    if ($name==='' || strlen($name)>160 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || !in_array($role,['admin','agente','asistente'],true) || strlen($password)<10) {
        $error='Revisa los datos y usa una contraseña de al menos 10 caracteres.';
    } else {
        $pdo=getDB();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO usuarios(nombre,correo,password_hash,rol) VALUES(?,?,?,?)')->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]);
            $id=(int)$pdo->lastInsertId();
            if ($role==='agente') {
                $pdo->prepare('INSERT INTO agentes(usuario_id,nombre,correo,activo) VALUES(?,?,?,1)')->execute([$id,$name,$email]);
            }
            $pdo->commit();
            header('Location: ?p=login&created=1'); exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error='No se pudo crear la cuenta. Revisa si el correo ya está registrado.';
        }
    }
}
startLayout('Crear cuenta');
?>
<section class="narrow">
<h1>Crear cuenta</h1>
<p>Registro para la demostración local.</p>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
<?= csrfField() ?>
<label>Nombre completo<input name="nombre" maxlength="160" value="<?= h($name) ?>" required></label>
<label>Correo<input name="correo" type="email" maxlength="190" value="<?= h($email) ?>" required></label>
<label>Contraseña<input name="password" type="password" minlength="10" autocomplete="new-password" required></label>
<label>Tipo de usuario<select name="rol">
<?php foreach (['admin'=>'Administrador','agente'=>'Agente','asistente'=>'Asistente'] as $value=>$label): ?>
<option value="<?= h($value) ?>" <?= $role===$value?'selected':'' ?>><?= h($label) ?></option>
<?php endforeach; ?>
</select></label>
<button>Crear cuenta</button>
<a class="button secondary" href="?p=login">Volver al Login</a>
</form>
</section>
<?php endLayout(); ?>
