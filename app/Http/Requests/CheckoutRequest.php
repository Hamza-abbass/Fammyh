<?php

namespace App\Http\Requests;

use App\Helpers\CheckOverSelling;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class CheckoutRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'details'       => 'nullable',
            'attachments'   => 'nullable',
            'draft'         => 'nullable|boolean',
            'attachments.*' => 'mimes:' . env('ATTACHMENT_EXTS', 'jpg,png,pdf,docx,xlsx,zip'),

            'date'         => 'required|date',
            'contact_id'   => 'nullable|integer',
            'warehouse_id' => 'required|exists:warehouses,id',
            'floor_id'     => 'nullable|exists:floors,id',
            'area_id'      => 'nullable|exists:areas,id',
            'sup_location' => 'nullable|string|max:255',
            'activity_id'  => 'nullable|exists:business_activities,id',
            'category_id' => 'nullable|exists:categories,id',
            'duration' => 'nullable|regex:/^([0-9]+):([0-5][0-9])$/',
            'reference'    => 'nullable|max:50|unique:checkouts,reference,' . optional($this->route('checkout'))->id,

            'items'                    => 'nullable|array',
            'items.*.id'               => 'nullable',
            'items.*.checkout_item_id' => 'nullable',
            'items.*.has_variants'     => 'nullable',
            'items.*.quantity'         => 'required_with:items|numeric',
            'items.*.old_quantity'     => 'nullable|numeric',
            'items.*.item_id'          => 'required_with:items|exists:items,id',
            'items.*.unit_id'          => 'nullable|exists:units,id',
            'items.*.variation_id'     => 'nullable|exists:variations,id',
            'items.*.selected'         => 'nullable|array|required_if:items.*.has_variants,1',
            'items.*.weight'           => 'nullable|numeric|required_if:items.*.track_weight,1',
        ];
    }

    public function withValidator($validator)
    {
        $validator->setImplicitAttributesFormatter(function ($attribute) {
            $attributes = explode('.', $attribute);
            if ($attributes[0] == 'items') {
                if ($attributes[2]) {
                    return __('Item') . ' ' . ((int) $attributes[1] + 1) . ' ' . __($attributes[2]) . ' ' . (isset($attributes[3]) ? ((int) $attributes[3] + 1) : '');
                }

                return __('Item') . ' ' . ((int) $attributes[1] + 1);
            } elseif ($attributes[0] == 'attachments') {
                return 'attachments ' . ((int) $attributes[1] + 1);
            }

            return $attributes;
        });
    }

    protected function passedValidation()
    {
        if (! $this->input('draft') && ! get_settings('over_selling') && $this->input('items')) {
            $error = (new CheckOverSelling())->check($this->input('items'), $this->input('warehouse_id'));
            if ($error) {
                throw ValidationException::withMessages($error);
            }
        }
    }


}
