<?php
/** Inicio de sesión del personal del negocio. */
if (isLoggedIn()) {
    header('Location: ?p=panel');
    exit;
}
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email === '' || $password === '') {
        $error = 'Escribe tu correo y contraseña.';
    } else {
        $statement = getDB()->prepare('SELECT id, nombre, correo, password_hash, rol FROM usuarios WHERE correo = ? AND activo = 1');
        $statement->execute([$email]);
        $account = $statement->fetch();
        if ($account && password_verify($password, $account['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$account['id'],
                'nombre' => $account['nombre'],
                'correo' => $account['correo'],
                'rol' => $account['rol'],
            ];
            header('Location: ?p=panel');
            exit;
        }
        $error = 'El correo o la contraseña no son correctos.';
    }
}

startLayout('Login');
?>
<section class="narrow">
    <div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div>
    <h1>Login</h1><?php if (isset($_GET["created"])): ?><p class="success">La cuenta del local quedó creada. Ya puedes entrar.</p><?php endif; ?>
    <p>Entra a tu cuenta del local.</p>
    <?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <form method="post">
        <?= csrfField() ?>
        <label>Correo<input type="email" name="correo" value="<?= h($email) ?>" autocomplete="username" required></label>
        <label>Contraseña<input type="password" name="password" autocomplete="current-password" required></label>
        <button>Entrar</button>
    </form>
    <?php if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'],true)): ?>
    <p><a class="button secondary" href="?p=registro">Crear cuenta nueva</a></p>
    <?php endif; ?>
    <p class="muted">El acceso es para el personal. El catálogo se puede consultar sin cuenta.</p>
</section>
<?php endLayout(); ?>
