# Proyecto de título: JJVV Digital

Sistema web para la digitalización y centralización de la gestión administrativa de una Junta de Vecinos.

## Instalación local de JJVV Digital

### 1. Herramientas necesarias.

Se necesita PHP 8.4.1 o posterior dentro de la rama 8.4, MySQL, Composer 2 y Node.js 22.13 o posterior. Se necesita habilitar la extensión pdo_mysql en el php.ini de PHP.

Para encontrar php.ini, ejecutar en CMD:

```CMD
php --ini
```

También se puede verificar si pdo_mysql está habilitado mediante:

```CMD
php -m | findstr /i pdo_mysql
```

Para habilitarlo, debe buscar la línea "extension=pdo_mysql" y borrar el punto y coma del principio.

### 2. Base de datos

Ejecutar el servidor de MySQL y conectarse desde CMD como administrador. Dentro de MySQL, crear la base de datos, reemplazando password a elección:

```CMD
CREATE DATABASE jjvv_digital CHARACTER SET utf8mb4;
CREATE USER 'jjvv_app'@'127.0.0.1' IDENTIFIED BY 'password';
GRANT ALL PRIVILEGES ON jjvv_digital.* TO 'jjvv_app'@'127.0.0.1';
EXIT;
```

### 3. Instalar dependencias y arrancar la aplicación.

Ejecutar en CMD desde la carpeta del proyecto:

```CMD
composer install
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
```

Para iniciar el programa, ejecutar:

```CMD
php artisan serve
```

- Para abrir la aplicación, se debe ingresar a http://127.0.0.1:8000 desde el navegador.

- Las cuentas de presidente@jjvv.cl, admin@jjvv.cl y vecino@jjvv.cl, con contraseña password, ofrecen todas las funcionalidades del sistema.

#### Para obtener registros de prueba, ejecutar en una tercera ventana de CMD:

```CMD
php artisan db:seed --class=DemoSeeder
```


# Acerca del proyecto

## Tecnologías utilizadas

| Componente | Versión | Uso en el proyecto |
| --- | --- | --- |
| Laravel | 13.35.0 | Framework MVC. Incluye Eloquent ORM para el acceso a datos, Blade para las vistas y las migraciones que definen el esquema de MySQL. |
| Laravel Breeze | 2.4.2 | Base de los flujos de autenticación. |
| Vite | 8.3.3 | Compilación de JavaScript y CSS, integrada con Laravel mediante `laravel-vite-plugin` 3.2.0. |
| Tailwind CSS | 4.3.3 | Estilos de la interfaz, con colores y navegación adaptados de TailAdmin. |
| Alpine.js | 3.17.4 | Interacción en formularios y navegación. |
| Pest | 5.3.1 | Pruebas automatizadas sobre PHPUnit 13.4.1. |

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
