<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateApartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // authorization handled in controller
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string',
            'governorate'   => 'sometimes|string|max:255',
            'city'          => 'sometimes|string|max:255',
            'rooms'         => 'sometimes|integer|min:1',
            'beds'          => 'sometimes|integer|min:1',
            'price_per_day' => 'sometimes|numeric|min:0',
            'description'   => 'sometimes|string',

            // images
            'images'        => 'sometimes|array',
            'images.*'      => 'image|mimes:jpg,jpeg,png,webp|max:2048',

            // optional: delete images by id
            'deleted_images'   => 'sometimes|array',
            'deleted_images.*' => 'integer|exists:images,id',
        ];
    }
}
