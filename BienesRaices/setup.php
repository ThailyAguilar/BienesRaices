<?php
/** Configuración de la primera cuenta administradora del local. */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDB();
$userCount = (int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
if ($userCount > 0) {
    header('Location: index.php?p=login');
    exit;
}
$error = '';
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
        $error = 'Escribe tu nombre, un correo válido y una contraseña de al menos 10 caracteres.';
    } else {
        $insert = $pdo->prepare("INSERT INTO usuarios(nombre,correo,password_hash,rol) VALUES(?,?,?,'admin')");
        $insert->execute([$name,$email,password_hash($password, PASSWORD_DEFAULT)]);
        header('Location: index.php?p=login&created=1');
        exit;
    }
}

startLayout('Crear usuario del local');
?>
<section class="narrow">
    <div class="eyebrow">PRIMER USUARIO</div>
    <h1>Crear usuario del local</h1>
    <p>Esta será la cuenta administradora de Bienes Raíces Quinta Avenida.</p>
    <?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <form method="post">
        <?= csrfField() ?>
        <label>Nombre<input name="nombre" value="<?= h($name) ?>" required></label>
        <label>Correo<input type="email" name="correo" value="<?= h($email) ?>" required></label>
        <label>Contraseña (mínimo 10 caracteres)<input type="password" name="password" minlength="10" required></label>
        <button>Crear usuario</button>
    </form>
</section>
<?php endLayout(); ?>
