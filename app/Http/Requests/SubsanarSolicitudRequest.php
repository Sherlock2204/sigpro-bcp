<?php

namespace App\Http\Requests;

use App\Models\Solicitud;
use Illuminate\Foundation\Http\FormRequest;

class SubsanarSolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Solicitud $solicitud */
        $solicitud = $this->route('solicitud');

        return $this->user()?->can('subsanar', $solicitud) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'comentario' => ['required', 'string', 'min:10', 'max:1000'],
            'marcar_documentos_completos' => ['boolean'],
            'archivos' => ['nullable', 'array'],
            'archivos.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'archivos_tipos' => ['nullable', 'array'],
            'archivos_tipos.*' => ['string', 'max:120'],
        ];
    }
}
