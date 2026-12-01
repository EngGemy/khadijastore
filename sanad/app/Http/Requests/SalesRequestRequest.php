<?php

namespace App\Http\Requests;

use App\Enums\SalesRequestType;
use Illuminate\Validation\Rule;

/** Public «خلّينا نكلمك» form on the contact page. */
class SalesRequestRequest extends CheckoutRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->filled('order_code')) {
            $this->merge(['order_code' => strtoupper(trim((string) $this->input('order_code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(SalesRequestType::class)],
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'],
            'when' => ['required', Rule::in(['now', 'afternoon', 'evening', 'tomorrow'])],
            'order_code' => ['nullable', 'string', 'max:20', Rule::requiredIf(fn () => $this->input('type') === SalesRequestType::FollowUp->value), 'exists:orders,code'],
            'message' => ['nullable', 'string', 'max:500'],
            'website' => ['prohibited'], // honeypot
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'اختار نوع التواصل',
            'name.required' => 'اكتب اسمك',
            'name.min' => 'الاسم قصير أوي',
            'phone.required' => 'اكتب رقم موبايلك',
            'phone.regex' => 'رقم الموبايل لازم يكون 11 رقم ويبدأ بـ 010 أو 011 أو 012 أو 015',
            'when.required' => 'اختار الميعاد اللي يريحك',
            'order_code.required' => 'اكتب رقم الطلب اللي عايز تتابعه',
            'order_code.exists' => 'مش لاقيين الطلب ده، اتأكد من الرقم (زي SND-XXXXXX)',
        ];
    }
}
