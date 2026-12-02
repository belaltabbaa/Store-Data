<?php

namespace App\Http\Requests;

use App\Models\Details;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DetailFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => array_filter(['nullable', 'date_format:Y-m-d', $this->filled('from_date') ? 'after_or_equal:from_date' : null]),
            'date' => ['nullable', 'date_format:Y-m-d'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'request_type' => ['nullable', Rule::in(Details::REQUEST_TYPES)],
            'status' => ['nullable', Rule::in(Details::STATUSES)],
            'category' => ['nullable', Rule::in(Details::CATEGORIES)],
            'plate_number' => ['nullable', 'string', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
