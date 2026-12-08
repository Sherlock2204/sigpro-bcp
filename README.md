# SIGPRO-BCP

Sistema web en **Laravel 12 + React/Inertia** para gestionar y medir el proceso de **Evaluación Crediticia y Desembolso** (caso de estudio BCP — Grupo 03, UNJFSC). Unifica el ingreso omnicanal de solicitudes (agencia, web y móvil), automatiza aprobaciones simples mediante un motor de reglas configurable y demuestra la mejora organizacional comparando indicadores reales frente a una línea base.

> **Aviso académico:** Todos los datos de clientes, solicitudes, montos y la línea base son **simulados** con fines académicos.

## Requisitos

- **PHP 8.2+** con las extensiones `pdo_mysql`, `mbstring`, `openssl`, `zip`, `gd`, `intl`, `fileinfo`, `bcmath`, `xml`, `curl`
- **Composer 2**
- **Node.js 22+** y **npm**
- **MySQL 8** (durante la Fase 0 se utiliza SQLite por defecto mientras se configuran credenciales de MySQL)

## Instalación local

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

## Ejecución en desarrollo

```bash
composer run dev
```

Inicia en paralelo el servidor web (`artisan serve`), la cola (`queue:listen`), los logs (`pail`), el programador de tareas (`schedule:work`) y Vite (`npm run dev`).

## Pruebas

```bash
php artisan test
```

## Plan del proyecto

- [Plan Maestro de Arquitectura y Desarrollo](file:///C:/Users/Piero/.gemini/antigravity/brain/986f0e98-21cb-494f-996e-3c09f774524b/plan_maestro_sigpro_bcp.md)
