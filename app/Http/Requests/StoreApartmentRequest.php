<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreApartmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'governorate' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'rooms' => 'required|integer|min:1',
            'beds' => 'required|integer|min:1',
            'price_per_day' => 'required|numeric|min:0',
            'description' => 'required|string|min:10',
            'images' => 'required|array',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp',
        ];
    }
}
