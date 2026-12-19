<?php

namespace Tests\Unit;

use App\Models\Governorate;
use App\Models\Order;
use App\Support\ShippingCompanySlip;
use Tests\TestCase;

class ShippingCompanySlipTest extends TestCase
{
    public function test_it_builds_the_shipping_company_paste_text(): void
    {
        $order = new Order([
            'customer_name' => 'يوسف',
            'phone' => '01005167571',
            'country_code' => 'EG',
            'area' => 'السيوف',
            'address' => 'شارع بشر فارس عماره السابعيني الدور السادس',
            'notes' => 'التوصيل بعد ١ الضهر',
            'total' => 435,
        ]);
        $order->setRelation('governorate', new Governorate(['name' => 'الاسكندريه']));

        $this->assertSame(
            implode("\n", [
                '📌 اسم المستلم  يوسف',
                '📌 رقم الهاتف',
                '01005167571',
                '📌 عنوان   الاسكندريه السيوف شارع بشر فارس عماره السابعيني الدور السادس',
                'التوصيل بعد ١ الضهر',
                '📌 محتوى الشحنة أعشاب طبيه ',
                ' 435جنيه بالتوصيل.',
            ]),
            ShippingCompanySlip::text($order)
        );
    }

    public function test_it_includes_internal_and_shipping_notes_when_present(): void
    {
        $order = new Order([
            'customer_name' => 'منى',
            'phone' => '01100000000',
            'country_code' => 'EG',
            'address' => 'مدينة نصر',
            'notes' => 'اتصل قبل الوصول',
            'admin_notes' => 'الاستلام بعد المغرب',
            'shipped_note' => 'الباب الشمال',
            'total' => 200,
        ]);
        $order->setRelation('governorate', new Governorate(['name' => 'القاهرة']));

        $text = ShippingCompanySlip::text($order);

        $this->assertStringContainsString("اتصل قبل الوصول\nالاستلام بعد المغرب\nالباب الشمال", $text);
        $this->assertStringContainsString('200جنيه بالتوصيل.', $text);
    }
}
