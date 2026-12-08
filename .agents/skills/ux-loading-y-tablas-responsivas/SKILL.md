---
name: ux-loading-y-tablas-responsivas
description: >-
  Patrones obligatorios de experiencia de usuario (estados de carga en Inertia v2, Skeleton loaders,
  tablas responsivas adaptadas a movil sin scroll horizontal, retroalimentacion en filtros y formularios)
  para aplicaciones empresariales Laravel + Inertia React + Tailwind CSS v4.
---

# UX de Carga, Tablas y Formularios Responsivos

Complementa `inertia-react-development`, `tailwindcss-development`, `ui-ux-designer` y `paleta-colores-sistema` garantizando fluidez operativa en escritorio, tablet y móvil.

## 1. Estados de Carga e Indicadores de Proceso
1. **Navegación global Inertia**: mostrar una barra superior fina (`aria-hidden` visual o `role="status"` sutil) al disparar `router.on('start')` y ocultarla en `router.on('finish')`.
2. **Filtros y formularios**: todo `<form>` controlado con `useForm` debe enlazar `processing` al botón de envío (`disabled={processing}` + `<Loader2 className="h-4 w-4 animate-spin" />` + texto contextual como `"Filtrando..."` / `"Guardando..."`).
3. **Tablas y paneles diferidos**: usar `<TableSkeleton />` o `<Skeleton />` compartidos (`components/ui/skeleton.tsx`) en lugar de esqueletos locales ad-hoc o pantallas en blanco.

## 2. Tablas y Reportes Adaptativos (Cero scroll forzado en móvil)
1. En escritorio (`md:` en adelante), usar `<div className="hidden md:block overflow-x-auto"><Table>...</Table></div>` con encabezados `uppercase`, columnas numéricas `tabular-nums`, códigos en `font-mono` y acciones alineadas a la derecha.
2. En móvil (`< md`), reorganizar la información mediante `<div className="divide-y divide-border md:hidden">` donde cada fila se presenta como una tarjeta estructurada:
   - Cabecera con título principal + identificador/código + badges semánticos (`StatusBadge`).
   - Metadatos secundarios en grilla compacta (`grid-cols-2 gap-x-3 gap-y-1.5 text-xs`).
   - Fila inferior de acciones tocables (`h-9` o `size="sm"`) con `aria-label` descriptivo por registro.
3. Resaltar registros eliminados/inactivos con `bg-error-soft/45` + etiqueta explícita (no solo opacidad reducida) para conservar legibilidad WCAG.

## 3. Estados Vacíos y Recuperación
- Todo estado vacío dentro de listados con búsqueda/filtros debe usar `<EmptyState>` con mensaje claro y, cuando existan filtros activos, botón de acción para restablecerlos o crear el primer registro.

## 4. Formularios y Modales Seguros
- Campos obligatorios marcados con `<span className="text-error-soft-foreground">*</span>`.
- Errores siempre junto al campo con `<InputError />` (`role="alert"`) y `aria-invalid={Boolean(errors.campo)}`.
- Acciones destructivas protegidas mediante modal de confirmación con resumen explícito del registro afectado y bloqueo mientras `processing` esté activo.
