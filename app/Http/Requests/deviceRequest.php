<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class deviceRequest extends FormRequest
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
            'status' => "nullable|in:online,offline,maintenance",
            'region' => "nullable|string|exists:locations,region",
            'country' => "nullable|string|exists:locations,country",
            'device_type' => 'nullable|in:hub,sensor,meter',
            'orderby' => 'nullable|in:desc,asc',
            'limit' => 'nullable|integer'
        ];
    }
}
