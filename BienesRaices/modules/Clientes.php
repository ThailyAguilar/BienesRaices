<?php
/** Registro y consulta de clientes. Solo administración y asistentes. */
requireRole(['admin', 'asistente']);
$pdo = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name = trim($_POST['nombre'] ?? '');
    $surname = trim($_POST['apellidos'] ?? '');
    $email = trim($_POST['correo'] ?? '');
    if ($name === '' || $surname === '') {
        flash('Escribe el nombre y los apellidos.', 'error');
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('El correo no tiene un formato válido.', 'error');
    } else {
        $insert = $pdo->prepare('INSERT INTO clientes(nombre,apellidos,edad,sexo,identificacion,profesion,empleo,telefono,correo) VALUES(?,?,?,?,?,?,?,?,?)');
        $insert->execute([$name,$surname,$_POST['edad'] !== '' ? (int)$_POST['edad'] : null,trim($_POST['sexo'] ?? ''),trim($_POST['identificacion'] ?? ''),trim($_POST['profesion'] ?? ''),trim($_POST['empleo'] ?? ''),trim($_POST['telefono'] ?? ''),$email ?: null]);
        flash('El cliente quedó registrado.');
        header('Location: ?p=clientes');
        exit;
    }
}
$clients = $pdo->query('SELECT * FROM clientes ORDER BY creado_en DESC')->fetchAll();
startLayout('Clientes');
?>
<div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div><h1>Clientes</h1>
<form class="formgrid" method="post">
    <?= csrfField() ?>
    <label>Nombre<input name="nombre" required></label><label>Apellidos<input name="apellidos" required></label>
    <label>Edad<input type="number" min="18" max="120" name="edad"></label><label>Sexo<input name="sexo"></label>
    <label>Identificación<input name="identificacion"></label><label>Profesión<input name="profesion"></label>
    <label>Empleo<input name="empleo"></label><label>Teléfono<input name="telefono"></label>
    <label>Correo<input type="email" name="correo"></label><button>Guardar cliente</button>
</form>
<div class="tablewrap"><table><tr><th>Cliente</th><th>Contacto</th><th>Profesión</th><th>Empleo</th></tr>
<?php foreach ($clients as $client): ?><tr><td><?= h($client['nombre'].' '.$client['apellidos']) ?></td><td><?= h($client['telefono'].' · '.$client['correo']) ?></td><td><?= h($client['profesion']) ?></td><td><?= h($client['empleo']) ?></td></tr><?php endforeach; ?>
</table></div>
<?php endLayout(); ?>
