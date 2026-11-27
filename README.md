# Proyecto de título: JJVV Digital

Sistema web para la digitalización y centralización de la gestión administrativa de una Junta de Vecinos.

## Instalación local de JJVV Digital

### 1. Requisitos del entorno

- PHP de línea de comandos, rama 8.4 a partir de 8.4.1 o rama 8.5, con la extensión pdo_mysql habilitada.
- Composer 2 con composer-runtime-api compatible con ^2.2.2.
- Node.js 22.12.0 o posterior. Para incluir el componente opcional Laravel Multiplex se requiere al menos Node.js 22.13.0.
- npm compatible con el formato 3 de package-lock.json.
- MySQL Server 8 en ejecución y una cuenta con permisos para crear la base de datos y el usuario de la aplicación.

### 2. Base de datos y conexión

Ejecutar las siguientes sentencias en MySQL con una cuenta administrativa:

- CREATE DATABASE jjvv_digital CHARACTER SET utf8mb4;

- CREATE USER 'jjvv_app'@'127.0.0.1' IDENTIFIED BY 'CONTRASENA_MYSQL';

- GRANT ALL PRIVILEGES ON jjvv_digital.* TO 'jjvv_app'@'127.0.0.1';

En PowerShell, desde la raíz del proyecto, crear el archivo de configuración local a partir de la plantilla.

- Copy-Item .env.example .env

En .env, sustituir el bloque de conexión por los siguientes valores e introducir la misma contraseña que en MySQL.

- DB_CONNECTION=mysql

- DB_HOST=127.0.0.1

- DB_PORT=3306

- DB_DATABASE=jjvv_digital

- DB_USERNAME=jjvv_app

- DB_PASSWORD="CONTRASENA_MYSQL"

### 3. Instalación y arranque

Instalar las dependencias fijadas en los archivos de bloqueo, generar la clave de la aplicación, aplicar las migraciones con los datos iniciales y compilar los recursos de la interfaz.

- composer install

- php artisan key:generate

- php artisan migrate --seed

- npm.cmd ci

- npm.cmd run build

En el entorno local, la carga inicial crea las cuentas presidente@jjvv.cl, secretario@jjvv.cl, tesorero@jjvv.cl, admin@jjvv.cl y vecino@jjvv.cl, con la contraseña de demostración «password». Para incorporar también fichas de socios, reservas y movimientos financieros ficticios, ejecutar la carga opcional en el entorno local.

- php artisan db:seed --class=DemoSeeder

Iniciar el servidor de desarrollo de Laravel.

- php artisan serve

La aplicación queda disponible en la dirección indicada por el servidor, habitualmente http://127.0.0.1:8000.

# Acerca del proyecto

## Objetivos

- Centralizar la información administrativa de la organización.
- Facilitar la solicitud y revisión de inscripciones de socios.
- Permitir la reserva de horas para realizar trámites presenciales.
- Controlar el acceso a la información según el rol de cada usuario.
- Mejorar la trazabilidad de los procesos administrativos.
- Incorporar progresivamente herramientas de gestión financiera y documental.

## Tecnologías utilizadas

Los requisitos de PHP, Composer, Node.js, npm y MySQL figuran en [Requisitos del entorno](#1-requisitos-del-entorno). Las versiones de los paquetes corresponden a [composer.lock](composer.lock) y [package-lock.json](package-lock.json).

| Componente | Versión | Uso en el proyecto |
| --- | --- | --- |
| Laravel | 13.35.0 | Framework MVC. Incluye Eloquent ORM para el acceso a datos, Blade para las vistas y las migraciones que definen el esquema de MySQL. |
| Laravel Breeze | 2.4.2 | Base de los flujos de autenticación. |
| Vite | 8.3.3 | Compilación de JavaScript y CSS, integrada con Laravel mediante `laravel-vite-plugin` 3.2.0. |
| Tailwind CSS | 4.3.3 | Estilos de la interfaz, con colores y navegación adaptados de TailAdmin. |
| Alpine.js | 3.17.4 | Interacción en formularios y navegación. |
| Pest | 5.3.1 | Pruebas automatizadas sobre PHPUnit 13.4.1. |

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
