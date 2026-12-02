<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Accept 01… / 201… / 00201… then validate as local 01…
        $local = eg_phone_local((string) $this->input('phone'))
            ?? preg_replace('/\D/', '', strtr((string) $this->input('phone'), [
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ]));
        $this->merge(['phone' => $local]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'],
            'governorate_id' => ['required', 'exists:governorates,id'],
            'area' => ['nullable', 'string', 'max:120'],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'website' => ['prohibited'], // honeypot
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اكتب اسمك',
            'name.min' => 'الاسم قصير أوي',
            'phone.required' => 'اكتب رقم موبايلك',
            'phone.regex' => 'رقم الموبايل لازم يكون 11 رقم ويبدأ بـ 010 أو 011 أو 012 أو 015',
            'governorate_id.required' => 'اختار المحافظة',
            'address.required' => 'اكتب العنوان علشان المندوب يوصلك',
            'address.min' => 'اكتب العنوان بتفصيل أكتر',
        ];
    }
}
