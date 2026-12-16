<?php
/** Agenda del local y citas asignadas a cada agente. */
require_once __DIR__.'/../includes/correo.php';
$pdo = getDB();
$role = currentUser()['rol'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin','asistente']);
    verifyCsrf();
    if (in_array($_POST['accion'] ?? '', ['confirmar_solicitud','cancelar_solicitud'], true)) {
        $requestId=(int)($_POST['solicitud_id'] ?? 0);
        try {
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('SELECT s.*,i.titulo AS titulo_inmueble,i.activo,i.estado AS estado_inmueble FROM solicitudes_cita s JOIN inmuebles i ON i.id=s.inmueble_id WHERE s.id=? FOR UPDATE');
            $stmt->execute([$requestId]); $request=$stmt->fetch();
            if (!$request || $request['estado']!=='pendiente') throw new RuntimeException('La solicitud ya fue atendida.');
            if ($_POST['accion']==='confirmar_solicitud') {
                if (!$request['activo'] || $request['estado_inmueble']!=='disponible' || new DateTime($request['fecha_hora'])<=new DateTime()) throw new RuntimeException('La propiedad o la fecha ya no está disponible.');
                $agent=($_POST['agente_id'] ?? '')!==''?(int)$_POST['agente_id']:null;
                if ($agent!==null) {
                    $check=$pdo->prepare('SELECT COUNT(*) FROM agentes WHERE id=? AND activo=1'); $check->execute([$agent]);
                    if (!$check->fetchColumn()) throw new RuntimeException('Selecciona un agente válido.');
                }
                $pdo->prepare("INSERT INTO citas(inmueble_id,agente_id,fecha_hora,estado,notas) VALUES(?,?,?,'confirmada',?)")->execute([$request['inmueble_id'],$agent,$request['fecha_hora'],$request['mensaje']]);
                $citaId=(int)$pdo->lastInsertId();
                $pdo->prepare("UPDATE solicitudes_cita SET estado='confirmada',cita_id=? WHERE id=?")->execute([$citaId,$requestId]);
                $message='Visita confirmada en la agenda. Contacta a la persona para avisarle.';
            } else {
                $pdo->prepare("UPDATE solicitudes_cita SET estado='cancelada' WHERE id=?")->execute([$requestId]);
                $message='Solicitud cancelada.';
            }
            $pdo->commit();
            $confirmed=$_POST['accion']==='confirmar_solicitud';
            $title=$request['titulo_inmueble'];
            $dateLabel=date('d/m/Y H:i',strtotime($request['fecha_hora']));
            $subject=$confirmed?'Visita confirmada':'Solicitud de visita rechazada';
            $body=$confirmed
                ?"Tu visita a ".$title." está confirmada.\nFecha y hora: ".$dateLabel." (hora de Ciudad de México)."
                :"Tu solicitud de visita a ".$title." para el ".$dateLabel." no pudo ser aceptada. Puedes solicitar otra fecha desde el catálogo.";
            $sent=enviarAvisoVisita($request['correo'],$subject,$body);
            $message=($confirmed?'Visita confirmada.':'Solicitud cancelada.').($sent?' Correo enviado.':' No se pudo enviar el correo; avisa a la persona por otro medio.');
            flash($message);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($e instanceof RuntimeException && !($e instanceof PDOException)?$e->getMessage():'No se pudo atender la solicitud.','error');
        }
        header('Location: ?p=citas'); exit;
    }
    $propertyId = (int)($_POST['inmueble_id'] ?? 0);
    $clientId = (int)($_POST['cliente_id'] ?? 0);
    $agentId = ($_POST['agente_id'] ?? '') !== '' ? (int)$_POST['agente_id'] : null;
    $dateTime = str_replace('T', ' ', $_POST['fecha_hora'] ?? '');
    if ($propertyId < 1 || $clientId < 1 || $dateTime === '') {
        flash('Elige una propiedad, un cliente y la fecha de la cita.', 'error');
    } else {
        $check = $pdo->prepare("SELECT COUNT(*) FROM inmuebles WHERE id=? AND activo=1 AND estado='disponible'");
        $check->execute([$propertyId]);
        $clientCheck = $pdo->prepare('SELECT COUNT(*) FROM clientes WHERE id=? AND activo=1');
        $clientCheck->execute([$clientId]);
        if (!$check->fetchColumn() || !$clientCheck->fetchColumn()) {
            flash('Selecciona una propiedad disponible y un cliente activo.', 'error');
            header('Location: ?p=citas'); exit;
        }
        $insert = $pdo->prepare("INSERT INTO citas(inmueble_id,cliente_id,agente_id,fecha_hora,estado,notas) VALUES(?,?,?,?,'pendiente',?)");
        $insert->execute([$propertyId,$clientId,$agentId,$dateTime,trim($_POST['notas'] ?? '')]);
        flash('La cita quedó agendada.');
        header('Location: ?p=citas');
        exit;
    }
}
if ($role === 'agente') {
    $query = $pdo->prepare('SELECT c.*,i.titulo,COALESCE(cl.nombre,s.nombre) AS nombre,cl.apellidos FROM citas c LEFT JOIN solicitudes_cita s ON s.cita_id=c.id LEFT JOIN inmuebles i ON i.id=c.inmueble_id LEFT JOIN clientes cl ON cl.id=c.cliente_id JOIN agentes a ON a.id=c.agente_id WHERE a.usuario_id=? ORDER BY c.fecha_hora DESC');
    $query->execute([currentUser()['id']]);
} else {
    $query = $pdo->query('SELECT c.*,i.titulo,COALESCE(cl.nombre,s.nombre) AS nombre,cl.apellidos FROM citas c LEFT JOIN solicitudes_cita s ON s.cita_id=c.id LEFT JOIN inmuebles i ON i.id=c.inmueble_id LEFT JOIN clientes cl ON cl.id=c.cliente_id ORDER BY c.fecha_hora DESC');
}
$appointments = $query->fetchAll();
$properties = $pdo->query("SELECT id,titulo FROM inmuebles WHERE activo=1 AND estado='disponible' ORDER BY titulo")->fetchAll();
$clients = $pdo->query('SELECT id,nombre,apellidos FROM clientes WHERE activo=1 ORDER BY apellidos,nombre')->fetchAll();
$agents = $pdo->query('SELECT id,nombre FROM agentes WHERE activo=1 ORDER BY nombre')->fetchAll();
$requests=[];
if (in_array($role,['admin','asistente'],true)) {
    $requests=$pdo->query("SELECT s.*,i.titulo FROM solicitudes_cita s JOIN inmuebles i ON i.id=s.inmueble_id WHERE s.estado='pendiente' ORDER BY s.fecha_hora")->fetchAll();
}
startLayout('Citas');
?>
<div class="eyebrow">AGENDA DEL LOCAL</div><h1>Citas</h1>
<?php if (in_array($role, ['admin','asistente'], true)): ?>
<h2>Solicitudes desde el catálogo</h2>
<?php if (!$requests): ?><p class="muted">No hay solicitudes pendientes.</p><?php endif; ?>
<?php foreach ($requests as $request): ?>
<section class="card pad">
    <h3><?= h($request['titulo']) ?></h3>
    <p><?= h($request['nombre']) ?> · <?= h($request['telefono']) ?> · <?= h($request['correo']) ?></p>
    <p>Fecha solicitada: <?= h($request['fecha_hora']) ?></p>
    <?php if ($request['mensaje']): ?><p><?= h($request['mensaje']) ?></p><?php endif; ?>
    <form method="post">
        <?= csrfField() ?><input type="hidden" name="solicitud_id" value="<?= (int)$request['id'] ?>">
        <label>Agente<select name="agente_id"><option value="">Sin asignar</option><?php foreach ($agents as $agent): ?><option value="<?= (int)$agent['id'] ?>"><?= h($agent['nombre']) ?></option><?php endforeach; ?></select></label>
        <button class="small" name="accion" value="confirmar_solicitud">Confirmar visita</button>
        <button class="small" name="accion" value="cancelar_solicitud">Rechazar solicitud</button>
    </form>
</section>
<?php endforeach; ?>
<h2>Agendar desde el panel</h2>
<?php endif; ?>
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
