# Proyecto de título: JJVV Digital

Sistema web para la digitalización y centralización de la gestión administrativa de una Junta de Vecinos.

## Instalación local para la revisión del proyecto

### 1. Descargar y extraer el proyecto

Desde el enlace de Google Drive recibido, descargar el archivo ZIP y seleccionar **Extraer todo** en el Explorador de Windows. Abrir la carpeta extraída que contiene el archivo `artisan`. Para iniciar PowerShell en esa ubicación, escribir `powershell` en la barra de direcciones del Explorador y presionar **Enter**.

### 2. Verificar los requisitos

Para esta instalación se requiere PHP 8.4 (versión 8.4.1 o posterior de esa rama), Composer 2, Node.js 22.12 o superior con npm y MySQL Server 8 con su cliente de línea de comandos. Se necesita conexión a internet durante la descarga de las dependencias.

Instalar las herramientas que falten y comprobar en PowerShell las versiones disponibles y los módulos de PHP con los siguientes comandos.

```powershell
php -v
composer --version
node -v
npm.cmd -v
php -m
```

Verificar que `pdo_mysql` figure en la lista de módulos. Si falta, ejecutar `php --ini` y abrir el archivo indicado en **Loaded Configuration File**. Quitar el punto y coma inicial de la línea `extension=pdo_mysql`, guardar el archivo y volver a ejecutar `php -m`.

### 3. Crear la base de datos de revisión en MySQL

Con el servicio MySQL en ejecución, abrir **MySQL Command Line Client** e ingresar la contraseña de administración definida al instalar el servidor. En la consola de MySQL, ejecutar las siguientes sentencias una sola vez. Sustituir `CLAVE_DE_REVISION` por una contraseña propia antes de ejecutarlas y conservarla para el paso siguiente.

```sql
CREATE DATABASE jjvv_revision CHARACTER SET utf8mb4;
CREATE USER 'jjvv_app'@'127.0.0.1' IDENTIFIED BY 'CLAVE_DE_REVISION';
GRANT ALL PRIVILEGES ON jjvv_revision.* TO 'jjvv_app'@'127.0.0.1';
```

### 4. Conectar Laravel a MySQL e instalar la aplicación

En PowerShell, desde la carpeta que contiene `artisan`, crear el archivo de configuración local y abrirlo en el Bloc de notas.

```powershell
Copy-Item .env.example .env
notepad .env
```

Reemplazar el bloque que comienza en `DB_CONNECTION` y termina en `DB_PASSWORD` por el siguiente. Introducir la contraseña creada para `jjvv_app`, ajustar el puerto si se eligió uno distinto de 3306 y guardar el archivo. Las seis líneas deben quedar activas, sin `#` al inicio.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jjvv_revision
DB_USERNAME=jjvv_app
DB_PASSWORD="CLAVE_DE_REVISION"
```

Ejecutar los siguientes comandos en orden. Si Composer informa que falta una extensión de PHP, habilitarla en `php.ini` y repetir `composer install` antes de continuar.

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
npm.cmd ci
npm.cmd run build
```

Con estos pasos se crean las tablas y las cuentas de prueba y se compilan los estilos de la aplicación. Para revisar el sistema con fichas de socios, reservas y movimientos financieros ficticios, se puede cargar el conjunto de datos de demostración.

```powershell
php artisan db:seed --class=DemoSeeder
```

### 5. Iniciar la aplicación y revisar el padrón

```powershell
php artisan serve
```

Abrir en el navegador la dirección indicada en PowerShell (habitualmente `http://127.0.0.1:8000`). Desde la portada, iniciar sesión con el correo **presidente@jjvv.cl** y la contraseña **password**. Abrir el padrón de socios. Si se cargaron los datos de demostración, allí se mostrarán las fichas ficticias.

Para revisar los permisos de otros perfiles, se puede cerrar sesión e ingresar con `admin@jjvv.cl`, `secretario@jjvv.cl`, `tesorero@jjvv.cl` o `vecino@jjvv.cl`. Todas estas cuentas locales utilizan la misma contraseña.

Mantener abierta la ventana de PowerShell durante la revisión. Para detener el servidor de Laravel, presionar **Ctrl+C**. Para retomar la revisión otro día, comprobar que el servicio MySQL esté en ejecución, abrir PowerShell en la misma carpeta y ejecutar `php artisan serve`. Los datos se conservan en la base `jjvv_revision`.

## Objetivos

- Centralizar la información administrativa de la organización.
- Facilitar la solicitud y revisión de inscripciones de socios.
- Permitir la reserva de horas para realizar trámites presenciales.
- Controlar el acceso a la información según el rol de cada usuario.
- Mejorar la trazabilidad de los procesos administrativos.
- Incorporar progresivamente herramientas de gestión financiera y documental.

## Tecnologías utilizadas

### Backend

- **PHP 8.3:** lenguaje de programación.
- **Laravel 13:** framework para el desarrollo de la aplicación web.
- **Laravel Breeze:** scaffolding de autenticación y componentes base.
- **Eloquent ORM:** gestión de modelos y acceso a la base de datos.
- **Blade:** motor de plantillas de Laravel.

### Base de datos

- **MySQL** sistema de gestión de base de datos relacional.
- **Migraciones de Laravel:** definición y evolución de la estructura de la base de datos.

### Frontend

- **Vite:** compilación y administración de recursos frontend.
- **TailAdmin con Tailwind CSS 4:** framework de estilos.
- **Alpine.js:** interactividad en la interfaz.

### Herramientas adicionales

- **Composer:** administración de dependencias de PHP.
- **npm:** administración de dependencias frontend.
- **Pest:** herramienta de pruebas configurada en el proyecto.

## Arquitectura general

El proyecto utiliza la arquitectura MVC (Modelo-Vista-Controlador) proporcionada por Laravel.

- **Modelos:** representan las entidades y permiten interactuar con la base de datos.
- **Vistas:** presentan la interfaz mediante plantillas Blade.
- **Controladores:** procesan las solicitudes, validan los datos y coordinan las operaciones.
- **Rutas:** definen los puntos de acceso a la aplicación y sus restricciones.
- **Migraciones:** permiten crear y actualizar las tablas de la base de datos.

## Organización del repositorio

La estructura principal del proyecto incluye:

```text
jjvv-digital/
├── app/
│   ├── Exports/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Providers/
│   ├── Rules/
│   └── View/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
│
├── lang/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
│   ├── auth.php
│   ├── console.php
│   └── web.php
├── storage/
├── tests/
│   ├── Feature/
│   ├── Unit/
│   ├── Pest.php
│   └── TestCase.php
├── .env.example
├── artisan
├── composer.json
├── package.json
├── phpunit.xml
├── tailwind.config.js
├── vite.config.js
├── REQUISITOS.md
├── SPRINTS.md
└── README.md
```

## Documentación

- [Requisitos y permisos](REQUISITOS.md).
- [Plan de sprints](SPRINTS.md).
