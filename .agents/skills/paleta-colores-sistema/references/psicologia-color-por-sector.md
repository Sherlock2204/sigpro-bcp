# Psicologia del Color por Sector y Personalidad

Guia de decision para elegir el color primario, ajustar temperatura/saturacion y definir restricciones semanticas segun el tipo de sistema, contexto de uso y personalidad de marca.

---

## 1. Matriz por Sector / Tipo de Sistema

| Sector / Sistema | Primarios recomendados (Matiz HSL) | Temperatura y saturacion | Contexto de uso tipico | Precauciones clave |
| --- | --- | --- | --- | --- |
| **Gobierno, Municipal, Institucional, Inventario Patrimonial** | Azul Cobalto / Marino (`215°-230°`), Verde Bosque Sobrio (`150°-165°`), Borgoña Institucional (`345°-355°` solo si viene de escudo) | Fria o neutra; saturacion media-baja (`45%-70%`) | Oficina 8h+, tablas densas, formularios largos, consulta movil/tablet en almacen | Evitar tonos neon que fatiguen; separar bien `info` (azul claro/cian) del primario institucional; asegurar estado claro de bienes (operativo, mantenimiento, baja) |
| **Monitoreo, Observabilidad, DevOps, NOC (ej. Grafana)** | Azul Tecnico / Cian (`195°-215°`) para controles UI; Naranja Tecnico (`22°-28°`) solo como marca/foco si no compite con warning | Fria en superficies oscuras; saturacion contenida en dark mode (`55%-75%`) | Salas con poca luz (dark-first), pantallas multiples, lectura rapida de metricas y alertas | **Critico**: reservar rojo/naranja/amarillo para severidad de alertas; no usar naranja como boton primario de formularios si ya representa `warning` |
| **E-commerce y Retail** | Segun categoria: Moda/Lujo (Carbon/Negro + Terracota o Dorado); Tecnologia (Azul/Indigo); Eco/Hogar (Verde Salvia/Esmeralda + Terracota); Consumo masivo (Azul/Teal + Acento calido) | Media-alta en CTAs (`65%-85%`), neutros limpios que no compitan con fotos de producto | Navegacion rapida movil/desktop, comparacion visual de productos, checkout | El fondo debe ser neutro (`#FFFFFF` / `#FAFAFA`) para no alterar el color percibido de las fotos; no usar rojo para el boton "Agregar al carrito" si rojo indica error o stock agotado |
| **Fintech, Banca, Contabilidad, Legal** | Azul Marino (`215°-225°`), Pizarra (`210°-220°`), Verde Petroleo (`170°-185°`) | Fria, saturacion moderada (`40%-65%`) | Desktop y movil, lectura de montos, transacciones criticas | Evitar colores ludicos o pasteles poco serios; distinguir variaciones positivas/negativas con icono/signo (`+`/`-`) ademas de verde/rojo |
| **Salud, Clinico, Farmacia** | Azul Clinico (`200°-215°`), Teal Medico (`172°-185°`) | Fria limpia, saturacion media (`50%-70%`) | Consultorios iluminados y guardias nocturnas (modo dual util) | Evitar blanco puro deslumbrante en sesiones largas (`#F8FAFC` mejor que `#FFFFFF` como fondo base); verde no debe confundirse con alertas clinicas |
| **Educacion, Academico, EdTech** | Indigo (`230°-245°`), Azul Conocimiento (`210°-225°`), Teal (`175°-190°`) | Balanceada, ligeramente calida en acentos (`55%-75%`) | Lectura prolongada, ejercicios interactivos, movil y desktop | Mantener muy alto contraste en contenido textual (>= 7:1 deseable); usar acentos ambar/coral solo para logros o progreso |
| **Logistica de Campo, Industrial, IoT** | Azul Industrial (`210°-220°`), Amarillo/Naranja Seguridad (`30°-40°` con texto oscuro) | Alto contraste, saturacion media-alta en bordes y botones | Exteriores con sol, tablets rugerizadas, guantes, baja atencion | Priorizar contraste > 7:1 en acciones principales y bordes definidos (>= 3:1); evitar tonos pastel invisibles bajo reflejo solar |

---

## 2. Ajuste por Personalidad de Marca

Cuando el sector admite varios tonos, la personalidad define saturacion, brillo y temperatura de neutros:

| Personalidad | Rango de saturacion del primario | Paso habitual del boton primario (Light) | Neutros recomendados | Acento tipico |
| --- | --- | --- | --- | --- |
| **Institucional / Formal** | `50% - 72%` | `700` o `800` (mas profundo y serio) | Frios pizarra (`slate`, matiz `215°`, sat `8%-14%`) | Analogo discreto (Teal o Indigo) |
| **Sobria / Corporativa / B2B** | `40% - 65%` | `600` o `700` | Neutros equilibrados (`zinc`/`slate`, sat `4%-8%`) | Complementario apagado o monocromatico |
| **Moderna / Tecnologica** | `65% - 85%` | `600` (vibrante pero legible) | Frios limpios (`220°`, sat `6%-12%`) o dark `#0F172A` | Complementario dividido o triadico controlado |
| **Amigable / Cercana** | `60% - 80%` | `500` o `600` (con texto accesible) | Ligeramente calidos (`stone`, matiz `30°-40°`, sat `4%-8%`) | Calido suave (Ambar, Coral, Menta) |
| **Premium / Editorial** | `15% - 45%` (o acromatico) | `800` / `900` (carbon/negro suave) | Neutros calidos o marfil (`#FAF8F5`) | Metalico/terracota/oro viejo |

---

## 3. Protocolo cuando existe Color Obligatorio o Logo

Si el cliente o sistema ya tiene un color corporativo (`brand-hex`):

1. **No reemplazar el matiz** salvo conflicto critico de usabilidad (por ejemplo, si el logo es rojo puro `#DC2626`, mantenerlo solo en cabecera/isotipo y usar un neutro oscuro `neutral-900` o azul complementario para botones primarios de formularios, explicandolo al usuario).
2. **Validar primero el `brand-hex` sobre blanco y fondo oscuro** con `scripts/contraste.py`:
   - Si el color corporativo es demasiado claro/brillante (ej. verde `#10B981`, cian `#06B6D4`, naranja `#F97316`, amarillo `#EAB308`), **conservar el HEX original** en el token `brand.base` (para logotipo, acentos decorativos, bordes o fondos de badge con texto oscuro) y **derivar un token funcional** `primary.action` (`600`/`700` en el mismo matiz) que cumpla >= 4.5:1 con texto blanco.
   - O bien decidir explicitamente usar texto oscuro (`#0F172A`) sobre el color de marca si es luminoso (comun en amarillo/ambar/lima).
3. **Ajustar neutros para armonizar**: si el logo es calido (terracota, borgoña, dorado), usar neutros ligeramente calidos (`stone`) o neutros puros (`neutral`) en lugar de azulados muy frios, salvo que se busque contraste intencional.

---

## 4. Criterios por Ambiente de Uso

- **Oficina / uso continuo (>4 h/dia)**: evitar fondos `#FFFFFF` puros en areas extensas si hay tablas densas; preferir `#F8FAFC` / `#F9FAFB` para el lienzo general (`background`) y `#FFFFFF` solo para tarjetas elevadas (`surface`), creando jerarquia suave sin deslumbramiento.
- **Poca luz / monitoreo nocturno (NOC)**: modo oscuro nativo (`background` `#0D1117`–`#14171F`), nunca negro puro `#000000` combinado con texto `#FFFFFF` puro (reduce halacion). Limitar superficies brillantes.
- **Movil exterior / campo**: incrementar contraste de texto secundario (>= 5.5:1 en lugar de rozar 4.5:1) y bordes de inputs (>= 3.5:1) para resistir brillo solar.
