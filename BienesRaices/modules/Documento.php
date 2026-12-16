<?php
/** Descarga autorizada de contratos y comprobantes privados. */
requireRole(['admin','asistente']);
$pdo=getDB();
$kind=$_GET['tipo'] ?? ''; $id=(int)($_GET['id'] ?? 0); $requested=$_GET['archivo'] ?? '';
$text=null; $path=null; $name='documento';
if ($id>0 && $kind==='cliente') {
    $stmt=$pdo->prepare('SELECT identificacion_archivo FROM clientes WHERE id=?'); $stmt->execute([$id]); $row=$stmt->fetch();
    if ($row) { $path=$row['identificacion_archivo']; $name='identificacion-'.$id; }
} elseif ($id>0 && $kind==='renovacion') {
    $stmt=$pdo->prepare('SELECT contrato_texto FROM renovaciones_renta WHERE id=?'); $stmt->execute([$id]); $row=$stmt->fetch();
    if ($row) { $text=$row['contrato_texto']; $name='renovacion-renta-'.$id; }
} elseif ($id>0 && $kind==='renta') {
    if ($requested==='contrato') {
        $stmt=$pdo->prepare('SELECT contrato_texto FROM rentas WHERE id=?'); $stmt->execute([$id]); $row=$stmt->fetch();
        if ($row) { $text=$row['contrato_texto']; $name='contrato-renta-'.$id; }
    } else {
        $stmt=$pdo->prepare('SELECT ruta_privada,nombre_original FROM documentos_renta WHERE id=? AND renta_id=?');
        $stmt->execute([(int)($_GET['doc_id'] ?? 0),$id]); $row=$stmt->fetch();
        if ($row) { $path=$row['ruta_privada']; $name=pathinfo($row['nombre_original'],PATHINFO_FILENAME); }
    }
} elseif ($id>0 && $kind==='venta') {
    $stmt=$pdo->prepare('SELECT contrato_texto,ruta_contrato,ruta_comprobante FROM ventas WHERE id=?'); $stmt->execute([$id]); $row=$stmt->fetch();
    if ($row && $requested==='contrato') { $text=$row['contrato_texto']; $path=$row['ruta_contrato']; $name='contrato-venta-'.$id; }
    elseif ($row && $requested==='pago') { $path=$row['ruta_comprobante']; $name='comprobante-pago-'.$id; }
}
if ($text !== null && $text !== '') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$name.'.txt"');
    header('X-Content-Type-Options: nosniff');
    echo $text; exit;
}
$folder=realpath(dirname(__DIR__).'/storage/private');
$file=$path && $folder ? realpath($folder.DIRECTORY_SEPARATOR.basename($path)) : false;
if (!$file || !str_starts_with($file,$folder.DIRECTORY_SEPARATOR) || !is_file($file)) { http_response_code(404); exit('El documento no está disponible.'); }
$ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));
$types=['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
if (!isset($types[$ext])) { http_response_code(415); exit('Formato no permitido.'); }
$name=preg_replace('/[^A-Za-z0-9_. -]/','_',$name);
header('Content-Type: '.$types[$ext]);
header('Content-Length: '.filesize($file));
header('Content-Disposition: attachment; filename="'.$name.'.'.$ext.'"');
header('X-Content-Type-Options: nosniff');
readfile($file);
