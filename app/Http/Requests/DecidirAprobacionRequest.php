<?php

namespace App\Http\Requests;

use App\Enums\DecisionAprobacion;
use App\Models\Solicitud;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecidirAprobacionRequest extends FormRequest
{
    public const MOTIVOS_RECHAZO = [
        'Score crediticio insuficiente',
        'Capacidad de pago insuficiente (ratio cuota/ingreso alto)',
        'Documentación inconsistente o no verificable',
        'Política de riesgo del producto',
        'Antecedentes negativos en central de riesgos',
    ];

    public function authorize(): bool
    {
        /** @var Solicitud $solicitud */
        $solicitud = $this->route('solicitud');

        return $this->user()?->can('decidir', $solicitud) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(DecisionAprobacion::class)],
            'comentario' => ['required', 'string', 'min:10', 'max:1500'],
            'motivo_rechazo' => [
                Rule::requiredIf(fn (): bool => $this->input('decision') === DecisionAprobacion::Rechazar->value),
                'nullable',
                'string',
                'max:120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comentario.required' => 'El comentario técnico es obligatorio para sustentar la decisión.',
            'comentario.min' => 'El comentario debe tener al menos 10 caracteres.',
            'motivo_rechazo.required' => 'Debes seleccionar un motivo tipificado al rechazar una solicitud.',
        ];
    }
}
