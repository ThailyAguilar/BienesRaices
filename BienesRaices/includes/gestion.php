<?php
/** Archivos privados y contratos de operaciones. */
function guardarIdentificacion(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Adjunta una identificación PDF, JPG o PNG de máximo 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    if (!isset($types[$mime])) throw new RuntimeException('La identificación debe ser PDF, JPG o PNG.');
    $name = bin2hex(random_bytes(20)).'.'.$types[$mime];
    if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__).'/storage/private/'.$name)) {
        throw new RuntimeException('No se pudo guardar la identificación.');
    }
    return $name;
}

// Calcula aniversarios desde la fecha original, incluso para el 29 de febrero.
function aniversarioRenta(string $inicio, int $meses): DateTimeImmutable
{
    $base=new DateTimeImmutable($inicio);
    $primero=$base->modify('first day of this month')->modify('+'.$meses.' months');
    return $primero->setDate((int)$primero->format('Y'),(int)$primero->format('m'),min((int)$base->format('d'),(int)$primero->format('t')));
}

function contratoRenta(array $propiedad, array $cliente, array $datos, string $encargado): string
{
    $nombre = trim($cliente['nombre'].' '.$cliente['apellidos']);
    $renta = number_format((float)$datos['renta_mensual'], 2, '.', ',');
    $deposito = number_format((float)$datos['deposito'], 2, '.', ',');
    $fin=aniversarioRenta($datos['fecha_inicio'],(int)$datos['meses'])->modify('-1 day')->format('Y-m-d');
    return "CONTRATO DE ARRENDAMIENTO\nBIENES RAÍCES QUINTA AVENIDA\n\n".
        "Fecha de inicio: {$datos['fecha_inicio']}\nEncargado del local: {$encargado}\n".
        "Inquilino: {$nombre}\nIdentificación: ".($cliente['identificacion'] ?: 'Registrada en el expediente')."\n\n".
        "INMUEBLE\n{$propiedad['titulo']}\nTipo: {$propiedad['tipo']}\nDirección: {$propiedad['direccion']}, {$propiedad['ciudad']}\n".
        "Descripción: {$propiedad['descripcion']}\n\nCONDICIONES\n".
        "Plazo: {$datos['meses']} meses, hasta el {$fin}. La renovación requiere acuerdo de ambas partes por otro período de 12 meses.\nRenta mensual: \${$renta} MXN.\nDepósito en garantía: \${$deposito} MXN.\n".
        "El depósito podrá aplicarse a daños atribuibles al inquilino, previa revisión del inmueble. Se devolverá el saldo que corresponda al finalizar la renta.\n".
        "El encargado coordinará las reparaciones necesarias del inmueble. El inquilino avisará oportunamente de cualquier daño. Los daños causados por uso indebido serán responsabilidad del inquilino.\n\n".
        "FIRMAS\nEncargado: {$encargado}\nFirma: ______________________________\n\nInquilino: {$nombre}\nFirma: ______________________________\n";
}

function contratoVenta(array $propiedad, array $cliente, array $datos, string $encargado): string
{
    $nombre = trim($cliente['nombre'].' '.$cliente['apellidos']);
    $precio = number_format((float)$datos['precio_final'], 2, '.', ',');
    return "CONTRATO DE COMPRAVENTA\nBIENES RAÍCES QUINTA AVENIDA\n\n".
        "Fecha de compra: {$datos['fecha_compra']}\nComprador: {$nombre}\nEncargado: {$encargado}\n\n".
        "INMUEBLE\n{$propiedad['titulo']}\nTipo: {$propiedad['tipo']}\nDirección: {$propiedad['direccion']}, {$propiedad['ciudad']}\n".
        "Descripción: {$propiedad['descripcion']}\n\nPrecio de compra: \${$precio} MXN.\n".
        "Referencia de pago: ".($datos['referencia_pago'] ?: 'Consultar comprobante adjunto')."\n\n".
        "FIRMAS\nEncargado: {$encargado}\nFirma: ______________________________\n\nComprador: {$nombre}\nFirma: ______________________________\n";
}
