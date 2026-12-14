# BienesRaices

Aplicación para **Bienes Raíces Quinta Avenida**, organizada con PHP y MariaDB para ejecutarse en XAMPP.

## Abrir en local
1. Inicia Apache y MySQL en XAMPP.
2. Abre `http://localhost/BienesRaices/setup.php` para crear el primer usuario administrador del local.
3. Entra a `http://localhost/BienesRaices/` para ver el catálogo público o pulsa **Login** para entrar al panel.

## Estructura
- `config/config.php`: conexión PDO y sesión.
- `includes/helpers.php`: funciones de acceso, protección CSRF y mensajes.
- `includes/layout.php`: plantilla que conserva el diseño actual.
- `modules/`: catálogo, login, panel, propiedades, clientes, citas, usuarios y operaciones.
- `database/schema.sql`: estructura de la base `bienesraices`.
- `storage/private/`: contratos y comprobantes protegidos.
- `storage/photos/`: fotos para el catálogo.

El catálogo se consulta sin cuenta. El personal inicia sesión; el administrador crea las cuentas de asistentes y agentes desde **Usuarios**. Los contratos y comprobantes se guardan fuera del acceso público.

La configuración `config.local.php` no se incluye en Git. La exportación `bienesraices.sql` es un respaldo de la base.
