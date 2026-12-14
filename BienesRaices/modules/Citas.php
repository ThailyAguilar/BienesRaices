<?php
/** Agenda del local y citas asignadas a cada agente. */
$pdo = getDB();
$role = currentUser()['rol'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin','asistente']);
    verifyCsrf();
    $propertyId = (int)($_POST['inmueble_id'] ?? 0);
    $clientId = (int)($_POST['cliente_id'] ?? 0);
    $agentId = ($_POST['agente_id'] ?? '') !== '' ? (int)$_POST['agente_id'] : null;
    $dateTime = str_replace('T', ' ', $_POST['fecha_hora'] ?? '');
    if ($propertyId < 1 || $clientId < 1 || $dateTime === '') {
        flash('Elige una propiedad, un cliente y la fecha de la cita.', 'error');
    } else {
        $insert = $pdo->prepare("INSERT INTO citas(inmueble_id,cliente_id,agente_id,fecha_hora,estado,notas) VALUES(?,?,?,?,'pendiente',?)");
        $insert->execute([$propertyId,$clientId,$agentId,$dateTime,trim($_POST['notas'] ?? '')]);
        flash('La cita quedó agendada.');
        header('Location: ?p=citas');
        exit;
    }
}
if ($role === 'agente') {
    $query = $pdo->prepare('SELECT c.*,i.titulo,cl.nombre,cl.apellidos FROM citas c LEFT JOIN inmuebles i ON i.id=c.inmueble_id LEFT JOIN clientes cl ON cl.id=c.cliente_id JOIN agentes a ON a.id=c.agente_id WHERE a.usuario_id=? ORDER BY c.fecha_hora DESC');
    $query->execute([currentUser()['id']]);
} else {
    $query = $pdo->query('SELECT c.*,i.titulo,cl.nombre,cl.apellidos FROM citas c LEFT JOIN inmuebles i ON i.id=c.inmueble_id LEFT JOIN clientes cl ON cl.id=c.cliente_id ORDER BY c.fecha_hora DESC');
}
$appointments = $query->fetchAll();
$properties = $pdo->query("SELECT id,titulo FROM inmuebles WHERE estado='disponible' ORDER BY titulo")->fetchAll();
$clients = $pdo->query('SELECT id,nombre,apellidos FROM clientes ORDER BY apellidos,nombre')->fetchAll();
$agents = $pdo->query('SELECT id,nombre FROM agentes WHERE activo=1 ORDER BY nombre')->fetchAll();
startLayout('Citas');
?>
<div class="eyebrow">AGENDA DEL LOCAL</div><h1>Citas</h1>
<?php if (in_array($role, ['admin','asistente'], true)): ?>
<form class="formgrid" method="post">
    <?= csrfField() ?>
    <label>Propiedad<select name="inmueble_id" required><option value="">Selecciona</option><?php foreach ($properties as $property): ?><option value="<?= (int)$property['id'] ?>"><?= h($property['titulo']) ?></option><?php endforeach; ?></select></label>
    <label>Cliente<select name="cliente_id" required><option value="">Selecciona</option><?php foreach ($clients as $client): ?><option value="<?= (int)$client['id'] ?>"><?= h($client['apellidos'].', '.$client['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Agente<select name="agente_id"><option value="">Sin asignar</option><?php foreach ($agents as $agent): ?><option value="<?= (int)$agent['id'] ?>"><?= h($agent['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Fecha y hora<input type="datetime-local" name="fecha_hora" required></label>
    <label class="wide">Notas<textarea name="notas" rows="2"></textarea></label>
    <button>Agendar cita</button>
</form>
<?php endif; ?>
<div class="tablewrap"><table><tr><th>Fecha</th><th>Cliente</th><th>Propiedad</th><th>Estado</th><th>Notas</th></tr>
<?php foreach ($appointments as $appointment): ?><tr><td><?= h($appointment['fecha_hora']) ?></td><td><?= h(($appointment['nombre'] ?? '').' '.($appointment['apellidos'] ?? '')) ?></td><td><?= h($appointment['titulo'] ?? '—') ?></td><td><?= h(ucfirst($appointment['estado'])) ?></td><td><?= h($appointment['notas']) ?></td></tr><?php endforeach; ?>
</table></div>
<?php endLayout(); ?>
