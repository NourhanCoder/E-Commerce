<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DiscountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('admin-control');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $discount = $this->route('discount'); // null when creating

        return [
            'product_id' => ['required', 'exists:products,id'],
            'percentage' => ['required', 'numeric', 'min:1', 'max:90'],

            // A new discount cannot start in the past, but a running one can still be edited
            'start_date' => $discount
                ? ['required', 'date']
                : ['required', 'date', 'after_or_equal:today'],
            'end_date' => $discount
                ? ['required', 'date', 'after_or_equal:start_date']
                : ['required', 'date', 'after:start_date'],
        ];
    }
}
