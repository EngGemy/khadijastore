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
            if ($normalized = normalize_eg_phone($o->phone)) {
                $o->phone = $normalized;
            }
        });

        static::updating(function (Order $o) {
            if ($o->isDirty('phone') && ($normalized = normalize_eg_phone($o->phone))) {
                $o->phone = $normalized;
            }
            if ($o->isDirty('status')) {
                match ($o->status) {
                    OrderStatus::Confirmed => $o->confirmed_at ??= now(),
                    OrderStatus::Shipped => $o->shipped_at ??= now(),
                    OrderStatus::Delivered => $o->delivered_at ??= now(),
                    default => null,
                };
            }
        });

        static::saved(function (Order $o) {
            if ($o->wasRecentlyCreated || $o->wasChanged(['phone', 'customer_name', 'governorate_id', 'area', 'address'])) {
                Customer::syncFromOrder($o);
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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

    /** Egyptian number for wa.me / tel: links («2010xxxxxxxxx»). */
    public function getPhoneIntlAttribute(): string
    {
        return eg_phone_wa($this->phone)
            ?? ('2'.ltrim(preg_replace('/\D/', '', (string) $this->phone), '0+'));
    }

    public function getPhoneLocalAttribute(): ?string
    {
        return eg_phone_local($this->phone);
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

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'quick' => 'طلب سريع',
            'manual' => 'المندوب',
            default => 'السلة',
        };
    }

    public function itemsSummary(int $limit = 1): string
    {
        $this->loadMissing('items');
        $items = $this->items;
        if ($items->isEmpty()) {
            return '—';
        }
        $first = $items->first();
        $head = trim($first->product_name.' '.$first->variant_name);
        $extra = $items->count() - 1;

        return $extra > 0 ? $head.' + '.$extra.' تاني' : $head;
    }

    public function firstItemImage(): ?string
    {
        $this->loadMissing(['items.variant.product.images']);
        $variant = $this->items->first()?->variant;
        if (! $variant) {
            return null;
        }

        return $variant->image_url ?: $variant->product?->cover;
    }

    /** Stats for the same customer/phone (excluding this order). */
    public function customerHistory(): array
    {
        $phone = normalize_eg_phone($this->phone) ?? $this->phone;
        $orders = static::query()
            ->when(
                $this->customer_id,
                fn ($q) => $q->where('customer_id', $this->customer_id),
                fn ($q) => $q->where('phone', $phone),
            )
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->id))
            ->get(['id', 'status', 'total']);

        $delivered = $orders->where('status', OrderStatus::Delivered)->count();
        $cancelled = $orders->where('status', OrderStatus::Cancelled)->count();
        $returned = $orders->where('status', OrderStatus::Returned)->count();

        return [
            'count' => $orders->count(),
            'delivered' => $delivered,
            'cancelled' => $cancelled,
            'returned' => $returned,
            'spent' => (int) $orders
                ->filter(fn (self $o) => in_array($o->status->value, OrderStatus::counted(), true))
                ->sum('total'),
            'repeat' => $delivered >= 2,
            'refused' => $returned > 0,
        ];
    }

    public function statusTimestamp(OrderStatus $status): ?\Illuminate\Support\Carbon
    {
        return match ($status) {
            OrderStatus::New => $this->created_at,
            OrderStatus::Confirmed => $this->confirmed_at,
            OrderStatus::Shipped => $this->shipped_at,
            OrderStatus::Delivered => $this->delivered_at,
            default => null,
        };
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
