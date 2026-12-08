<?php

namespace App\Http\Requests;

use App\Models\Producto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $producto = $this->route('producto');

        return $producto instanceof Producto
            ? ($this->user()?->can('update', $producto) ?? false)
            : ($this->user()?->can('create', Producto::class) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $producto = $this->route('producto');
        $uniqueCodigo = Rule::unique('productos', 'codigo');
        if ($producto instanceof Producto) {
            $uniqueCodigo = $uniqueCodigo->ignore($producto->id);
        }

        return [
            'codigo' => ['required', 'string', 'max:30', $uniqueCodigo],
            'nombre' => ['required', 'string', 'max:120'],
            'tasa_referencial_anual' => ['required', 'numeric', 'min:0', 'max:200'],
            'sla_horas' => ['required', 'integer', 'min:1', 'max:720'],
            'monto_min' => ['required', 'numeric', 'min:100'],
            'monto_max' => ['required', 'numeric', 'gte:monto_min'],
            'plazo_max_meses' => ['required', 'integer', 'min:1', 'max:360'],
            'documentos_requeridos' => ['required', 'array', 'min:1'],
            'documentos_requeridos.*' => ['required', 'string', 'max:120'],
            'activo' => ['boolean'],
        ];
    }
}
