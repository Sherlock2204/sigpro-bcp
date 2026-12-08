<?php

namespace App\Http\Requests;

use App\Enums\CampoRegla;
use App\Enums\OperadorRegla;
use App\Enums\ResultadoMotor;
use App\Models\ReglaEvaluacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReglaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ReglaEvaluacion::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $grupoEditando = $this->route('grupo');

        return [
            'grupo' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9_-]+$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($grupoEditando): void {
                    $codigo = strtoupper((string) $value);
                    $query = ReglaEvaluacion::where('grupo', $codigo);
                    if ($grupoEditando !== null) {
                        $query->where('grupo', '!=', strtoupper((string) $grupoEditando));
                    }
                    if ($query->exists()) {
                        $fail("Ya existe un grupo de reglas con el código {$codigo}.");
                    }
                },
            ],
            'nombre' => ['required', 'string', 'max:160'],
            'resultado' => ['required', Rule::enum(ResultadoMotor::class)],
            'prioridad' => ['required', 'integer', 'min:1', 'max:999'],
            'activa' => ['boolean'],
            'condiciones' => ['required', 'array', 'min:1', 'max:8'],
            'condiciones.*.campo' => ['required', Rule::enum(CampoRegla::class)],
            'condiciones.*.operador' => ['required', Rule::enum(OperadorRegla::class)],
            'condiciones.*.valor' => ['required', 'string', 'max:120'],
        ];
    }
}
