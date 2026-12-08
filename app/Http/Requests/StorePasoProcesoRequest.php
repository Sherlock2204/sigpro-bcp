<?php

namespace App\Http\Requests;

use App\Models\Proceso;
use Illuminate\Foundation\Http\FormRequest;

class StorePasoProcesoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Proceso $proceso */
        $proceso = $this->route('proceso');

        return $this->user()?->can('update', $proceso) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'orden' => ['required', 'integer', 'min:1', 'max:99'],
            'nombre' => ['required', 'string', 'max:160'],
            'descripcion' => ['nullable', 'string', 'max:1500'],
            'rol_responsable' => ['required', 'string', 'max:60'],
            'entradas' => ['nullable', 'string', 'max:500'],
            'salidas' => ['nullable', 'string', 'max:500'],
            'sla_horas' => ['required', 'integer', 'min:0', 'max:720'],
            'automatizado' => ['boolean'],
            'situacion_as_is' => ['nullable', 'string', 'max:1000'],
            'mejora_to_be' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
