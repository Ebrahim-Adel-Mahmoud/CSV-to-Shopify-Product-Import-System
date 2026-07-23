<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' =>
                'Please select a CSV file.',

            'file.file' =>
                'The uploaded file is invalid.',

            'file.mimes' =>
                'The file must be a CSV file.',

            'file.max' =>
                'The CSV file may not be larger than 10MB.',
        ];
    }
}