# Laravel API Module

[![Latest Version on Packagist](https://img.shields.io/packagist/v/rpvirtual/laravel-api-module.svg?style=flat-square)](https://packagist.org/packages/rpvirtual/laravel-api-module)
[![Total Downloads](https://img.shields.io/packagist/dt/rpvirtual/laravel-api-module.svg?style=flat-square)](https://packagist.org/packages/rpvirtual/laravel-api-module)
[![License](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)

Paquete para **Laravel 10+ / 11+ / 12+** que permite generar módulos API completamente estructurados y autodescubribles (rutas, migraciones, providers, etc.), sin necesidad de vistas o rutas web.  
Ideal para proyectos orientados 100% a **APIs REST modulares**.

---

## 🚀 Características

- Genera módulos API con estructura limpia (`php artisan moduleapi:make User`)
- Autoregistro de:
  - Rutas API (`routes/api.php`)
  - Migraciones
  - Configs
  - Traducciones
  - Providers personalizados
- Sin dependencias de vistas ni rutas web
- Compatible con **PHP 8+ y Laravel 10–12**
- Ligero y totalmente desacoplado

---

## 📦 Instalación

```bash
composer require rpvirtual/laravel-api-module
```

Laravel detectará automáticamente el `ServiceProvider` mediante **Package Discovery**.

Si deseas registrarlo manualmente, agrégalo en `config/app.php`:

```php
'providers' => [
    Rpvirtual\LaravelApiModule\LaravelApiModuleServiceProvider::class,
],
```

## ⚙️ Inicializar el paquete

Antes de crear cualquier módulo, ejecuta:

```bash
php artisan moduleapi:install
```
Este comando:

- Crea la carpeta `Modules/` en la raíz del proyecto  
- Configura automáticamente el autoload de Composer para que los módulos sean reconocidos

---

## 🛠️ Crear un módulo API

### Módulo básico:

```bash
php artisan moduleapi:make NombreModulo
```
### Módulo con CRUD completo:

```bash
php artisan moduleapi:make NombreModulo --resource
```
### Opciones:

- `--force` → Sobrescribe archivos existentes

---

## 📂 Estructura de un módulo

Ejemplo para un módulo `User` con CRUD completo:
```bash
Modules/
└── User/
    ├── app/
    │   ├── Controllers/UserController.php
    │   ├── Models/User.php
    │   ├── Services/UserService.php
    │   ├── Traits/UserModelTrait.php
    │   └── Providers/UserServiceProvider.php
    ├── database/
    │   ├── migrations/
    │   ├── seeders/
    │   └── factories/
    ├── routes/api.php
    ├── config/config.php
    └── tests/
        ├── Feature/UserControllerTest.php
        └── Unit/UserServiceTest.php


---
```
## 📝 Comandos disponibles

| Comando                                                                 | Descripción                                                                 |
|------------------------------------------------------------------------|-----------------------------------------------------------------------------|
| `php artisan moduleapi:install`                                        | Inicializa la estructura de módulos y configura autoload                    |
| `php artisan moduleapi:make {name}`                                    | Crea un nuevo módulo API                                                    |
| `php artisan moduleapi:make-component {module} {component} {name}`     | Crea un componente dentro de un módulo (`observer`, `event`, `command`, `policy`, `job`, `service`, `interface`, `seeder`, `migration`, etc.) |

---

## 🔖 Licencia

MIT        
