<?php
/** Solicitud pública de visita a una propiedad disponible. */
require_once __DIR__.'/../includes/correo.php';
$pdo=getDB();
$id=(int)($_GET['id'] ?? $_POST['inmueble_id'] ?? 0);
$stmt=$pdo->prepare("SELECT id,titulo,ciudad FROM inmuebles WHERE id=? AND activo=1 AND estado='disponible'");
$stmt->execute([$id]);
$property=$stmt->fetch();
$error='';
$sent=!empty($_SESSION['solicitud_enviada']);
$sentMail=!empty($_SESSION['solicitud_correo']);
unset($_SESSION['solicitud_correo']);
unset($_SESSION['solicitud_enviada']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $name=trim($_POST['nombre'] ?? '');
    $phone=trim($_POST['telefono'] ?? '');
    $email=trim($_POST['correo'] ?? '');
    $dateText=$_POST['fecha_hora'] ?? '';
    $message=trim($_POST['mensaje'] ?? '');
    $date=DateTime::createFromFormat('!Y-m-d\TH:i',$dateText);
    if (!$property) $error='Esta propiedad ya no está disponible.';
    elseif (!empty($_POST['website'])) $error='No se pudo enviar la solicitud.';
    elseif (time()-(int)($_SESSION['ultima_solicitud'] ?? 0)<60) $error='Espera un minuto antes de enviar otra solicitud.';
    elseif ($name==='' || strlen($name)>150 || !preg_match('/^[0-9+() .-]{7,30}$/',$phone) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || strlen($message)>2000) $error='Revisa tu nombre, teléfono y correo.';
    elseif (!$date || $date->format('Y-m-d\TH:i')!==$dateText || $date<=new DateTime() || $date>new DateTime('+90 days')) $error='Elige una fecha futura dentro de los próximos 90 días.';
    else {
        $recent=$pdo->prepare('SELECT COUNT(*) FROM solicitudes_cita WHERE correo=? AND creado_en > DATE_SUB(NOW(), INTERVAL 10 MINUTE)');
        $recent->execute([$email]);
        if ($recent->fetchColumn()) {
            $error='Ya recibimos una solicitud para ese correo recientemente. Espera unos minutos.';
        } elseif (!permitirAvisoPublico()) {
            $error='Se alcanzó el límite de solicitudes. Intenta más tarde.';
        } else {
        $stmt=$pdo->prepare('INSERT INTO solicitudes_cita(inmueble_id,nombre,telefono,correo,fecha_hora,mensaje) VALUES(?,?,?,?,?,?)');
        $stmt->execute([$id,$name,$phone,$email,$date->format('Y-m-d H:i:s'),$message]);
        $_SESSION['ultima_solicitud']=time();
        $body="Recibimos tu solicitud de visita a ".$property['titulo'].".\nFecha y hora preferidas: ".$date->format('d/m/Y H:i')." (hora de Ciudad de México).\nEl personal revisará la solicitud y te avisará si se confirma.";
        $_SESSION['solicitud_correo']=enviarAvisoVisita($email,'Solicitud de visita recibida',$body);
        $encargado=correoEncargadoVisitas();
        if ($encargado) {
            $aviso="Hay una nueva solicitud de visita.\nPropiedad: ".$property['titulo']."\nNombre: ".$name."\nCorreo: ".$email."\nTeléfono: ".$phone."\nFecha solicitada: ".$date->format('d/m/Y H:i')."\nEntra al panel de Citas para confirmar o cancelar.";
            enviarAvisoVisita($encargado,'Nueva solicitud de visita',$aviso);
        }
        $_SESSION['solicitud_enviada']=true;
        header('Location: ?p=solicitar-cita&id='.$id); exit;
        }
    }
}
startLayout('Solicitar visita',true);
?>
<div class="eyebrow">CATÁLOGO</div><h1>Solicitar visita</h1>
<?php if ($sent): ?>
<p class="success">Tu solicitud fue enviada. El personal revisará la fecha y se pondrá en contacto contigo.</p>
<?php if ($sentMail): ?><p>Enviamos un correo de recepción.</p><?php else: ?><p class="muted">No se pudo enviar el correo de recepción. Tu solicitud sí quedó guardada.</p><?php endif; ?>
<a class="button secondary" href="?p=catalogo">Volver al catálogo</a>
<?php elseif (!$property): ?>
<p class="error">Esta propiedad no está disponible.</p><a class="button secondary" href="?p=catalogo">Volver al catálogo</a>
<?php else: ?>
<p>Propiedad: <strong><?= h($property['titulo']) ?></strong> · <?= h($property['ciudad']) ?></p>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form class="formgrid" method="post">
    <?= csrfField() ?>
    <input type="hidden" name="inmueble_id" value="<?= (int)$id ?>">
    <div hidden><label>Sitio web<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <label>Nombre completo<input name="nombre" maxlength="150" autocomplete="name" required value="<?= h($_POST['nombre'] ?? '') ?>"></label>
    <label>Teléfono<input name="telefono" type="tel" maxlength="30" autocomplete="tel" required value="<?= h($_POST['telefono'] ?? '') ?>"></label>
    <label>Correo<input name="correo" type="email" maxlength="190" autocomplete="email" required value="<?= h($_POST['correo'] ?? '') ?>"></label>
    <label>Fecha y hora preferidas<input name="fecha_hora" type="datetime-local" min="<?= date('Y-m-d\TH:i') ?>" max="<?= date('Y-m-d\TH:i',strtotime('+90 days')) ?>" required value="<?= h($_POST['fecha_hora'] ?? '') ?>"></label>
    <label class="wide">Mensaje opcional<textarea name="mensaje" maxlength="2000" rows="3"><?= h($_POST['mensaje'] ?? '') ?></textarea></label>
    <button>Enviar solicitud</button>
    <a class="button secondary" href="?p=catalogo">Volver al catálogo</a>
</form>
<?php endif; endLayout(); ?>
