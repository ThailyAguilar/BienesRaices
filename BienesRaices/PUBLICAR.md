# Publicar BienesRaices (InfinityFree)

Este proyecto requiere PHP con PDO MySQL y MariaDB/MySQL. El catálogo es público; el acceso del personal está en `index.php?p=login`.

## Antes de publicar

1. Crea un sitio gratuito y un subdominio en InfinityFree.
2. En el panel del sitio, crea una base MySQL/MariaDB y guarda el host, nombre de base, usuario y contraseña que muestra el panel.
3. En phpMyAdmin del hosting, selecciona esa base y usa **Importar** para cargar `database/bienesraices.sql`. Ese archivo contiene solo la estructura vacía, no usuarios ni datos personales.
4. Sube los archivos del proyecto a la carpeta `htdocs` del sitio. No subas `.git` ni el archivo local `config.local.php`.
5. Crea en la carpeta raíz del sitio `config.local.php`, usando como guía `config.local.example.php`, y llena los datos de conexión del hosting. No compartas esos datos en GitHub.
6. Asegúrate de que `storage/private` y `storage/photos` existan. Guarda contratos y comprobantes en la carpeta privada, no en `htdocs` público.
7. Abre `https://TU-SUBDOMINIO/setup.php` y crea la primera cuenta administradora. Después entra en `https://TU-SUBDOMINIO/index.php?p=login`.
8. Desde **Usuarios**, crea una cuenta de asistente para la maestra.

El hosting gratuito puede tener límites de recursos y tamaño de archivos. La aplicación limita los documentos a 10 MB cada uno. Usa únicamente datos de demostración o información que tengas permiso de publicar.
