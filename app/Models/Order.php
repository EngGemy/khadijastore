<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Observers\OrderObserver;
use App\Services\DeletionAuditor;
use App\Support\Currency;
use App\Support\ShippingCompanySlip;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'status' => OrderStatus::class,
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'discount_value' => 'integer',
        'discount' => 'integer',
        'subtotal' => 'integer',
        'shipping_fee' => 'integer',
        'total' => 'integer',
        'collected_amount' => 'integer',
        'collected_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Order $o) {
            if ($o->isForceDeleting()) {
                return;
            }
            DeletionAuditor::record($o);
        });

        static::creating(function (Order $o) {
            $o->code ??= 'SND-'.strtoupper(Str::random(6));
            $o->country_code = $o->country_code ?: 'EG';
            $o->currency = $o->currency ?: currency_code();
            $country = $o->country_code;
            if ($normalized = normalize_phone($o->phone, $country)) {
                $o->phone = $normalized;
            }
            if (filled($o->phone_alt) && ($n = normalize_phone($o->phone_alt, $country))) {
                $o->phone_alt = $n;
            }
            if (filled($o->whatsapp) && ($n = normalize_phone($o->whatsapp, $country))) {
                $o->whatsapp = $n;
            }
            $o->syncCollectionStamp();
        });

        static::updating(function (Order $o) {
            $country = $o->country_code ?: 'EG';
            if ($o->isDirty(['phone', 'country_code']) && ($normalized = normalize_phone($o->phone, $country))) {
                $o->phone = $normalized;
            }
            if ($o->isDirty(['phone_alt', 'country_code']) && filled($o->phone_alt) && ($n = normalize_phone($o->phone_alt, $country))) {
                $o->phone_alt = $n;
            }
            if ($o->isDirty(['whatsapp', 'country_code']) && filled($o->whatsapp) && ($n = normalize_phone($o->whatsapp, $country))) {
                $o->whatsapp = $n;
            }
            if ($o->isDirty('status')) {
                match ($o->status) {
                    OrderStatus::Confirmed => $o->confirmed_at ??= now(),
                    OrderStatus::Shipped => $o->shipped_at ??= now(),
                    OrderStatus::Delivered => $o->delivered_at ??= now(),
                    default => null,
                };
            }
            if ($o->isDirty(['collected_amount', 'collected_at'])) {
                $o->syncCollectionStamp();
            }
        });

        static::saved(function (Order $o) {
            if ($o->wasRecentlyCreated || $o->wasChanged([
                'phone', 'phone_alt', 'whatsapp', 'country_code',
                'customer_name', 'governorate_id', 'area', 'address',
            ])) {
                Customer::syncFromOrder($o);
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function usagePlans(): HasMany
    {
        return $this->hasMany(UsagePlan::class)->latest();
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->latest();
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
        $this->discount = $this->computeDiscountAmount($this->subtotal);
        $this->total = max(0, $this->subtotal - $this->discount) + (int) $this->shipping_fee;
        $this->saveQuietly();
    }

    /** مبلغ الخصم بالجنيه حسب النوع (نسبة أو ثابت) على المجموع الفرعي. */
    public function computeDiscountAmount(?int $subtotal = null): int
    {
        $subtotal ??= (int) $this->subtotal;
        $value = max(0, (float) ($this->discount_value ?? 0));

        if (($this->discount_type ?? 'percent') === 'fixed') {
            return (int) min($value, $subtotal);
        }

        return (int) round($subtotal * min($value, 100) / 100);
    }

    public function discountLabel(): string
    {
        $value = (float) ($this->discount_value ?? 0);
        if ($value <= 0 && (int) ($this->discount ?? 0) <= 0) {
            return 'خصم';
        }

        if (($this->discount_type ?? 'percent') === 'fixed') {
            return 'خصم';
        }

        $pct = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return 'خصم '.$pct.'%';
    }

    /** Digits for wa.me / tel: links («2010xxxxxxxxx»). Prefers dedicated WhatsApp. */
    public function getPhoneIntlAttribute(): string
    {
        $country = $this->country_code ?: 'EG';
        $source = filled($this->whatsapp) ? $this->whatsapp : $this->phone;

        return phone_wa($source, $country)
            ?? ltrim(preg_replace('/\D/', '', (string) $source), '0+');
    }

    public function getPhoneLocalAttribute(): ?string
    {
        return phone_display_local($this->phone, $this->country_code ?: 'EG');
    }

    /** Customer-facing WhatsApp text. The wording follows the current status. */
    public function whatsappMessage(): string
    {
        $items = $this->items->map(fn ($i) => "• {$i->product_name} ({$i->variant_name}) × {$i->qty}")->implode("\n");

        $head = match ($this->status) {
            OrderStatus::New => "استلمنا طلبك رقم {$this->code}، وهنتواصل معاك لتأكيده.",
            OrderStatus::Confirmed => "تم تأكيد طلبك رقم {$this->code} ✅",
            OrderStatus::Shipped => "طلبك رقم {$this->code} اتشحن وهو في الطريق ليك 🚚".$this->trackingWhatsappLine(),
            OrderStatus::Delivered => "تم استلام طلبك رقم {$this->code} ✅ شكرًا إنك اخترت سند.",
            OrderStatus::Cancelled => "طلبك رقم {$this->code} اتلغى. لو محتاج مساعدة كلمنا.",
            OrderStatus::Returned => "تم تسجيل مرتجع طلبك رقم {$this->code}.",
        };

        $payment = $this->status === OrderStatus::Delivered ? '' : "\n(الدفع عند الاستلام)";

        $unit = Currency::name($this->currency ?: 'EGP');

        return "أهلًا {$this->customer_name}، معاك سند.\n{$head}\n{$items}\nالإجمالي {$this->total} {$unit}{$payment}";
    }

    /** Extra shipping details appended to the shipped WhatsApp message. */
    public function trackingWhatsappLine(): string
    {
        $bits = array_filter([
            filled($this->carrier) ? 'شركة الشحن: '.$this->carrier : null,
            filled($this->tracking_number) ? 'رقم التتبع: '.$this->tracking_number : null,
            filled($this->shipped_note) ? $this->shipped_note : null,
        ]);

        return $bits ? "\n".implode("\n", $bits) : '';
    }

    public function getWhatsappUrlAttribute(): string
    {
        return 'https://wa.me/'.$this->phone_intl.'?text='.rawurlencode($this->whatsappMessage());
    }

    /** Ready-to-paste text for the shipping company. */
    public function shippingCompanyText(): string
    {
        return ShippingCompanySlip::text($this);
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
        $phone = normalize_phone($this->phone, $this->country_code ?: 'EG') ?? $this->phone;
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

    public function statusTimestamp(OrderStatus $status): ?Carbon
    {
        return match ($status) {
            OrderStatus::New => $this->created_at,
            OrderStatus::Confirmed => $this->confirmed_at,
            OrderStatus::Shipped => $this->shipped_at,
            OrderStatus::Delivered => $this->delivered_at,
            default => null,
        };
    }

    public function hasCollectionData(): bool
    {
        return $this->isCollected()
            || filled($this->collection_proof)
            || filled($this->collection_note);
    }

    public function isCollected(): bool
    {
        return (int) $this->collected_amount > 0;
    }

    public function syncCollectionStamp(): void
    {
        if ($this->isCollected()) {
            $this->collected_at ??= now();

            return;
        }

        $this->collected_amount = 0;
        $this->collected_at = null;
    }

    public function toggleCollection(): void
    {
        if ($this->isCollected()) {
            $this->applyCollection(['collected_amount' => 0]);

            return;
        }

        $this->applyCollection([
            'collected_amount' => (int) $this->total,
            'collected_at' => now(),
        ]);
    }

    /** @param  array{collected_amount?: mixed, collected_at?: mixed, collection_proof?: mixed, collection_note?: mixed}  $data */
    public function applyCollection(array $data): void
    {
        $proof = $data['collection_proof'] ?? $this->collection_proof;
        if (is_array($proof)) {
            $proof = collect($proof)->filter()->first();
        }

        $amount = (int) ($data['collected_amount'] ?? 0);

        $this->update([
            'collected_amount' => max(0, $amount),
            'collected_at' => $amount > 0 ? ($data['collected_at'] ?? $this->collected_at ?? now()) : null,
            'collection_proof' => $proof ?: null,
            'collection_note' => $data['collection_note'] ?? $this->collection_note,
        ]);
    }

    public function isShipped(): bool
    {
        return filled($this->shipped_at)
            || in_array($this->status, [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Returned], true);
    }

    public function shippingStateLabel(): string
    {
        return $this->isShipped() ? 'اتشحن' : 'لسه ما اتشحنش';
    }

    /** One sentence a staff member can scan, the way Amazon and Noon lead with order status. */
    public function fulfillmentHeadline(): string
    {
        return match ($this->status) {
            OrderStatus::New => 'طلب جديد، مستني تأكيد',
            OrderStatus::Confirmed => 'الطلب متأكد، جاهز للشحن',
            OrderStatus::Shipped => $this->isCollected() ? 'اتشحن وتم التحصيل' : 'اتشحن، ولم يتم التحصيل',
            OrderStatus::Delivered => $this->isCollected() ? 'اتسلّم وتم التحصيل' : 'اتسلّم، ولم يتم التحصيل',
            OrderStatus::Cancelled => 'الطلب ملغي',
            OrderStatus::Returned => 'الطلب مرتجع',
        };
    }

    public function deliveryLine(): string
    {
        return collect([$this->governorate?->name, $this->area, $this->address])->filter()->implode('، ');
    }

    public function collectionStateLabel(): string
    {
        if (! $this->isCollected()) {
            return $this->isShipped() ? 'لم يتم التحصيل' : 'التحصيل بعد الشحن';
        }

        return 'تم التحصيل '.money((int) $this->collected_amount, $this->currency);
    }

    public function collectionProofUrl(): ?string
    {
        return media_url($this->collection_proof);
    }

    /** @param  Builder<self>  $query */
    public function scopeShipped($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('shipped_at')
                ->orWhereIn('status', [
                    OrderStatus::Shipped->value,
                    OrderStatus::Delivered->value,
                    OrderStatus::Returned->value,
                ]);
        });
    }

    /** @param  Builder<self>  $query */
    public function scopeNotShipped($query)
    {
        return $query->whereNull('shipped_at')
            ->whereNotIn('status', [
                OrderStatus::Shipped->value,
                OrderStatus::Delivered->value,
                OrderStatus::Returned->value,
            ]);
    }

    /** @param  Builder<self>  $query */
    public function scopeCollected($query)
    {
        return $query->where('collected_amount', '>', 0);
    }

    /** @param  Builder<self>  $query */
    public function scopeAwaitingCollection($query)
    {
        return $query->shipped()->where(function ($q) {
            $q->whereNull('collected_amount')->orWhere('collected_amount', 0);
        });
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
            'discount' => (int) $this->discount,
            'discount_label' => $this->discountLabel(),
            'shipping' => $this->shipping_fee,
            'total' => $this->total,
            'message' => $this->whatsappMessage(),
            'wa_url' => $this->whatsapp_url,
        ];
    }
}
