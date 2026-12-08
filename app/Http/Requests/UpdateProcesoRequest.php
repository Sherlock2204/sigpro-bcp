<?php

namespace App\Http\Requests;

use App\Models\Proceso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProcesoRequest extends FormRequest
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
        /** @var Proceso $proceso */
        $proceso = $this->route('proceso');

        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('procesos', 'codigo')->ignore($proceso->id)],
            'nombre' => ['required', 'string', 'max:160'],
            'categoria_id' => ['required', 'integer', Rule::exists('categorias_proceso', 'id')],
            'dominio_togaf' => ['required', 'string', Rule::in(['Negocio', 'Datos', 'Aplicaciones', 'Tecnología'])],
            'objetivo' => ['required', 'string', 'max:1000'],
            'descripcion' => ['nullable', 'string', 'max:3000'],
            'responsable_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'version' => ['required', 'string', 'max:20'],
            'estado' => ['required', 'string', Rule::in(['vigente', 'en_revision'])],
            'documento' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ];
    }
}
