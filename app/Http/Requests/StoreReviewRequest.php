<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function rules()
    {
        return [
            'comment' => ['nullable'],
            'rate' => ['in_array:1,5', 'nullable'],
        ];
    }

    public function authorize()
    {
        return true;
    }
}
