<?php
/** Entrada principal: valida el acceso y carga el módulo solicitado. */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/layout.php';

$page = $_GET['p'] ?? 'inicio';
$publicPages = ['inicio', 'catalogo', 'login', 'registro', 'salir', 'solicitar-cita'];

if (!in_array($page, $publicPages, true)) {
    requireLogin();
}

$pages = [
    'inicio' => 'Inicio.php',
    'catalogo' => 'Inicio.php',
    'solicitar-cita' => 'SolicitarCita.php',
    'login' => 'Login.php',
    'registro' => 'Registro.php',
    'salir' => 'Salir.php',
    'panel' => 'Panel.php',
    'inmuebles' => 'Inmuebles.php',
    'clientes' => 'Clientes.php',
    'citas' => 'Citas.php',
    'operaciones' => 'Operaciones.php',
    'documento' => 'Documento.php',
    'usuarios' => 'Usuarios.php',
];

if (!isset($pages[$page])) {
    http_response_code(404);
    $pageTitle = 'Página no encontrada';
    startLayout($pageTitle);
    echo '<h1>Esta página no está disponible.</h1><a class="button" href="?">Volver al inicio</a>';
    endLayout();
    exit;
}

require __DIR__ . '/modules/' . $pages[$page];
