<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReporteFiltroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reportes.generar') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['nullable', Rule::in(['periodo', 'analista', 'canal', 'sbs'])],
            'agrupacion' => ['nullable', Rule::in(['dia', 'semana', 'mes'])],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'producto_id' => ['nullable', 'integer', Rule::exists('productos', 'id')],
            'canal' => ['nullable', Rule::in(['agencia', 'web', 'movil'])],
            'agencia_id' => ['nullable', 'integer', Rule::exists('agencias', 'id')],
            'analista_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filtrosNormalizados(): array
    {
        $user = $this->user();
        $esSoloAnalista = $user?->hasRole('Analista de Riesgos') && ! $user->can('solicitudes.ver_todas');

        return [
            'tipo' => (string) $this->input('tipo', 'periodo'),
            'agrupacion' => (string) $this->input('agrupacion', 'semana'),
            'desde' => (string) ($this->input('desde') ?: now()->subDays(29)->toDateString()),
            'hasta' => (string) ($this->input('hasta') ?: now()->toDateString()),
            'producto_id' => $this->input('producto_id') ?: null,
            'canal' => $this->input('canal') ?: null,
            'agencia_id' => $this->input('agencia_id') ?: null,
            'analista_id' => $esSoloAnalista ? $user->id : ($this->input('analista_id') ?: null),
        ];
    }
}
