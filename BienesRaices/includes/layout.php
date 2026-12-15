<?php
/** Inicio de la plantilla visual del sitio. Conserva los estilos actuales. */
function startLayout(string $title, bool $publicPage = false): void
{
    isLoggedIn();
    $user = currentUser();
    ?>
    <!doctype html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> · Quinta Avenida</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
    <header class="top">
        <a class="brand" href="?">BIENES RAÍCES <b>QUINTA AVENIDA</b></a>
        <nav>
            <a href="?">Inicio</a>
            <a href="?p=catalogo">Catálogo</a>
            <?php if (isLoggedIn()): ?>
                <a href="?p=panel">Panel</a>
                <a href="?p=inmuebles">Propiedades</a>
                <?php if (in_array($user['rol'], ['admin', 'asistente'], true)): ?>
                    <a href="?p=clientes">Clientes</a>
                    <a href="?p=citas">Citas</a>
                    <a href="?p=operaciones">Operaciones</a>
                <?php endif; ?>
                <?php if ($user['rol'] === 'admin'): ?>
                    <a href="?p=usuarios">Usuarios</a>
                <?php endif; ?>
                <a href="?p=salir">Salir</a>
            <?php else: ?>
                <a href="?p=login">Login</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
    <?php
    if (isLoggedIn()) {
        showFlash();
    }
}

function endLayout(): void
{
    ?>
    </main>
    <footer>Bienes Raíces Quinta Avenida</footer>
    </body>
    </html>
    <?php
}
