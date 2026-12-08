# SIGPRO-BCP — Sistema de Gestión de Procesos e Indicadores

Aplicación web construida en **Laravel 12 + React 19 (Inertia.js + TypeScript + Tailwind CSS v4)** para gestionar, automatizar y medir el proceso organizacional de **Evaluación Crediticia y Desembolso (Macroproceso MP-02)**, desarrollado como caso de estudio de Arquitectura Empresarial (TOGAF / ArchiMate) para el curso de *Gerencia de Tecnologías de Información* (**UNJFSC — Grupo 03**).

> **Aviso académico obligatorio:** Este es un proyecto académico independiente sin afiliación oficial con el Banco de Crédito del Perú (BCP). Todos los clientes, solicitudes, montos, puntajes crediticios y las cifras de la **línea base AS-IS (supuesto)** son **100 % simulados**. El reporte tipo SBS tiene carácter **referencial/académico**.

---

## 1. Problema resuelto (AS-IS → TO-BE)

| Dimensión | Situación AS-IS (Línea base — *Supuesto*) | Solución TO-BE en SIGPRO-BCP |
| :--- | :--- | :--- |
| **Ingreso de solicitudes** | Fragmentado entre agencia física y canales digitales; reprocesos y perfiles duplicados. | **Flujo único omnicanal** (`Agencia`, `Web`, `App Móvil`) respaldado por un **Maestro Único de Clientes (MDM)** con `documento` único. |
| **Evaluación crediticia** | Revisión manual incluso para préstamos pequeños y de bajo riesgo (~72 h en promedio). | **Motor de Reglas (BRMS)** configurable por prioridad y grupos AND: aprueba automáticamente montos ≤ S/ 5,000 con score ≥ 700 y docs completos (regla `R04`), deriva > S/ 20,000 a Analista Senior (`R02`) y observa expedientes incompletos (`R01`). |
| **Control de plazos (SLA)** | Falta de visibilidad oportuna, vencimientos frecuentes (60 % en plazo) y alto abandono (25 %). | **Actividades automáticas por estado** con semáforo de SLA, reasignación por supervisor y alertas de vencidas. |
| **Auditoría y cumplimiento** | Dificultad para reconstruir decisiones y demora en consolidados regulatorios. | **Historial inmutable (`append-only`)** protegido en modelo y base de datos, datos sensibles cifrados (`encrypted`), documentos en disco privado y **reporte referencial tipo SBS** (PDF y Excel). |
| **Medición de mejora** | Sin evidencia cuantitativa de impacto organizacional. | **Snapshots programados** (`indicador_snapshots`) + caché versionada y tablero **Antes vs. Después** con porcentaje de mejora. |

---

## 2. Arquitectura del sistema

```mermaid
flowchart LR
    subgraph Canales["Canales de Ingreso"]
        AG["Asesor de Agencia"]
        WEB["Simulador Canal Digital<br/>(Web / App Móvil)"]
    end

    subgraph App["SIGPRO-BCP (Laravel 12 + React/Inertia)"]
        CTRL["Controladores + FormRequests<br/>+ Policies RBAC (Spatie)"]
        SOL["SolicitudService<br/>(Máquina de Estados + SLA)"]
        BRMS["MotorReglasService (BRMS)<br/>+ ConsultaRiesgoService"]
        APR["AprobacionService<br/>+ AsignacionService"]
        IND["IndicadorService<br/>+ CalcularIndicadoresJob"]
        REP["ReporteService<br/>(DomPDF + Maatwebsite Excel)"]
    end

    subgraph Datos["Persistencia y Caché"]
        DB[("SQLite / MySQL 8<br/>MDM cifrado · Historial inmutable")]
        SNAP[("indicador_snapshots<br/>+ Cache versionada")]
        PRIV["Storage Privado<br/>(Documentos y PDFs)"]
    end

    AG --> CTRL
    WEB --> CTRL
    CTRL --> SOL
    SOL --> BRMS
    SOL --> APR
    SOL --> DB
    APR --> DB
    CTRL --> PRIV
    IND --> DB
    IND --> SNAP
    CTRL --> SNAP
    CTRL --> REP
    REP --> DB
```

### Los 8 módulos implementados

1. **Módulo 1 — Usuarios y Seguridad (RBAC):** 5 roles (`Administrador`, `Asesor de Agencia`, `Analista de Riesgos`, `Supervisor`, `Auditor`), 22 permisos granulares sin superusuario, autorregistro inactivo por defecto (`activo = false`), 2FA TOTP opcional (Fortify) y cabeceras HTTP de seguridad.
2. **Módulo 2 — Procesos, Pasos, Productos y Clientes (MDM):** Catálogo de macroprocesos (MP-01 a MP-04), 8 pasos detallados AS-IS vs. TO-BE del MP-02, carga de documentación privada, catálogo de productos crediticios y maestro único de clientes con campos sensibles cifrados (`telefono`, `email`, `direccion`, `ingreso_mensual`).
3. **Módulo 3 — Actividades y SLA:** Generación y cierre automático de tareas al cambiar de estado, vistas "Mis tareas" y "Todas", semáforo de vencimiento y reasignación por supervisor.
4. **Módulo 4 — Solicitudes Omnicanal y Canal Digital (`/canal-digital`):** Correlativo atómico anual (`SOL-AAAA-0001`), documentos adjuntos en disco privado, subsanación con re-evaluación del motor, desembolso, simulador público con *rate limiting* (`throttle:5,1`) y campo trampa anti-bots, más historial inmutable (`solicitud_historial`).
5. **Módulo 5 — Aprobaciones y Motor de Reglas (BRMS):** Bandeja priorizada por SLA, dictamen explicado del motor, restricción de monto alto (`aprobaciones.monto_alto`) para Analista Senior, separación de funciones (quien registra no aprueba; el Administrador no aprueba; el motor **nunca rechaza**) y probador en vivo de reglas (`POST /reglas/probar`).
6. **Módulo 6 — Indicadores y Líneas Base:** 5 KPIs oficiales calculados en `CalcularIndicadoresJob` (programado cada 15 minutos) con `upsert` idempotente, invalidación por versión de caché (`indicadores:version`) y edición auditada de supuestos AS-IS.
7. **Módulo 7 — Reportes (Vista previa, PDF y Excel):** Desempeño por periodo, desempeño por analista, desempeño por canal y reporte referencial tipo SBS (con 3 hojas en Excel y leyenda obligatoria).
8. **Módulo 8 — Panel de Control por Rol (`/dashboard`):** Panel ejecutivo **Antes vs. Después** (lee únicamente snapshots + caché versionada, salvo top 10 de vencidas en caché de 60 s) para Supervisor/Admin/Auditor, y paneles operativos dedicados para Asesor y Analista.

---

## 3. Requisitos previos

- **PHP 8.2 o 8.3** con extensiones: `pdo_sqlite` (y/o `pdo_mysql`), `mbstring`, `openssl`, `zip`, **`gd`**, **`intl`**, `fileinfo`, `bcmath`, `xml`, `curl`.
- **Composer 2**
- **Node.js 22+** y **npm**
- **Base de datos:** **SQLite** (configurado por defecto para pruebas locales inmediatas) o **MySQL 8.0** (para entorno de producción / Docker).

---

## 4. Instalación y ejecución local (SQLite por defecto)

```bash
# 1. Instalar dependencias PHP y JS
composer install
npm install

# 2. Configurar entorno (SQLite listo por defecto en .env.example)
cp .env.example .env
php artisan key:generate

# 3. Crear archivo SQLite (si no existe), migrar y poblar los 180 expedientes demo
# En PowerShell (Windows):
New-Item -ItemType File -Path database/database.sqlite -Force | Out-Null
php artisan migrate:fresh --seed

# 4. Compilar assets frontend
npm run build
```

### Levantar el servidor en desarrollo

```bash
composer run dev
```

Este comando ejecuta en paralelo:
- Servidor HTTP (`php artisan serve` → `http://127.0.0.1:8000`)
- Procesador de colas (`php artisan queue:listen`)
- Monitor de logs (`php artisan pail`)
- Programador de tareas (`php artisan schedule:work`)
- Compilador React/Vite (`npm run dev`)

> **Alternativa con MySQL 8 local:** Cambia `DB_CONNECTION=mysql` en `.env`, configura `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE=sigpro_bcp`, `DB_USERNAME` y `DB_PASSWORD`, y vuelve a ejecutar `php artisan migrate:fresh --seed`. Las migraciones detectan automáticamente el driver e instalan los triggers MySQL de inmutabilidad en `solicitud_historial`.

---

## 5. Cuentas de demostración (`DemoSeeder`)

El seeder determinista (`semilla = 2026`) siembra **11 usuarios**, **4 agencias**, **4 productos**, **4 macroprocesos (8 pasos MP-02)**, **5 reglas BRMS**, **5 líneas base AS-IS**, **120 clientes MDM**, **180 solicitudes** distribuidas en los últimos 90 días y los **snapshots iniciales** de KPIs.

**Contraseña para todas las cuentas:** `password`

| Usuario | Correo electrónico | Rol | Agencia | Permiso / Nota |
| :--- | :--- | :--- | :--- | :--- |
| Administrador TI | `admin@sigpro-bcp.test` | `Administrador` | Lima Centro | Gestiona usuarios, productos, procesos y reglas (no aprueba) |
| Supervisor de Créditos | `supervisor@sigpro-bcp.test` | `Supervisor` | Lima Centro | Panel Antes vs. Después, reasignación, recálculo KPIs, decide montos altos |
| Asesor Agencia Huacho | `asesor@sigpro-bcp.test` | `Asesor de Agencia` | Huacho | Registro, subsanación y desembolso (su agencia) |
| Asesor Lima Centro | `asesor.lima@sigpro-bcp.test` | `Asesor de Agencia` | Lima Centro | Operaciones de agencia Lima Centro |
| Asesor Miraflores | `asesor.miraflores@sigpro-bcp.test` | `Asesor de Agencia` | Miraflores | Operaciones de agencia Miraflores |
| Asesor San Isidro | `asesor.sanisidro@sigpro-bcp.test` | `Asesor de Agencia` | San Isidro | Operaciones de agencia San Isidro |
| Analista de Riesgos | `analista@sigpro-bcp.test` | `Analista de Riesgos` | Lima Centro | Bandeja de evaluación (hasta S/ 20,000) |
| Analista Riesgos Norte | `analista2@sigpro-bcp.test` | `Analista de Riesgos` | Huacho | Bandeja de evaluación (hasta S/ 20,000) |
| Analista Riesgos Banca | `analista3@sigpro-bcp.test` | `Analista de Riesgos` | Lima Miraflores | Bandeja de evaluación (hasta S/ 20,000) |
| Analista Senior de Riesgos | `senior@sigpro-bcp.test` | `Analista de Riesgos` | San Isidro | Permiso adicional `aprobaciones.monto_alto` (> S/ 20,000) |
| Auditor SBS | `auditor@sigpro-bcp.test` | `Auditor` | Global | **Solo lectura**, trazabilidad completa y reporte tipo SBS |

---

## 6. Pruebas automatizadas y calidad de código

```bash
# Ejecutar toda la suite Pest (89 pruebas, >2,000 aserciones)
php artisan test

# Verificar estilo PHP (Laravel Pint)
vendor/bin/pint --test

# Verificar ESLint, Prettier y TypeScript en frontend
npm run lint:check
npm run types:check
npm run build
```

Cobertura incluida en `tests/Feature/`:
- `Auth/AccesoTest`: usuarios inactivos bloqueados, autorregistro inactivo sin rol, activación 2FA.
- `Autorizacion/MatrizPermisosTest`: matriz rol × ruta (Auditor solo lectura, Admin no aprueba, Asesor no decide).
- `Solicitudes/TransicionesTest`, `HistorialTest`, `CodigoTest`, `ClienteUnicoTest`: máquina de estados, historial inmutable, correlativo anual, unicidad MDM y cifrado en BD.
- `Motor/MotorReglasTest` y `Aprobaciones/DecisionTest`: prioridad, grupos AND, aprobación automática, derivación senior, separación de funciones.
- `Actividades/VencidasTest`, `Indicadores/CalculoTest`, `SnapshotJobTest`, `Reportes/ExportacionTest`, `Seeders/DemoSeederTest`.

---

## 7. Despliegue en producción con Docker + Caddy HTTPS

El proyecto incluye una configuración lista para servidor VPS o Docker Desktop en [`docker/`](docker/) y [`docker-compose.prod.yml`](docker-compose.prod.yml):

| Servicio | Función |
| :--- | :--- |
| `app` | PHP 8.3-FPM Alpine con `pdo_mysql`, `intl`, `gd`, `zip`, `bcmath`, `opcache` y assets compilados |
| `web` | **Caddy 2** con **HTTPS automático** (Let's Encrypt para dominio público o TLS interno para `localhost`) y cabeceras de seguridad |
| `mysql` | **MySQL 8.0** (`utf8mb4_unicode_ci`) con usuario dedicado (no `root`), volumen persistente y *healthcheck* |
| `queue` | Worker persistente (`php artisan queue:work --tries=3`) |
| `scheduler` | Programador de snapshots cada 15 min (`php artisan schedule:work`) |

### Pasos de despliegue

```bash
# 1. Crear archivo de entorno productivo a partir de la plantilla
cp docker/env.prod.example .env.prod

# 2. Generar APP_KEY y editar .env.prod (APP_DOMAIN, contraseñas de MySQL, etc.)
php artisan key:generate --show

# 3. Construir y levantar el stack completo con HTTPS
docker compose -f docker-compose.prod.yml --env-file .env.prod up -d --build

# 4. Ejecutar migraciones y datos iniciales (solo la primera vez)
docker compose -f docker-compose.prod.yml exec app php artisan migrate --force --seed
```

---

## 8. Guion de demostración para sustentación (≈ 7 minutos)

1. **Contexto organizacional (1 min):** Iniciar sesión como `supervisor@sigpro-bcp.test` (`password`) → abrir **Procesos** (`/procesos`) → ingresar a **MP-02: Evaluación Crediticia y Desembolso** para mostrar los 8 pasos documentados con su diagnóstico **AS-IS** y mejora **TO-BE**.
2. **Impacto Antes vs. Después (1 min):** Ir al **Panel de control** (`/dashboard`) → mostrar la tabla y gráfico **Antes vs. Después** (tiempo promedio `72 h → ~8 h`, cumplimiento SLA `60 % → ~92 %`, aprobación automática `0 % → ~33 %`, abandono `25 % → ~3 %`), resaltando la insignia **"Supuesto"** sobre la línea base.
3. **Aprobación automática omnicanal en vivo (1 min):** Abrir `/canal-digital` (idealmente en vista móvil) → registrar un préstamo personal de **S/ 3,000** con score **760** y documentos completos → mostrar que pasa de inmediato a **Aprobada** por el Motor BRMS (`R04`) y verificar su registro en **Solicitudes**.
4. **Flujo completo con observación y Analista Senior (2 min):** Iniciar sesión como `asesor@sigpro-bcp.test` → registrar un **Crédito Vehicular de S/ 28,000** sin documentos completos → el motor la marca **Observada (`R01`)** → subir documento y **Subsanar** → el motor la deriva al **Analista Senior (`R02`)** → iniciar sesión como `senior@sigpro-bcp.test`, abrir **Aprobaciones**, aprobar con comentario → volver con el asesor para **Desembolsar** y mostrar la **línea de tiempo inmutable**.
5. **Configurabilidad sin programar (1 min):** Iniciar sesión como `admin@sigpro-bcp.test` → ir a **Motor de reglas** (`/reglas`) → activar la regla `R05` y ejecutar el simulador **Probar motor** con un caso de prueba para demostrar cómo el negocio ajusta políticas sin modificar código.
6. **Gobierno, auditoría y cumplimiento SBS (1 min):** Iniciar sesión como `auditor@sigpro-bcp.test` → mostrar acceso de solo lectura (sin botones de escritura y bloqueo `403` ante intentos de modificación) → abrir **Reportes** (`/reportes`), descargar el **Reporte tipo SBS en PDF** (mostrando la leyenda referencial) y el **Desempeño por Analista en Excel**. Finalmente, como Supervisor, pulsar **Recalcular ahora** en **Indicadores** (`/indicadores`).
