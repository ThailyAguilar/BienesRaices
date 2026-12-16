# Bienes Raíces Quinta Avenida

Sistema web desarrollado con PHP y MariaDB para consultar inmuebles y gestionar clientes, citas, rentas, ventas y cuentas del personal.

## Descargar e instalar en Windows

1. Abre el repositorio BienesRaices en GitHub.
2. Pulsa **Code → Download ZIP**.
3. En Descargas, haz clic derecho sobre el ZIP y elige **Extraer todo**.
4. Copia la carpeta que contiene `index.php`, `setup.php`, `config`, `modules` y `database` a `C:\xampp\htdocs`.
5. Renómbrala **BienesRaices**. La ruta debe quedar como `C:\xampp\htdocs\BienesRaices\index.php`.
6. Instala XAMPP si hace falta. Abre su panel e inicia **Apache** y **MySQL**.

## Crear la base de datos

1. Abre http://localhost/phpmyadmin/
2. Para una instalación nueva, entra en **Importar** y selecciona `database/schema.sql`.
3. Ejecuta la importación. El archivo crea y selecciona la base `bienesraices` con tablas vacías.
4. En la carpeta del proyecto, copia `config.local.example.php` y renombra la copia como `config.local.php`.
5. Abre la copia y escribe los datos de tu MariaDB. En una instalación típica de XAMPP se usa lo siguiente.

```php
<?php
return [
    'host' => 'localhost',
    'database' => 'bienesraices',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

Usa la contraseña y el usuario reales de tu instalación. Guarda con **Ctrl + S**.

## Crear una cuenta y entrar

- Abre http://localhost/BienesRaices/setup.php para crear la primera cuenta administradora si la tabla de usuarios está vacía.
- También puedes abrir http://localhost/BienesRaices/?p=login y pulsar **Crear cuenta nueva** para la demostración local. Escribe nombre, correo y una contraseña de al menos 10 caracteres. Elige Administrador, Agente o Asistente.
- Después de crear la cuenta, inicia sesión con ese correo y contraseña.
- Si ya tienes una sesión abierta, pulsa **Salir** para probar otra cuenta.
- El registro libre está limitado a la computadora local. Para cuentas del personal, una administradora también puede usar **Usuarios**.

## Usar el sistema

- **Inicio y Catálogo** permiten consultar propiedades disponibles sin cuenta.
- **Solicitar visita** abre un formulario con nombre, teléfono, correo y fecha preferida.
- **Citas** permite al personal autorizado revisar solicitudes y confirmar o rechazar visitas.
- **Propiedades** permite registrar, consultar, modificar, dar de baja y reactivar inmuebles. Se puede indicar su modalidad de venta o renta y su disponibilidad.
- **Clientes** permite registrar y consultar clientes y guardar su identificación.
- **Operaciones** permite registrar ventas y rentas, adjuntar comprobantes y descargar contratos TXT.
- Las rentas nuevas duran 12 meses. En **Rentas → Renovar 12 meses** se registra el período siguiente y se genera otro contrato con la misma renta y depósito. **Desalquilar** finaliza la renta.
- **Usuarios** permite a una administradora crear, consultar, modificar, dar de baja y reactivar otras cuentas. La cuenta en uso no puede darse de baja.

## Activar correos de prueba

Los avisos requieren una cuenta Gmail configurada. Sin ella, las solicitudes se guardan y se pueden gestionar desde Citas.

1. Activa la verificación en dos pasos de tu cuenta Google.
2. Genera una contraseña de aplicación en https://myaccount.google.com/apppasswords
3. Copia `config/mail.example.json` como `config/mail.local.json`.
4. Escribe el mismo Gmail en `username` y `from`. En `password` coloca la contraseña de aplicación sin espacios. Conserva `smtp.gmail.com` en `host`.
5. Guarda el archivo. Consulta la guía de Google en https://support.google.com/mail/answer/185833?hl=es si necesitas ayuda.

Al solicitar una visita, el visitante recibe un acuse y el correo configurado en `from` recibe el aviso. Al confirmar o rechazar, el visitante recibe el resultado. Revisa también la carpeta de spam. Cada instalación necesita su propia configuración de correo.

## Actualizar una base existente

Haz una copia de seguridad antes de modificar la base. Para una instalación que ya tiene datos, selecciona su base en phpMyAdmin e importa únicamente las migraciones pendientes.

- `database/actualizar_gestion.sql` agrega los campos de gestión a la estructura anterior. Ejecútalo una sola vez si faltan esos campos.
- `database/solicitudes_cita.sql` crea la tabla de solicitudes públicas.
- `database/renovaciones.sql` crea la tabla de renovaciones.

Las rentas anteriores conservan su plazo original. Una instalación nueva con `database/schema.sql` ya incluye estas tablas.

## Si algo falla

- Si localhost no abre, inicia Apache y MySQL en XAMPP y revisa la ubicación de la carpeta.
- Si falla la conexión, revisa `config.local.php` y el nombre de la base en phpMyAdmin.
- Si no aparecen propiedades, registra una desde el panel y comprueba que esté activa y disponible.
- Si falla el correo, revisa que la contraseña de aplicación corresponda al Gmail configurado.
- Mantén privadas las credenciales de `config.local.php` y `config/mail.local.json`, así como identificaciones y comprobantes. Estos archivos locales se excluyen de Git.

## Archivos principales

- `index.php` dirige las páginas del sistema.
- `modules/` contiene las pantallas y sus acciones.
- `includes/` contiene funciones y la plantilla visual.
- `config/` contiene la configuración de la aplicación y los ejemplos.
- `database/` contiene la estructura y las migraciones.
- `storage/photos/` guarda fotos del catálogo.
- `storage/private/` guarda documentos privados.

El registro libre de administradores está habilitado solo para la demostración local. Para publicar el sistema, configura la base y el correo del servidor y administra las cuentas desde el panel.
