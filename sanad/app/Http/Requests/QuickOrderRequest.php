<?php

namespace App\Http\Requests;

class QuickOrderRequest extends CheckoutRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'variant_id' => ['required', 'exists:variants,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:20'],
            'address' => ['required', 'string', 'min:3', 'max:255'],
        ]);
    }
}
