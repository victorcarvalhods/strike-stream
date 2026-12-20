<?php

declare(strict_types=1);

namespace App\Presentation\Http\Request;

use Hyperf\Validation\Request\FormRequest;

class StoreStrikeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'occurred_at' => ['required', 'date_format:Y-m-d\TH:i:s.vP'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'A latitude é obrigatória.',
            'latitude.numeric' => 'A latitude deve ser numérica.',
            'longitude.required' => 'A longitude é obrigatória.',
            'longitude.numeric' => 'A longitude deve ser numérica.',
            'occurred_at.required' => 'A data da ocorrência é obrigatória.',
            'occurred_at.date_format' => 'A data deve estar no formato ISO 8601 com milissegundos e fuso, como 2026-12-20T14:13:51.222-03:00.',
        ];
    }
}
