#!/usr/bin/env python3
"""Calculadora y validador de contraste WCAG 2.1 y separacion para daltonismo.

Uso:
    python scripts/contraste.py pair "#1E40AF" "#FFFFFF" --level normal --suggest
    python scripts/contraste.py audit pares.json --format markdown --suggest
    python scripts/contraste.py audit - --format json < pares.json
    python scripts/contraste.py suggest "#10B981" "#FFFFFF" --target 4.5
    python scripts/contraste.py cvd "#16A34A" "#DC2626" --bg "#FFFFFF"
"""

from __future__ import annotations

import argparse
import colorsys
import json
import math
import re
import sys
from dataclasses import dataclass
from pathlib import Path
from typing import Any

LEVEL_THRESHOLDS: dict[str, tuple[float, float]] = {
    "normal": (4.5, 7.0),
    "large": (3.0, 4.5),
    "ui": (3.0, 3.0),
}

# Matrices de simulacion de dicromacia en sRGB lineal (Vienot et al., 1999)
CVD_MATRICES: dict[str, tuple[tuple[float, float, float], ...]] = {
    "protanopia": (
        (0.152286, 1.052583, -0.204868),
        (0.114503, 0.786281, 0.099216),
        (-0.003882, -0.048116, 1.051998),
    ),
    "deuteranopia": (
        (0.367322, 0.860646, -0.227968),
        (0.280085, 0.672501, 0.047413),
        (-0.011820, 0.042940, 0.968881),
    ),
    "tritanopia": (
        (1.255528, -0.076749, -0.178779),
        (-0.078411, 0.930809, 0.147602),
        (0.004733, 0.691367, 0.303900),
    ),
}


@dataclass(frozen=True)
class RGBA:
    """Representa un color sRGB con canal alfa en [0.0, 1.0]."""

    r: int
    g: int
    b: int
    a: float = 1.0

    def to_hex(self) -> str:
        """Devuelve el color en formato #RRGGBB (ignora alfa si es 1.0)."""
        if self.a < 1.0:
            alpha_byte = round(self.a * 255)
            return f"#{self.r:02X}{self.g:02X}{self.b:02X}{alpha_byte:02X}"
        return f"#{self.r:02X}{self.g:02X}{self.b:02X}"

    def composite_over(self, bg: RGBA) -> RGBA:
        """Compone este color sobre un fondo opaco usando alfa-blending sRGB."""
        if self.a >= 1.0:
            return RGBA(self.r, self.g, self.b, 1.0)
        inv = 1.0 - self.a
        r = round(self.r * self.a + bg.r * inv)
        g = round(self.g * self.a + bg.g * inv)
        b = round(self.b * self.a + bg.b * inv)
        return RGBA(r, g, b, 1.0)


def parse_color(value: str) -> RGBA:
    """Parsea formatos #RGB, #RRGGBB, #RRGGBBAA o rgb(r, g, b)."""
    raw = value.strip()
    if raw.lower().startswith("rgb(") and raw.endswith(")"):
        parts = [p.strip() for p in raw[4:-1].split(",")]
        if len(parts) != 3:
            raise ValueError(f"Formato rgb() invalido: {value}")
        r, g, b = (int(p) for p in parts)
        if not all(0 <= c <= 255 for c in (r, g, b)):
            raise ValueError(f"Canal fuera de rango [0,255]: {value}")
        return RGBA(r, g, b, 1.0)

    hex_str = raw[1:] if raw.startswith("#") else raw
    if not re.fullmatch(r"[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8}", hex_str):
        raise ValueError(f"Color hexadecimal invalido: {value}")

    if len(hex_str) == 3:
        r = int(hex_str[0] * 2, 16)
        g = int(hex_str[1] * 2, 16)
        b = int(hex_str[2] * 2, 16)
        return RGBA(r, g, b, 1.0)

    r = int(hex_str[0:2], 16)
    g = int(hex_str[2:4], 16)
    b = int(hex_str[4:6], 16)
    a = int(hex_str[6:8], 16) / 255.0 if len(hex_str) == 8 else 1.0
    return RGBA(r, g, b, a)


def srgb_channel_to_linear(channel_255: int) -> float:
    """Convierte un canal sRGB [0..255] a luminancia lineal segun IEC 61966-2-1."""
    c = channel_255 / 255.0
    if c <= 0.04045:
        return c / 12.92
    return ((c + 0.055) / 1.055) ** 2.4


def linear_to_srgb_channel(linear: float) -> int:
    """Convierte luminancia lineal [0..1] a canal sRGB entero [0..255]."""
    clamped = max(0.0, min(1.0, linear))
    if clamped <= 0.0031308:
        srgb = 12.92 * clamped
    else:
        srgb = 1.055 * (clamped ** (1.0 / 2.4)) - 0.055
    return round(srgb * 255)


def relative_luminance(color: RGBA) -> float:
    """Calcula la luminancia relativa WCAG 2.1 en [0.0, 1.0]."""
    r_lin = srgb_channel_to_linear(color.r)
    g_lin = srgb_channel_to_linear(color.g)
    b_lin = srgb_channel_to_linear(color.b)
    return 0.2126 * r_lin + 0.7152 * g_lin + 0.0722 * b_lin


def contrast_ratio(fg: RGBA, bg: RGBA) -> float:
    """Calcula el ratio de contraste WCAG 2.1 entre frente y fondo."""
    if bg.a < 1.0:
        raise ValueError("El color de fondo (bg) debe ser opaco para evaluar contraste.")
    effective_fg = fg.composite_over(bg)
    l1 = relative_luminance(effective_fg)
    l2 = relative_luminance(bg)
    lighter = max(l1, l2)
    darker = min(l1, l2)
    return (lighter + 0.05) / (darker + 0.05)


def evaluate_pair(
    fg_str: str,
    bg_str: str,
    level: str = "normal",
    name: str = "",
    target_override: float | None = None,
    include_suggestion: bool = False,
) -> dict[str, Any]:
    """Evalua un par frente/fondo segun criterios WCAG 2.1."""
    if level not in LEVEL_THRESHOLDS:
        raise ValueError(f"Nivel invalido '{level}'. Usa: normal, large o ui.")

    fg = parse_color(fg_str)
    bg = parse_color(bg_str)
    ratio = contrast_ratio(fg, bg)

    aa_min, aaa_min = LEVEL_THRESHOLDS[level]
    target = target_override if target_override is not None else aa_min

    passes_target = ratio >= target
    passes_aa = ratio >= aa_min
    passes_aaa = ratio >= aaa_min

    result: dict[str, Any] = {
        "name": name or f"{fg.to_hex()} sobre {bg.to_hex()}",
        "fg": fg.to_hex(),
        "bg": bg.to_hex(),
        "level": level,
        "ratio": round(ratio, 2),
        "target": target,
        "aa_min": aa_min,
        "aaa_min": aaa_min,
        "pass": passes_target,
        "aa_pass": passes_aa,
        "aaa_pass": passes_aaa,
        "status": _status_label(ratio, level, target_override),
    }

    if include_suggestion and not passes_target:
        suggestion = find_compliant_color(fg, bg, target)
        result["suggested_fg"] = suggestion["suggested_fg"]
        result["suggested_ratio"] = suggestion["suggested_ratio"]

    return result


def _status_label(ratio: float, level: str, target_override: float | None) -> str:
    aa_min, aaa_min = LEVEL_THRESHOLDS[level]
    if target_override is not None:
        return "PASS" if ratio >= target_override else "FAIL"
    if ratio >= aaa_min and level != "ui":
        return "AAA"
    if ratio >= aa_min:
        return "AA"
    return "FAIL"


def _hsl_to_rgba(h: float, l: float, s: float) -> RGBA:
    r_f, g_f, b_f = colorsys.hls_to_rgb(h, l, s)
    return RGBA(round(r_f * 255), round(g_f * 255), round(b_f * 255), 1.0)


def _search_direction(
    h: float,
    s: float,
    start_l: float,
    end_l: float,
    bg: RGBA,
    target: float,
) -> RGBA | None:
    """Busca por biseccion en luminosidad HSL el color mas cercano que cumpla."""
    endpoint = _hsl_to_rgba(h, end_l, s)
    if contrast_ratio(endpoint, bg) < target:
        return None

    low = start_l
    high = end_l
    best: RGBA | None = None

    for _ in range(32):
        mid = (low + high) / 2.0
        candidate = _hsl_to_rgba(h, mid, s)
        if contrast_ratio(candidate, bg) >= target:
            best = candidate
            high = mid
        else:
            low = mid

    if best is None:
        return endpoint

    # Ajuste fino si el redondeo a entero quedo 0.01 por debajo del umbral
    if contrast_ratio(best, bg) < target:
        step = -0.004 if end_l < start_l else 0.004
        cur_l = high
        for _ in range(20):
            cur_l = max(0.0, min(1.0, cur_l + step))
            cand = _hsl_to_rgba(h, cur_l, s)
            if contrast_ratio(cand, bg) >= target:
                best = cand
                break

    return best


def find_compliant_color(
    fg: RGBA,
    bg: RGBA,
    target: float = 4.5,
    direction: str = "auto",
) -> dict[str, Any]:
    """Encuentra el color HEX mas cercano en el mismo matiz que cumple el ratio."""
    effective_fg = fg.composite_over(bg)
    current_ratio = contrast_ratio(effective_fg, bg)
    if current_ratio >= target:
        return {
            "original_fg": fg.to_hex(),
            "bg": bg.to_hex(),
            "target": target,
            "current_ratio": round(current_ratio, 2),
            "suggested_fg": effective_fg.to_hex(),
            "suggested_ratio": round(current_ratio, 2),
            "changed": False,
        }

    h, l, s = colorsys.rgb_to_hls(
        effective_fg.r / 255.0,
        effective_fg.g / 255.0,
        effective_fg.b / 255.0,
    )

    candidates: list[tuple[float, RGBA]] = []
    if direction in ("auto", "darker"):
        darker = _search_direction(h, s, l, 0.0, bg, target)
        if darker is not None:
            _, dl, _ = colorsys.rgb_to_hls(darker.r / 255.0, darker.g / 255.0, darker.b / 255.0)
            candidates.append((abs(l - dl), darker))

    if direction in ("auto", "lighter"):
        lighter = _search_direction(h, s, l, 1.0, bg, target)
        if lighter is not None:
            _, ll, _ = colorsys.rgb_to_hls(lighter.r / 255.0, lighter.g / 255.0, lighter.b / 255.0)
            candidates.append((abs(ll - l), lighter))

    if not candidates:
        # Fallback extremo (negro o blanco puro)
        black = RGBA(0, 0, 0)
        white = RGBA(255, 255, 255)
        best = black if contrast_ratio(black, bg) >= contrast_ratio(white, bg) else white
    else:
        candidates.sort(key=lambda item: item[0])
        best = candidates[0][1]

    return {
        "original_fg": fg.to_hex(),
        "bg": bg.to_hex(),
        "target": target,
        "current_ratio": round(current_ratio, 2),
        "suggested_fg": best.to_hex(),
        "suggested_ratio": round(contrast_ratio(best, bg), 2),
        "changed": True,
    }


def simulate_cvd(color: RGBA, cvd_type: str) -> RGBA:
    """Simula protanopia, deuteranopia o tritanopia sobre un color sRGB opaco."""
    if cvd_type not in CVD_MATRICES:
        raise ValueError(f"Tipo CVD invalido: {cvd_type}")
    r_lin = srgb_channel_to_linear(color.r)
    g_lin = srgb_channel_to_linear(color.g)
    b_lin = srgb_channel_to_linear(color.b)
    m = CVD_MATRICES[cvd_type]
    sr = linear_to_srgb_channel(m[0][0] * r_lin + m[0][1] * g_lin + m[0][2] * b_lin)
    sg = linear_to_srgb_channel(m[1][0] * r_lin + m[1][1] * g_lin + m[1][2] * b_lin)
    sb = linear_to_srgb_channel(m[2][0] * r_lin + m[2][1] * g_lin + m[2][2] * b_lin)
    return RGBA(sr, sg, sb, 1.0)


def rgba_to_lab(color: RGBA) -> tuple[float, float, float]:
    """Convierte sRGB opaco a espacio perceptual CIE L*a*b* (D65)."""
    r = srgb_channel_to_linear(color.r)
    g = srgb_channel_to_linear(color.g)
    b = srgb_channel_to_linear(color.b)

    # sRGB lineal -> XYZ (D65)
    x = (0.4124564 * r + 0.3575761 * g + 0.1804375 * b) / 0.95047
    y = (0.2126729 * r + 0.7151522 * g + 0.0721750 * b) / 1.00000
    z = (0.0193339 * r + 0.1191920 * g + 0.9503041 * b) / 1.08883

    def f(t: float) -> float:
        return t ** (1.0 / 3.0) if t > 0.008856 else (7.787 * t + 16.0 / 116.0)

    fx, fy, fz = f(x), f(y), f(z)
    l_star = 116.0 * fy - 16.0
    a_star = 500.0 * (fx - fy)
    b_star = 200.0 * (fy - fz)
    return l_star, a_star, b_star


def evaluate_cvd_pair(hex1: str, hex2: str, bg_str: str | None = None) -> dict[str, Any]:
    """Evalua si dos colores mantienen separacion bajo simulacion de daltonismo."""
    c1 = parse_color(hex1)
    c2 = parse_color(hex2)
    bg = parse_color(bg_str) if bg_str else None
    if bg is not None:
        c1 = c1.composite_over(bg)
        c2 = c2.composite_over(bg)

    base_pair_ratio = contrast_ratio(c1, c2)
    simulations: dict[str, Any] = {}
    warnings: list[str] = []

    for cvd_type in ("deuteranopia", "protanopia", "tritanopia"):
        s1 = simulate_cvd(c1, cvd_type)
        s2 = simulate_cvd(c2, cvd_type)
        sim_ratio = contrast_ratio(s1, s2)
        l1, a1, b1 = rgba_to_lab(s1)
        l2, a2, b2 = rgba_to_lab(s2)
        delta_e = math.sqrt((l1 - l2) ** 2 + (a1 - a2) ** 2 + (b1 - b2) ** 2)
        distinguishable = sim_ratio >= 1.8 or delta_e >= 28.0
        if not distinguishable:
            warnings.append(
                f"Baja separacion en {cvd_type} (ratio {sim_ratio:.2f}:1, dE {delta_e:.1f})"
            )
        simulations[cvd_type] = {
            "color_1_sim": s1.to_hex(),
            "color_2_sim": s2.to_hex(),
            "pair_contrast": round(sim_ratio, 2),
            "delta_e": round(delta_e, 1),
            "distinguishable_by_tone": distinguishable,
        }

    return {
        "color_1": c1.to_hex(),
        "color_2": c2.to_hex(),
        "base_pair_contrast": round(base_pair_ratio, 2),
        "simulations": simulations,
        "needs_redundant_cue": len(warnings) > 0,
        "warnings": warnings,
    }


def format_markdown_table(results: list[dict[str, Any]], include_suggestion: bool) -> str:
    """Formatea resultados de auditoria como tabla Markdown."""
    headers = ["Par evaluado", "Frente", "Fondo", "Nivel", "Ratio", "Minimo", "Estado"]
    if include_suggestion:
        headers.append("Sugerencia")

    lines = [
        "| " + " | ".join(headers) + " |",
        "| " + " | ".join("---" for _ in headers) + " |",
    ]
    for item in results:
        row = [
            str(item["name"]),
            f"`{item['fg']}`",
            f"`{item['bg']}`",
            item["level"],
            f"**{item['ratio']:.2f}:1**",
            f"{item['target']:.1f}:1",
            item["status"],
        ]
        if include_suggestion:
            if "suggested_fg" in item:
                row.append(f"`{item['suggested_fg']}` ({item['suggested_ratio']:.2f}:1)")
            else:
                row.append("-")
        lines.append("| " + " | ".join(row) + " |")
    return "\n".join(lines)


def main() -> int:
    parser = argparse.ArgumentParser(
        description="Validador de contraste WCAG 2.1 y separacion CVD para paletas de UI."
    )
    sub = parser.add_subparsers(dest="command", required=True)

    p_pair = sub.add_parser("pair", help="Evalua un unico par frente/fondo.")
    p_pair.add_argument("fg", help="Color de frente (#HEX o rgb()).")
    p_pair.add_argument("bg", help="Color de fondo (#HEX o rgb()).")
    p_pair.add_argument("--level", choices=["normal", "large", "ui"], default="normal")
    p_pair.add_argument("--target", type=float, default=None, help="Umbral personalizado.")
    p_pair.add_argument("--suggest", action="store_true", help="Sugiere ajuste si falla.")
    p_pair.add_argument("--fail-on-error", action="store_true", help="Retorna codigo 1 si el par falla.")
    p_pair.add_argument("--json", action="store_true", help="Salida en JSON.")

    p_audit = sub.add_parser("audit", help="Audita un lote de pares desde JSON o stdin ('-').")
    p_audit.add_argument("source", help="Ruta al archivo JSON o '-' para stdin.")
    p_audit.add_argument("--format", choices=["markdown", "json"], default="markdown")
    p_audit.add_argument("--suggest", action="store_true", help="Incluye sugerencias si falla.")
    p_audit.add_argument("--fail-on-error", action="store_true", help="Retorna codigo 1 si algun par falla.")

    p_suggest = sub.add_parser("suggest", help="Calcula el HEX mas cercano que cumple contraste.")
    p_suggest.add_argument("fg", help="Color de frente original.")
    p_suggest.add_argument("bg", help="Color de fondo.")
    p_suggest.add_argument("--target", type=float, default=4.5)
    p_suggest.add_argument("--direction", choices=["auto", "darker", "lighter"], default="auto")
    p_suggest.add_argument("--json", action="store_true")

    p_cvd = sub.add_parser("cvd", help="Verifica separacion entre dos colores para daltonismo.")
    p_cvd.add_argument("hex1", help="Primer color.")
    p_cvd.add_argument("hex2", help="Segundo color.")
    p_cvd.add_argument("--bg", default=None, help="Fondo opcional si hay transparencia.")
    p_cvd.add_argument("--json", action="store_true")

    args = parser.parse_args()

    if args.command == "pair":
        res = evaluate_pair(
            args.fg,
            args.bg,
            level=args.level,
            target_override=args.target,
            include_suggestion=args.suggest,
        )
        if args.json:
            print(json.dumps(res, ensure_ascii=False, indent=2))
        else:
            print(format_markdown_table([res], args.suggest))
        return 1 if (args.fail_on_error and not res["pass"]) else 0

    if args.command == "audit":
        raw_text = sys.stdin.read() if args.source == "-" else Path(args.source).read_text(encoding="utf-8")
        payload = json.loads(raw_text)
        pairs = payload["pairs"] if isinstance(payload, dict) else payload
        results = [
            evaluate_pair(
                p["fg"],
                p["bg"],
                level=p.get("level", "normal"),
                name=p.get("name", ""),
                target_override=p.get("target"),
                include_suggestion=args.suggest,
            )
            for p in pairs
        ]
        failed = [r for r in results if not r["pass"]]
        summary = {
            "total": len(results),
            "passed": len(results) - len(failed),
            "failed": len(failed),
            "results": results,
        }
        if args.format == "json":
            print(json.dumps(summary, ensure_ascii=False, indent=2))
        else:
            print(format_markdown_table(results, args.suggest))
            print(f"\nResumen: {summary['passed']}/{summary['total']} pares aprobados ({summary['failed']} fallidos).")
        return 1 if (args.fail_on_error and failed) else 0

    if args.command == "suggest":
        res = find_compliant_color(
            parse_color(args.fg),
            parse_color(args.bg),
            target=args.target,
            direction=args.direction,
        )
        if args.json:
            print(json.dumps(res, ensure_ascii=False, indent=2))
        else:
            print(
                f"{res['original_fg']} sobre {res['bg']} = {res['current_ratio']:.2f}:1 "
                f"-> Sugerido: {res['suggested_fg']} ({res['suggested_ratio']:.2f}:1, objetivo {res['target']}:1)"
            )
        return 0

    if args.command == "cvd":
        res = evaluate_cvd_pair(args.hex1, args.hex2, args.bg)
        if args.json:
            print(json.dumps(res, ensure_ascii=False, indent=2))
        else:
            print(f"Comparacion CVD: {res['color_1']} vs {res['color_2']} (contraste base: {res['base_pair_contrast']}:1)")
            for k, v in res["simulations"].items():
                mark = "OK" if v["distinguishable_by_tone"] else "RIESGO"
                print(
                    f"  - {k}: {v['color_1_sim']} vs {v['color_2_sim']} | "
                    f"contraste {v['pair_contrast']}:1 | dE {v['delta_e']} [{mark}]"
                )
            if res["needs_redundant_cue"]:
                print("  Recomendacion: imprescindible usar icono/etiqueta/patron adicional (SC 1.4.1).")
        return 0

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
