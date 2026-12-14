<?php
/** Resumen básico de la actividad del local. */
requireRole(['admin', 'asistente', 'agente']);
$pdo = getDB();
$counts = [
    'inmuebles' => (int)$pdo->query('SELECT COUNT(*) FROM inmuebles')->fetchColumn(),
    'clientes' => (int)$pdo->query('SELECT COUNT(*) FROM clientes')->fetchColumn(),
    'citas' => (int)$pdo->query("SELECT COUNT(*) FROM citas WHERE estado IN ('pendiente','confirmada')")->fetchColumn(),
];
startLayout('Panel');
?>
<div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div>
<h1>Hola, <?= h(currentUser()['nombre']) ?>.</h1>
<p class="muted">Aquí puedes revisar la actividad del local.</p>
<div class="stats">
    <div><strong><?= $counts['inmuebles'] ?></strong><span>Propiedades</span></div>
    <div><strong><?= $counts['clientes'] ?></strong><span>Clientes</span></div>
    <div><strong><?= $counts['citas'] ?></strong><span>Citas pendientes</span></div>
</div>
<div class="actions">
    <a class="button" href="?p=inmuebles">Ver propiedades</a>
    <?php if (in_array(currentUser()['rol'], ['admin','asistente'], true)): ?>
        <a class="button secondary" href="?p=clientes">Registrar cliente</a>
    <?php endif; ?>
</div>
<?php endLayout(); ?>
