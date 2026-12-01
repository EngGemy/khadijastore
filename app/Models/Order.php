<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Observers\OrderObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status' => OrderStatus::class,
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $o) {
            $o->code ??= 'SND-'.strtoupper(Str::random(6));
        });

        static::updating(function (Order $o) {
            if ($o->isDirty('status')) {
                match ($o->status) {
                    OrderStatus::Confirmed => $o->confirmed_at ??= now(),
                    OrderStatus::Shipped => $o->shipped_at ??= now(),
                    OrderStatus::Delivered => $o->delivered_at ??= now(),
                    default => null,
                };
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function recalc(): void
    {
        $this->subtotal = (int) $this->items()->sum('line_total');
        $this->total = $this->subtotal + $this->shipping_fee;
        $this->saveQuietly();
    }

    /** Egyptian number in international form for wa.me / tel: links. */
    public function getPhoneIntlAttribute(): string
    {
        return '2'.ltrim(preg_replace('/\D/', '', $this->phone), '+');
    }

    /** Customer-facing WhatsApp text. The wording follows the current status. */
    public function whatsappMessage(): string
    {
        $items = $this->items->map(fn ($i) => "• {$i->product_name} ({$i->variant_name}) × {$i->qty}")->implode("\n");

        $head = match ($this->status) {
            OrderStatus::New => "استلمنا طلبك رقم {$this->code}، وهنتواصل معاك لتأكيده.",
            OrderStatus::Confirmed => "تم تأكيد طلبك رقم {$this->code} ✅",
            OrderStatus::Shipped => "طلبك رقم {$this->code} اتشحن وهو في الطريق ليك 🚚",
            OrderStatus::Delivered => "تم استلام طلبك رقم {$this->code} ✅ شكرًا إنك اخترت سند.",
            OrderStatus::Cancelled => "طلبك رقم {$this->code} اتلغى. لو محتاج مساعدة كلمنا.",
            OrderStatus::Returned => "تم تسجيل مرتجع طلبك رقم {$this->code}.",
        };

        $payment = $this->status === OrderStatus::Delivered ? '' : "\n(الدفع عند الاستلام)";

        return "أهلًا {$this->customer_name}، معاك سند.\n{$head}\n{$items}\nالإجمالي {$this->total} جنيه{$payment}";
    }

    public function getWhatsappUrlAttribute(): string
    {
        return 'https://wa.me/'.$this->phone_intl.'?text='.rawurlencode($this->whatsappMessage());
    }

    /** Data used to draw the order card image in the browser. */
    public function whatsappCardData(): array
    {
        $this->loadMissing(['items', 'governorate']);

        return [
            'code' => $this->code,
            'status' => $this->status->getLabel(),
            'date' => $this->created_at?->format('Y-m-d H:i'),
            'customer' => $this->customer_name,
            'phone' => $this->phone,
            'address' => implode('، ', array_filter([$this->governorate?->name, $this->area, $this->address])),
            'items' => $this->items->map(fn ($i) => [
                'name' => $i->product_name.' - '.$i->variant_name,
                'qty' => $i->qty,
                'total' => $i->line_total,
            ])->values()->all(),
            'subtotal' => $this->subtotal,
            'shipping' => $this->shipping_fee,
            'total' => $this->total,
            'message' => $this->whatsappMessage(),
            'wa_url' => $this->whatsapp_url,
        ];
    }
}
