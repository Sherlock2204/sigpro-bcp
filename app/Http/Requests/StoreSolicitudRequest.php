<?php

namespace App\Http\Requests;

use App\Enums\Canal;
use App\Enums\TipoDocumento;
use App\Models\Producto;
use App\Models\Solicitud;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Solicitud::class) ?? false;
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

        $tieneClienteId = ! empty($this->input('cliente_id'));
        $tipoDoc = (string) $this->input('cliente.tipo_documento', 'DNI');
        $regexDoc = $tipoDoc === TipoDocumento::Ruc->value
            ? 'regex:/^(10|20)\d{9}$/'
            : 'regex:/^\d{8}$/';

        return [
            'cliente_id' => ['nullable', 'integer', Rule::exists('clientes', 'id')],
            'cliente' => [$tieneClienteId ? 'nullable' : 'required', 'array'],
            'cliente.tipo_documento' => [$tieneClienteId ? 'nullable' : 'required', Rule::enum(TipoDocumento::class)],
            'cliente.documento' => [
                $tieneClienteId ? 'nullable' : 'required',
                'string',
                $regexDoc,
            ],
            'cliente.nombres' => [$tieneClienteId ? 'nullable' : 'required', 'string', 'max:160'],
            'cliente.razon_social' => ['nullable', 'string', 'max:180'],
            'cliente.telefono' => ['nullable', 'string', 'max:30'],
            'cliente.email' => ['nullable', 'email', 'max:160'],
            'cliente.direccion' => ['nullable', 'string', 'max:255'],
            'cliente.ingreso_mensual' => [$tieneClienteId ? 'nullable' : 'required', 'numeric', 'min:0', 'max:1000000'],
            'cliente.score_crediticio' => ['nullable', 'integer', 'min:300', 'max:999'],
            'producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->where('activo', true)],
            'canal' => ['required', Rule::enum(Canal::class)],
            'agencia_id' => ['nullable', 'integer', Rule::exists('agencias', 'id')],
            'monto' => ['required', 'numeric', "min:{$montoMin}", "max:{$montoMax}"],
            'plazo_meses' => ['required', 'integer', 'min:1', "max:{$plazoMax}"],
            'documentos_declarados' => ['nullable', 'array'],
            'documentos_declarados.*' => ['string', 'max:120'],
            'archivos' => ['nullable', 'array'],
            'archivos.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'archivos_tipos' => ['nullable', 'array'],
            'archivos_tipos.*' => ['string', 'max:120'],
            'enviar_ahora' => ['boolean'],
            'comentario_inicial' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cliente.documento.regex' => 'El DNI debe tener 8 dígitos y el RUC 11 dígitos iniciando en 10 o 20.',
            'monto.min' => 'El monto está por debajo del mínimo permitido por el producto seleccionado.',
            'monto.max' => 'El monto excede el máximo permitido por el producto seleccionado.',
            'plazo_meses.max' => 'El plazo excede el máximo permitido por el producto seleccionado.',
        ];
    }
}
