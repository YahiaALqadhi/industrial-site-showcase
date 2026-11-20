<?php

namespace App\Http\Requests\Admin;

use App\Models\Inquiry;
use Illuminate\Foundation\Http\FormRequest;

class InquiryBulkDeleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('deleteAny', Inquiry::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'selected_inquiries' => ['required', 'array', 'min:1', 'max:100'],
            'selected_inquiries.*' => ['required', 'integer', 'min:1', 'distinct', 'exists:inquiries,id'],
        ];
    }
}
