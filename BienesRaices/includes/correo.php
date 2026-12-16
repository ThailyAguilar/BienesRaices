<?php
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__.'/PHPMailer/Exception.php';
require_once __DIR__.'/PHPMailer/PHPMailer.php';
require_once __DIR__.'/PHPMailer/SMTP.php';

function enviarAvisoVisita(string $correo, string $asunto, string $mensaje): bool
{
    try {
        $path=dirname(__DIR__).'/config/mail.local.json';
        if (!is_file($path)) return false;
        $config=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        $mail=new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host=$config['host'];
        $mail->SMTPAuth=true;
        $mail->Username=$config['username'];
        $mail->Password=$config['password'];
        $mail->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port=587;
        $mail->Timeout=10;
        $mail->CharSet='UTF-8';
        $mail->setFrom($config['from'],'Bienes Raíces Quinta Avenida');
        $mail->addAddress($correo);
        $mail->Subject=$asunto;
        $mail->Body=$mensaje;
        $mail->isHTML(false);
        return $mail->send();
    } catch (Throwable $e) {
        error_log('BienesRaices: no se pudo enviar el aviso de visita.');
        return false;
    }
}

function permitirAvisoPublico(): bool
{
    $file=@fopen(dirname(__DIR__).'/storage/private/limites_visitas.json','c+');
    if (!$file) return false;
    if (!flock($file,LOCK_EX)) { fclose($file); return false; }
    try {
        $entries=json_decode(stream_get_contents($file),true);
        if (!is_array($entries)) $entries=[];
        $now=time();
        $entries=array_values(array_filter($entries,fn($e)=>is_array($e) && ($e['time'] ?? 0)>$now-3600));
        $ip=hash('sha256',$_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $count=count(array_filter($entries,fn($e)=>($e['ip'] ?? '')===$ip));
        if ($count>=5 || count($entries)>=60) return false;
        $entries[]=['ip'=>$ip,'time'=>$now];
        rewind($file);
        if (!ftruncate($file,0)) return false;
        return fwrite($file,json_encode($entries))!==false;
    } finally {
        flock($file,LOCK_UN);
        fclose($file);
    }
}

function correoEncargadoVisitas(): ?string
{
    try {
        $path=dirname(__DIR__).'/config/mail.local.json';
        if (!is_file($path)) return null;
        $config=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        $email=$config['from'] ?? '';
        return filter_var($email,FILTER_VALIDATE_EMAIL)?$email:null;
    } catch (Throwable $e) {
        return null;
    }
}
