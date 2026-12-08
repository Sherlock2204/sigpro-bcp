<?php

namespace App\Http\Requests;

use App\Enums\Canal;
use App\Enums\TipoDocumento;
use App\Models\Producto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCanalDigitalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $producto = $this->input('producto_id')
            ? Producto::find($this->input('producto_id'))
            : null;

        $montoMin = $producto ? (float) $producto->monto_min : 100;
        $montoMax = $producto ? (float) $producto->monto_max : 500000;
        $plazoMax = $producto ? (int) $producto->plazo_max_meses : 120;

        $tipoDoc = (string) $this->input('tipo_documento', 'DNI');
        $regexDoc = $tipoDoc === TipoDocumento::Ruc->value
            ? 'regex:/^(10|20)\d{9}$/'
            : 'regex:/^\d{8}$/';

        return [
            // Campo trampa anti-bots: debe venir vacío
            'website' => ['nullable', 'max:0'],
            'canal' => ['required', Rule::in([Canal::Web->value, Canal::Movil->value])],
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'documento' => ['required', 'string', $regexDoc],
            'nombres' => ['required', 'string', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'ingreso_mensual' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'score_crediticio' => ['nullable', 'integer', 'min:300', 'max:999'],
            'producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->where('activo', true)],
            'monto' => ['required', 'numeric', "min:{$montoMin}", "max:{$montoMax}"],
            'plazo_meses' => ['required', 'integer', 'min:1', "max:{$plazoMax}"],
            'documentos_completos' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'documento.regex' => 'El DNI debe tener 8 dígitos y el RUC 11 dígitos iniciando en 10 o 20.',
            'website.max' => 'Solicitud bloqueada por validación anti-bots.',
        ];
    }
}
