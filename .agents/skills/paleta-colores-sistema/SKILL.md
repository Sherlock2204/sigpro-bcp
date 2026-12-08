---
name: paleta-colores-sistema
description: >-
  Define, valida y entrega paletas de colores accesibles (WCAG 2.1), escalas 50-900,
  variantes de modo claro/oscuro y design tokens (CSS, JSON y Tailwind) listos para la
  skill de UI/UX (ui-ux-designer). Activar SIEMPRE de forma proactiva cuando el usuario
  mencione paleta, colores del sistema, tema, branding, modo oscuro/claro, design tokens,
  identidad visual, contraste o "que colores uso"; y tambien ANTES de que ui-ux-designer
  diseñe pantallas, dashboards o componentes sin una paleta definida, aunque el usuario no
  pida explicitamente una "paleta", o para auditar colores ya propuestos.
---

# Paleta de Colores de Sistema

Skill especializada en la definicion, calibracion y auditoria cromatica de aplicaciones web, moviles y dashboards. Produce tokens listos para consumir por `ui-ux-designer` y por desarrollo.

---

## 1. Coordinacion con UI/UX (`ui-ux-designer`) y Limites de Alcance

1. **Esta skill va primero si no hay colores definidos**: antes de diseñar pantallas, wireframes, dashboards o componentes en `ui-ux-designer`, ejecuta este flujo y entrega el bloque `handoff`. `ui-ux-designer` debe consumir exclusivamente los tokens entregados y **no inventar valores HEX propios**.
2. **Modo Auditoria (si UI/UX o el codigo ya definieron colores)**: no reemplaces la identidad sin motivo. Ejecuta [scripts/contraste.py](./scripts/contraste.py) sobre los colores existentes, evalua coherencia semantica, modo oscuro y daltonismo, y propone correcciones minimas manteniendo el matiz original siempre que sea posible.
3. **Frontera estricta**: **NO** decidas layout, grillas, tipografia, espaciado, radios ni arquitectura de componentes. Limitate al color, sus estados, contraste y reglas de uso cromatico.

---

## 2. Recoleccion de Entradas (Preguntar SOLO lo que falte)

Antes de preguntar, revisa el prompt del usuario y el repositorio activo. Infere lo obvio (por ejemplo, un sistema municipal implica institucionalidad y uso en oficina) y pregunta **unicamente** lo que falte y cambie las decisiones:

1. **Tipo de sistema**: inventario/ERP, e-commerce, dashboard de monitoreo (ej. Grafana), academico, fintech, salud, logistica, etc.
2. **Publico objetivo y contexto de uso**: oficina con luz artificial (8h+), campo/movil bajo sol, sala NOC con poca luz, uso ocasional vs intensivo.
3. **Personalidad de marca**: sobria, institucional, moderna, tecnica, amigable, premium.
4. **Colores obligatorios o logo existente**: HEX corporativo/escudo o restricciones expresas (si existen).
5. **Necesidad de modo oscuro y accesibilidad**: solo claro, dark-first, dual claro+oscuro; objetivo WCAG (`AA` obligatorio por defecto; `AAA` si el dominio lo exige).

> Si falta un dato clave que cambia la arquitectura (ej. existencia de color de logo obligatorio o necesidad de dark mode), haz una pregunta breve y directa antes de cerrar los tokens finales. Si el contexto ya basta para avanzar, declara tus supuestos al inicio.

---

## 3. Flujo de Decision (8 Pasos Obligatorios)

### Modo Creacion (cuando no hay paleta previa)

1. **Elegir color primario**: consulta [references/psicologia-color-por-sector.md](./references/psicologia-color-por-sector.md). Selecciona matiz, saturacion y temperatura segun sector + personalidad + ambiente. Si hay color obligatorio de logo, respetalo como `brand.base` y evalua si requiere una variante `primary.action` mas oscura/clara para cumplir contraste en botones/texto.
2. **Derivar secundario y acento con armonia explicita**: consulta [references/armonias-y-escalas.md](./references/armonias-y-escalas.md). Elige **una** armonia (**analoga**, **complementaria / complementaria dividida** o **triadica**) y explica en 2-3 lineas **por que** sirve a los objetivos de lectura y jerarquia del sistema.
3. **Definir colores semanticos**: `success` (exito/operativo), `warning` (advertencia/mantenimiento), `error` (error/critico/baja), `info` (informacion/en proceso). Asegura separacion clara frente al primario y acento para que una alerta nunca parezca un boton de marca ni viceversa.
4. **Definir neutros**: `bg.canvas` (fondo base), `bg.surface` (tarjetas/paneles), `bg.elevated` (modales/popovers), `border.subtle`, `border.input` (visibles >= 3:1), `text.primary`, `text.secondary`, `text.muted` y `text.disabled`. Tinta ligeramente los neutros (4-10% saturacion) hacia la temperatura de la marca salvo que el e-commerce requiera neutros puros para fotografias.
5. **Generar escalas 50 a 900 para Primario y Neutros**: construye los 10 pasos (`50, 100, 200, 300, 400, 500, 600, 700, 800, 900`) siguiendo las curvas de luminosidad/saturacion de [references/armonias-y-escalas.md](./references/armonias-y-escalas.md). Si el color de marca ya es muy oscuro (L < 32%), ubicalo en `700`/`800` y expande hacia ambos lados.
6. **Validar contraste WCAG 2.1 con el script**: consulta [references/accesibilidad-wcag.md](./references/accesibilidad-wcag.md) y **ejecuta obligatoriamente** [scripts/contraste.py](./scripts/contraste.py) (nunca estimes ratios a ojo):
   - Texto normal: **>= 4.5:1** (`AA`), ideal >= 7.0:1 (`AAA`) para texto largo/tablas.
   - Texto grande (>= 24px regular o >= 18.66px bold) y componentes UI / bordes de input / focus ring / iconos funcionales: **>= 3.0:1**.
   - Si algun par falla, ejecuta `suggest` o `--suggest` para hallar el ajuste minimo en el mismo matiz, o cambia el texto sobre ese fondo (ej. `neutral-900` sobre ambar/cian claro). Vuelve a correr `audit` hasta lograr **100% de pares criticos aprobados**.
7. **Generar variante de modo oscuro (si aplica)**: aplica las reglas anti-inversion de [references/armonias-y-escalas.md](./references/armonias-y-escalas.md) (fondos `900` no `#000000`, elevacion por claridad de superficie + borde 1px, desaturacion -15% a -25% y mayor luminosidad en acentos/semanticos). Revalida **todos** los pares oscuros con [scripts/contraste.py](./scripts/contraste.py).
8. **Blindar contra daltonismo (CVD)**: valida pares semanticos criticos (`success` vs `error`, series de graficas) con:
   ```bash
   python scripts/contraste.py cvd "#HEX_1" "#HEX_2"
   ```
   Si existe riesgo en deuteranopia/protanopia, separa su luminosidad o desplaza los matices (ej. verde-teal vs rojo-bermellon) y exige en el `handoff` redundancia no cromatica (**color + icono + etiqueta/patron**, WCAG SC 1.4.1).

### Modo Auditoria (cuando UI/UX o el proyecto ya definieron colores)

1. Inventaria los pares reales (texto/fondo, botones, inputs, alertas, badges, graficas, modo oscuro si existe) en un JSON y ejecuta `python scripts/contraste.py audit pares.json --suggest`.
2. Ejecuta `cvd` entre pares de estado cercanos (`success` vs `error`, `warning` vs `error`).
3. Presenta tabla de hallazgos (`AA`, `AAA`, `FAIL`, riesgo CVD, halacion en dark mode) con la correccion HEX minima verificada por el script.
4. Emite el bloque `handoff` actualizado para que `ui-ux-designer` aplique los reemplazos.

---

## 4. Comandos de [scripts/contraste.py](./scripts/contraste.py)

```bash
# Validar un par puntual (levels: normal | large | ui)
python scripts/contraste.py pair "#1D4ED8" "#FFFFFF" --level normal --suggest

# Auditar todos los pares criticos desde JSON (o '-' por stdin)
python scripts/contraste.py audit pares.json --format markdown --suggest

# Obtener el HEX mas cercano en el mismo matiz que cumpla el ratio objetivo
python scripts/contraste.py suggest "#10B981" "#FFFFFF" --target 4.5 --direction darker

# Verificar separacion perceptual bajo deuteranopia, protanopia y tritanopia
python scripts/contraste.py cvd "#16A34A" "#DC2626" --bg "#FFFFFF"
```

Formato de `pares.json` para `audit`:

```json
{
  "pairs": [
    { "name": "Texto primario / Fondo", "fg": "#0F172A", "bg": "#F8FAFC", "level": "normal" },
    { "name": "Borde input / Superficie", "fg": "#64748B", "bg": "#FFFFFF", "level": "ui" }
  ]
}
```

---

## 5. Formato de Salida Obligatorio

Entrega siempre estas 6 secciones completas y en este orden:

1. **Decisiones Cromaticas**: primario elegido (psicologia/sector), armonia usada y justificacion de secundario/acento, estrategia de neutros, estrategia dark mode (si aplica) y criterio de daltonismo.
2. **Tabla de Paleta y Escalas 50-900**: tabla con `Token`, `HEX Claro`, `HEX Oscuro` (si aplica), `Rol` y `Uso recomendado`, mas las escalas `50-900` de `primary` y `neutral`.
3. **Ratios de Contraste Verificados (WCAG 2.1)**: tabla generada tras ejecutar `contraste.py` cubriendo texto primario/secundario/muted sobre canvas y surface, botones primario y acento (texto/boton y boton/fondo), enlaces, bordes de input, focus ring y semanticos (soft + solid) en modo claro y oscuro. *(Marcar `text.disabled` como exento por WCAG 1.4.3 si se incluye como referencia).*
4. **Design Tokens Listos para Usar**:
   - **CSS Variables** (`:root` y `.dark` / `[data-theme="dark"]` si aplica).
   - **JSON de Design Tokens** estructurado por categoria (`brand`, `neutral`, `semantic`, `surface`, `text`, `border`, `action`, `chart` si hay graficas).
5. **Configuracion Tailwind (`theme.extend.colors`)**: bloque JS/TS valido mapeado a las CSS variables (para soportar cambio de tema automatico) o HEX, incluyendo escalas `50-900` y tokens semanticos. *(Si el proyecto usa Tailwind v4, añadir nota breve de mapeo equivalente con `@theme` sin omitir `theme.extend.colors`).*
6. **Reglas 60-30-10, Lista "Que NO hacer" y Bloque `handoff` para `ui-ux-designer`**:
   - Distribucion porcentual 60-30-10 adaptada al producto.
   - 5-7 prohibiciones concretas especificas del sistema.
   - Bloque `handoff` delimitado (`### HANDOFF PARA ui-ux-designer`) con el mapa exacto de tokens por rol visual, reglas de redundancia para daltonismo y restriccion explicita de no introducir colores fuera de estos tokens.
