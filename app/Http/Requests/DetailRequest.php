<?php

namespace App\Http\Requests;

use App\Models\Details;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'sender' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'request_type' => ['required', Rule::in(Details::REQUEST_TYPES)],
            'status' => ['required', Rule::in(Details::STATUSES)],
            'category' => ['required', Rule::in(Details::CATEGORIES)],
            'plate_number' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];

        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules['date'] = [$this->is('api/*') ? 'sometimes' : 'required', 'date_format:Y-m-d'];
        }

        return $rules;
    }
}
