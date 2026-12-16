# Bienes Raíces Quinta Avenida

## Actualizar una instalación existente

1. Guarda una copia de la base y de los archivos del sitio.
2. En phpMyAdmin del hosting selecciona la base del sitio e importa database/actualizar_gestion.sql una sola vez. Agrega columnas y conserva los registros existentes.
3. Sube los archivos PHP y CSS actualizados a htdocs. Conserva config.local.php del hosting y las fotos y documentos de storage. Mantén la contraseña de MySQL fuera de GitHub.
4. Entra con la cuenta administradora. En Clientes agrega la identificación de quienes aún no tengan archivo antes de registrar una renta.

La base local se puede actualizar con C:\xampp\php\php.exe database\migrar_local.php desde la carpeta del proyecto. El script solo acepta la base local bienesraices.

## Instalación nueva

Crea una base MySQL en el hosting e importa la estructura nueva de bienesraices.sql. No contiene usuarios ni datos personales. Copia los archivos del sitio a htdocs y crea config.local.php con los datos MySQL del hosting siguiendo config.local.example.php. Conserva storage/private protegido y storage/photos disponible para las fotos. Abre setup.php para crear la primera cuenta administradora.

## Operación

En Propiedades se pueden consultar, modificar, dar de baja y reactivar inmuebles. En Clientes se registra la identificación privada. En Operaciones se elige renta o venta y se descargan los contratos TXT. Desalquilar finaliza la renta y conserva el historial. En Usuarios se pueden consultar, modificar y quitar el acceso a las cuentas del personal.

Los contratos son formatos básicos editables antes de firmar. Revisa sus condiciones para el uso real.
## Renovaciones de renta

En una instalación existente importa database/renovaciones.sql en la base del sitio antes de actualizar los archivos PHP. Las rentas nuevas duran 12 meses. El botón Renovar 12 meses registra el siguiente período y genera un contrato TXT con la misma renta y depósito.
