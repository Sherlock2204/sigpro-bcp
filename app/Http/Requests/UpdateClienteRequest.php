<?php

namespace App\Http\Requests;

use App\Enums\TipoDocumento;
use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Cliente $cliente */
        $cliente = $this->route('cliente');

        return $this->user()?->can('update', $cliente) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Cliente $cliente */
        $cliente = $this->route('cliente');
        $tipo = (string) $this->input('tipo_documento');

        $formatoDocumento = $tipo === TipoDocumento::Ruc->value
            ? 'regex:/^(10|20)\d{9}$/'
            : 'regex:/^\d{8}$/';

        return [
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'documento' => [
                'required',
                'string',
                $formatoDocumento,
                Rule::unique('clientes', 'documento')->ignore($cliente->id),
            ],
            'nombres' => ['required', 'string', 'max:160'],
            'razon_social' => ['nullable', 'string', 'max:180'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'ingreso_mensual' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'score_crediticio' => ['required', 'integer', 'min:300', 'max:999'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'documento.regex' => 'El DNI debe tener 8 dígitos numéricos y el RUC 11 dígitos iniciando en 10 o 20.',
            'documento.unique' => 'Ya existe un cliente registrado con este documento (maestro único MDM).',
        ];
    }
}
