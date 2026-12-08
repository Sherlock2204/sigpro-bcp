# Armonias Cromaticas, Escalas 50-900 y Modo Oscuro

Guia tecnica para derivar secundario y acento desde el color primario, construir escalas perceptuales de `50` a `900`, adaptar a modo oscuro sin inversion mecanica y aplicar la regla 60-30-10.

---

## 1. Eleccion de Armonia Cromatica

Partiendo del matiz del primario ($H_p$ en `[0°, 360°]`):

| Armonia | Formula aproximada de matices | Cuando elegirla | Ventajas | Riesgos y mitigacion |
| --- | --- | --- | --- | --- |
| **Analoga** | Secundario: $H_p \pm 25°\text{–}35°$<br>Acento: $H_p \mp 25°\text{–}35°$ (o $+45°$) | Sistemas institucionales, administrativos, inventario, salud, banca | Alta cohesion visual, baja fatiga en jornadas largas, transiciones suaves | Poca jerarquia entre primario y acento. **Mitigacion**: diferenciar el acento en saturacion/luminosidad o elegir el extremo opuesto del arco analogo (ej. primario azul `222°` -> secundario indigo `245°` -> acento teal `182°`). |
| **Complementaria** | Secundario: neutro tintado o variante del primario<br>Acento: $H_p + 180°$ | Landing pages, productos con un unico CTA dominante, apps simples | Maximo contraste de atencion para el acento | Vibracion cromatica si ambos colores tienen alta saturacion y luminosidad similar. **Mitigacion**: bajar saturacion del secundario o usar la variante dividida. |
| **Complementaria Dividida** | Secundario: $H_p + 150°$ (o $H_p \pm 30°$)<br>Acento: $H_p + 210°$ (o $+150°$) | E-commerce, SaaS con multiples CTAs, monitoreo con marca calida y controles frios | Alto contraste visual con menos tension agresiva que la complementaria pura | Puede dispersar el foco si secundario y acento compiten. **Mitigacion**: mantener el acento reservado solo a <= 5-10% de la UI. |
| **Triadica** | Secundario: $H_p + 120°$<br>Acento: $H_p + 240°$ | EdTech, dashboards multi-modulo, herramientas creativas, catálogos amplios | Riqueza cromatica y separacion clara entre modulos o categorias | Efecto "arcoiris" o infantil si los tres matices van al 80%+ de saturacion. **Mitigacion**: desaturar secundario y acento (`35%-55%`) o usar sus tonos oscuros/suaves, dejando solo un foco vibrante. |

---

## 2. Construccion de Escalas 50 a 900 (Primario y Neutros)

No escalar linealmente el RGB. Usar progresion perceptual de luminosidad ($L$) con ajuste de saturacion ($S$) y micro-rotacion de matiz en extremos si hace falta.

### Tabla de referencia para escalas cromaticas (Primario)

| Paso | Luminosidad HSL aprox. | Ajuste de Saturacion | Uso semantico principal |
| --- | --- | --- | --- |
| **50** | `95% - 97%` | Reducir ligeramente (`-10%` a `-20%`) para evitar tintado excesivo | Fondo tintado sutil, hover de fila seleccionada, tintado de badge |
| **100** | `89% - 93%` | Reducir ligeramente | Fondo de estado activo suave, pills, chips |
| **200** | `80% - 85%` | Media | Bordes suaves tintados, hover en badges `100` |
| **300** | `68% - 74%` | Media-alta | Bordes de foco en dark mode, acento textual sobre fondo oscuro |
| **400** | `56% - 62%` | Alta (desaturar `-10%` si va a dark mode) | Iconos y enlaces interactivos en modo oscuro |
| **500** | `46% - 52%` | Referencia pura (saturacion de marca) | Identidad base, indicadores graficos, bordes de foco en light mode |
| **600** | `38% - 44%` | Alta (`+5%` si pierde fuerza al oscurecer) | **Boton primario por defecto en light mode** (verificar >= 4.5:1 con texto blanco) |
| **700** | `30% - 36%` | Media-alta | Hover de boton primario, enlaces sobre blanco, texto en badges `50`/`100` |
| **800** | `22% - 28%` | Media | Estado active/pressed, texto de alto contraste sobre superficies `50`/`100` |
| **900** | `14% - 20%` | Media-baja | Texto tintado maximo contraste, cabeceras oscuras institucionales |

> **Regla cuando el color de marca ya es oscuro o muy claro**:
> Si el color obligatorio de marca tiene $L \approx 28\%$ (ej. azul marino `#1E3A8A`), **no** lo fuerces en `500` ni aplastes `600–900` en negro. Ubicalo en `700` u `800` y deriva `50–600` mas claros y `900` mas oscuro. Documenta que token es el `brand-base`.

### Tabla de referencia para Neutros (50 a 900)

| Paso | Luminosidad HSL aprox. | Saturacion (si se tintan) | Rol en Light Mode | Rol en Dark Mode |
| --- | --- | --- | --- | --- |
| **50** | `97% - 99%` | `4% - 10%` | Fondo general de aplicacion (`bg-canvas`) | Texto primario (`#F8FAFC` / `#F1F5F9` evita `#FFFFFF` puro si se busca menor fatiga) |
| **100** | `93% - 96%` | `4% - 10%` | Superficies secundarias, hover sutil, cabeceras de tabla | Texto secundario brillante o elementos sobre superf. elevadas |
| **200** | `87% - 91%` | `5% - 12%` | Bordes sutiles, divisores (`border-subtle`) | Texto enfasis medio |
| **300** | `76% - 83%` | `5% - 12%` | Bordes de tarjetas, divisores visibles | Texto secundario (`text-secondary`, verificar >= 4.5:1) |
| **400** | `60% - 68%` | `5% - 12%` | Texto deshabilitado / placeholders decorativos (ojo: placeholder legible >= 4.5:1 si comunica formato) | Texto apagado / iconos secundarios (`text-muted`) |
| **500** | `43% - 50%` | `5% - 12%` | Texto secundario minimo / bordes de input que requieran >= 3:1 (`#64748B` da ~4.76:1 sobre blanco) | Texto deshabilitado o bordes fuertes en dark |
| **600** | `33% - 39%` | `6% - 14%` | Texto secundario confiable sobre blanco/50 (`> 7:1` aprox.) | Bordes de input interactivos (>= 3:1 sobre `#0F172A`) |
| **700** | `24% - 30%` | `6% - 14%` | Subtitulos fuertes, botones neutros | Bordes de tarjetas elevadas (`border-default`) |
| **800** | `15% - 21%` | `8% - 16%` | Texto de cuerpo alternativo | Superficies elevadas (`surface` / `card` / `popover`) |
| **900** | `8% - 13%` | `10% - 18%` | Texto primario (`text-primary`, >= 12:1 sobre blanco) | Fondo base oscuro (`bg-canvas` en dark mode, ej. `#0F172A` o `#111827`) |

---

## 3. Reglas para Modo Oscuro (Prohibida la Inversion Mecanica)

Invertir `#FFFFFF -> #000000` o reutilizar el `600` saturado de modo claro sobre fondo oscuro rompe la jerarquia y provoca fatiga ocular (**halacion**). Aplicar estas 5 reglas:

1. **Fondo base no negro puro**: usar `neutral-900` (`#0B1120` a `#14181F`, luminancia ~0.008–0.015), salvo pedido explicito de modo OLED puro.
2. **Elevacion por luminosidad, no por sombra**: cada nivel hacia adelante sube `+3%` a `+6%` en luminosidad (`canvas` ~8% L -> `card` ~12-14% L -> `popover/modal` ~16-19% L) acompañado de borde sutil de 1px (`neutral-700`/`800`).
3. **Desaturar y aclarar colores interactivos**: reducir saturacion `-15%` a `-25%` y subir a los pasos `400` o `300` para textos/enlaces sobre fondo oscuro. Si un boton usa fondo `primary-400`/`300` claro en dark mode, cambiar el texto del boton a `neutral-900` oscuro (no blanco!). Si el boton mantiene texto blanco, usar un tono medio-oscuro calibrado (ej. `primary-600` ajustado) que logre >= 4.5:1 con blanco y distinguir su borde/luminosidad respecto al fondo oscuro (>= 3:1 o borde claro).
4. **Semanticos adaptados**: para badges de alerta sobre fondo oscuro, usar relleno tintado translucido o muy oscuro (luminosidad ~14-18% del matiz semantico) con borde sutil del tono `500/400` y texto en paso `300`/`200` (>= 4.5:1).
5. **Revalidar todos los pares en modo oscuro** ejecutando `scripts/contraste.py` de forma independiente al modo claro.

---

## 4. Regla 60-30-10 en Interfaces de Sistema

- **60% Dominante (Lienzo y lectura)**: `background` + `surface` + neutros de base. Asegura calma visual y lectura rapida de datos.
- **30% Secundario estructural**: sidebar, barras de navegacion, encabezados de tabla, tarjetas secundarias y color `secondary` en dosis suaves (`50`/`100` o `800`/`900`).
- **10% Acento y Accion**: `primary` en botones de accion principal, elementos activos, anillos de foco, y `accent` en llamadas puntuales o resaltado secundario. Los colores **semanticos** no forman parte de la cuota decorativa: aparecen unicamente cuando comunican estado real.
