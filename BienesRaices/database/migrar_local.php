<?php
/** Ejecutar desde la terminal de XAMPP para actualizar la base local. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$config=require dirname(__DIR__).'/config.local.php';
if (!in_array($config['host'],['localhost','127.0.0.1'],true) || $config['database']!=='bienesraices') {
    exit("La configuración no apunta a bienesraices local. No se hicieron cambios.\n");
}
try {
    $pdo=new PDO('mysql:host='.$config['host'].';dbname='.$config['database'].';charset=utf8mb4',$config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $columns=[
        'inmuebles'=>['activo'=>'TINYINT(1) NOT NULL DEFAULT 1'],
        'clientes'=>['activo'=>'TINYINT(1) NOT NULL DEFAULT 1','identificacion_archivo'=>'VARCHAR(255) NULL'],
        'rentas'=>['estado'=>"ENUM('vigente','finalizada') NOT NULL DEFAULT 'vigente'",'fecha_fin'=>'DATE NULL','contrato_texto'=>'TEXT NULL'],
        'ventas'=>['contrato_texto'=>'TEXT NULL']
    ];
    foreach ($columns as $table=>$fields) {
        $existing=$pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($fields as $field=>$definition) {
            if (!in_array($field,$existing,true)) $pdo->exec("ALTER TABLE $table ADD COLUMN $field $definition");
        }
    }
    echo "Estructura local actualizada.\n";
} catch (Throwable $e) {
    fwrite(STDERR,"No se pudo actualizar la estructura local. Revisa la conexión y los permisos.\n");
    exit(1);
}
