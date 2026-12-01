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
        // accept Arabic digits and spaces / dashes in the phone
        $phone = strtr((string) $this->input('phone'), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '20') && strlen($phone) === 12) {
            $phone = '0'.substr($phone, 2);
        }
        $this->merge(['phone' => $phone]);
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
