<?php

namespace App\Http\Requests;

use App\Models\Contact;
use Illuminate\Foundation\Http\FormRequest;

class ProfessionalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // only allow updates if the user is logged in
        return backpack_auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $rules = [
             'professions' => 'required',
            'inner_roles' => 'required_if:professions,-3,-2,-1',
        ];

        if (backpack_user()?->organization_id !== null) {
            $rules['contact'] = ['bail', 'nullable', 'integer', function ($attribute, $value, $fail) {
                if (!Contact::query()->whereKey($value)->exists()) {
                    $fail('Ընտրված գրառումը ձեր կազմակերպությանը չի պատկանում։');
                }
            }];
        }

        return $rules;
    }

    /**
     * Get the validation attributes that apply to the request.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            //
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'required_if' => 'Պարտադիր է լրացման համար։',
        ];
    }
}
