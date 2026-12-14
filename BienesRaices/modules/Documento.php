<?php
/** Entrega de contratos y comprobantes solo al personal autorizado. */
requireRole(['admin','asistente']);
$pdo = getDB();
$kind = $_GET['tipo'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$document = null;
if ($kind === 'renta') {
    $documentId = (int)($_GET['doc_id'] ?? 0);
    $statement = $pdo->prepare('SELECT ruta_privada,nombre_original FROM documentos_renta WHERE id=? AND renta_id=?');
    $statement->execute([$documentId,$id]);
    $document = $statement->fetch();
} elseif ($kind === 'venta') {
    $column = ($_GET['archivo'] ?? '') === 'contrato' ? 'ruta_contrato' : 'ruta_comprobante';
    $statement = $pdo->prepare("SELECT $column AS path FROM ventas WHERE id=?");
    $statement->execute([$id]);
    $sale = $statement->fetch();
    if ($sale && $sale['path']) $document = ['ruta_privada'=>$sale['path'],'nombre_original'=>basename($sale['path'])];
}
if (!$document || !$document['ruta_privada']) {
    http_response_code(404);
    exit('El documento no existe.');
}
$folder = realpath(dirname(__DIR__) . '/storage/private');
$file = realpath($folder . DIRECTORY_SEPARATOR . basename($document['ruta_privada']));
if (!$file || !str_starts_with($file, $folder . DIRECTORY_SEPARATOR) || !is_file($file)) {
    http_response_code(404);
    exit('El documento no está disponible.');
}
$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$types = ['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
if (!isset($types[$extension])) {
    http_response_code(415);
    exit('Formato de documento no permitido.');
}
header('Content-Type: ' . $types[$extension]);
header('Content-Length: ' . filesize($file));
$downloadName = preg_replace('/[^A-Za-z0-9_. -]/', '_', basename($document['nombre_original']));
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
readfile($file);
