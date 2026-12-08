# Accesibilidad WCAG 2.1 y Daltonismo

Criterios normativos obligatorios, umbrales de validacion con `scripts/contraste.py`, estrategias de correccion sin romper la marca y reglas para deficiencias en la vision del color (CVD).

---

## 1. Umbrales Normativos WCAG 2.1

| Criterio WCAG 2.1 | Tipo de elemento | Nivel AA (Obligatorio) | Nivel AAA (Opcional / Recomendado) | Como validarlo en `contraste.py` |
| --- | --- | --- | --- | --- |
| **SC 1.4.3 / 1.4.6** | **Texto normal** (< 24px regular, < 18.66px bold) | **>= 4.5:1** | **>= 7.0:1** | `--level normal` |
| **SC 1.4.3 / 1.4.6** | **Texto grande** (>= 24px regular, o >= 18.66px bold [14pt]) | **>= 3.0:1** | **>= 4.5:1** | `--level large` |
| **SC 1.4.11** | **Componentes de UI y graficos**: bordes de inputs/selects, botones outline, switches, sliders, anillos `:focus`, iconos informativos, barras/lineas de graficas | **>= 3.0:1** contra el fondo adyacente | `>= 3.0:1` (no hay nivel AAA especifico) | `--level ui` |
| **Exencion WCAG** | Elementos `disabled`, decorativos puros, logotipos | Exento (pero conviene mantener legibilidad basica >= 2.0:1 si el usuario debe reconocer el campo) | - | Indicar como informativo / exento |

### Pares criticos minimos a auditar en todo sistema

1. `text.primary` sobre `bg.canvas` y `bg.surface` (`>= 4.5:1`, ideal `>= 7.0:1`).
2. `text.secondary` sobre `bg.canvas` y `bg.surface` (`>= 4.5:1`).
3. `text.muted` o texto de ayudas/captions sobre `bg.surface` (`>= 4.5:1` si transmite informacion; no bajar de `4.5:1` en labels de formulario o timestamps utiles).
4. `primary.fg` sobre `primary.bg` (texto dentro del boton primario, `>= 4.5:1`).
5. `primary.bg` sobre `bg.canvas` y `bg.surface` (visibilidad del propio boton frente a su contenedor, `>= 3.0:1` segun SC 1.4.11; si es un boton claro sobre fondo claro, exigir borde `>= 3.0:1`).
6. `accent.fg` sobre `accent.bg` (`>= 4.5:1`) y `accent.bg` sobre `bg.surface` (`>= 3.0:1`).
7. `link` sobre `bg.canvas` / `bg.surface` (`>= 4.5:1`) y contraste enlace vs texto circundante (`>= 3.0:1` si no lleva subrayado permanente, aunque **siempre** se recomienda subrayado en parrafos).
8. `border.input` sobre `bg.surface` (`>= 3.0:1` obligatorio por SC 1.4.11).
9. `focus.ring` sobre `bg.canvas` / `bg.surface` (`>= 3.0:1`).
10. Cada color **semantico** (`success`, `warning`, `error`, `info`):
    - Variante suave (badge/alerta): `semantic.text` sobre `semantic.softBg` (`>= 4.5:1`) + borde si aplica.
    - Variante solida (boton destructivo / banner): `semantic.fg` sobre `semantic.solidBg` (`>= 4.5:1`).

---

## 2. Estrategias de Remediacion cuando un Color Falla

Nunca adivines ni cambies de matiz arbitrariamente. Ejecuta:

```bash
python scripts/contraste.py suggest "#HEX_ACTUAL" "#HEX_FONDO" --target 4.5
```

Y aplica la estrategia adecuada al caso:

| Problema tipico | Causa | Solucion correcta |
| --- | --- | --- |
| Amarillo, ambar, cian o verde menta con texto blanco (`< 4.5:1`) | Alta luminancia relativa del verde/amarillo en sRGB | **No oscurecer hasta volverlo marron o pantano**. Cambiar el texto del boton/badge a `neutral-900` oscuro (`>= 7:1`), O usar el paso `700` solo para texto sobre fondo `50`/`100`. |
| Rojo o naranja brillante sobre blanco (`~3.1:1 - 4.0:1`) | Verde muy bajo y rojo saturado no alcanzan 4.5:1 con blanco | Usar el paso `600`/`700` ligeramente mas oscuro (`--direction darker`) para texto y botones solidos con texto blanco; reservar el tono brillante para iconos grandes o bordes. |
| Borde de input `#E2E8F0` / `#D1D5DB` sobre blanco (`~1.2:1 - 1.5:1`) | Gris decorativo usado como unico indicador de campo | Mantener `border.subtle` (`200`) solo para tarjetas/divisores decorativos con fondo diferente, y usar `border.input` (`400`/`500`, ej. `#94A3B8` no basta: `2.56:1`; usar `#64748B` o `#767676` >= `3.0:1`, ideal `#6B7280` [`4.83:1`]) para bordes de inputs. |
| Boton blanco o claro sobre fondo blanco en dark/light | Falta de definicion del limite del componente | Añadir borde de componente con `>= 3.0:1` respecto al fondo exterior. |
| Texto blanco `#FFFFFF` sobre fondo `#000000` (Dark Mode) | Contraste 21:1 extremo genera halo visual (halacion) | Suavizar fondo a `#0B1120`/`#111827` y texto a `#F1F5F9`/`#E2E8F0` (contraste `13:1–16:1`, comodisimo y AAA). |

---

## 3. Daltonismo (CVD) y SC 1.4.1 (Uso del Color)

Aproximadamente 1 de cada 12 hombres y 1 de cada 200 mujeres presentan alguna deficiencia en la vision del color (principalmente **deuteranopia** y **protanopia** [rojo-verde], y en menor grado **tritanopia** [azul-amarillo]).

### Reglas obligatorias

1. **Nunca usar el color como unico canal** (WCAG SC 1.4.1):
   - **Estados y alertas** (`success`, `warning`, `error`, `info`): exigir en el `handoff` para `ui-ux-designer` la combinacion obligatoria **Color + Icono semantico distintivo + Etiqueta textual o prefijo**.
   - **Formularios con error**: borde rojo + icono de alerta + mensaje de error debajo del campo (nunca solo borde rojo).
   - **Enlaces en texto corrido**: subrayado visible (o contraste `>= 3.0:1` respecto al texto normal + cambio visual en foco/hover).
   - **Tablas y badges de inventario/estado**: usar forma/icono diferente por estado (ej. check verde, triangulo ambar, cruz roja, reloj azul) o etiqueta explicita.

2. **Separacion cromatica y tonal en estados y graficas**:
   - Validar pares criticos cercanos (ej. `success` vs `error` o series de graficas adyacentes) con:
     ```bash
     python scripts/contraste.py cvd "#16A34A" "#DC2626"
     ```
   - Si reporta `RIESGO` en deuteranopia/protanopia, **ajustar luminosidad** para que un tono sea claramente mas claro/oscuro que el otro, O desplazar el verde hacia **teal/verde azulado** (`165°-175°`) y el rojo hacia **bermellon/naranja-rojo** (`5°-15°`), ademas de exigir iconos/patrones.
   - **Paleta categorica segura para graficas (hasta 6-8 series, inspirada en Okabe-Ito / Tol)**:
     - Serie 1: Azul (`#2563EB` / `#38BDF8` en dark)
     - Serie 2: Naranja (`#EA580C` / `#FB923C` en dark)
     - Serie 3: Teal / Verde azulado (`#0D9488` / `#2DD4BF` en dark)
     - Serie 4: Purpura / Magenta (`#9333EA` / `#C084FC` en dark)
     - Serie 5: Ambar dorado (`#CA8A04` / `#FACC15` en dark)
     - Serie 6: Rosa / Carmesi (`#DB2777` / `#F472B6` en dark)
     - En graficas de lineas/barras, recomendar en el handoff estilos de trazo (solido, discontinuo, punteado) o marcadores distintos cuando coexistan > 3 series.
