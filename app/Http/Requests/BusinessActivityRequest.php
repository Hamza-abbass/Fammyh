<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BusinessActivityRequest extends FormRequest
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
        $activityId = $this->route('business_activity')?->id;
        
        return [
            'name'        => 'required|string|max:255',
            'code'        => 'required|string|max:50|unique:business_activities,code,' . $activityId,
            'description' => 'nullable|string',
        ];
    }
}
