<?php
/** Funciones compartidas para seguridad, sesión y mensajes. */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function isLoggedIn(): bool
{
    static $checked = false;
    if (!isset($_SESSION['user']['id'])) return false;
    if (!$checked) {
        $checked = true;
        $stmt = getDB()->prepare('SELECT id,nombre,correo,rol FROM usuarios WHERE id=? AND activo=1');
        $stmt->execute([$_SESSION['user']['id']]);
        $user = $stmt->fetch();
        if (!$user) { unset($_SESSION['user']); return false; }
        $_SESSION['user'] = $user;
    }
    return isset($_SESSION['user']['id']);
}

function currentUser(): array
{
    return $_SESSION['user'] ?? [];
}

function isAdmin(): bool
{
    return (currentUser()['rol'] ?? '') === 'admin';
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ?p=login');
        exit;
    }
}

function requireRole(array $roles): void
{
    requireLogin();
    if (!in_array(currentUser()['rol'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('No tienes permiso para realizar esta acción.');
    }
}

function csrfField(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['csrf_token']) . '">';
}

function verifyCsrf(): void
{
    $received = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $received)) {
        http_response_code(400);
        exit('La solicitud expiró. Actualiza la página e inténtalo de nuevo.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash_message'] = ['message' => $message, 'type' => $type];
}

function showFlash(): void
{
    if (!empty($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        echo '<p class="' . h($flash['type']) . '">' . h($flash['message']) . '</p>';
    }
}
