<?php

namespace App\Models;

use App\Enums\SalesRequestStatus;
use App\Enums\SalesRequestType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'type' => SalesRequestType::class,
        'status' => SalesRequestStatus::class,
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /** Quick-pick times, shared by the dashboard chips and the website form. */
    public const PRESETS = [
        'now' => 'أقرب وقت',
        'hour' => 'بعد ساعة',
        'afternoon' => 'بعد الضهر',
        'evening' => 'بالليل',
        'tomorrow' => 'بكرة الصبح',
        'two_days' => 'بعد يومين',
    ];

    protected static function booted(): void
    {
        // completed_at follows the status, so reports never need a second field
        static::saving(function (SalesRequest $r) {
            if ($r->isDirty('status')) {
                $r->completed_at = $r->status === SalesRequestStatus::Done ? ($r->completed_at ?? now()) : null;
            }
        });
    }

    public static function presetAt(string $key): Carbon
    {
        return match ($key) {
            'hour' => now()->addHour(),
            'afternoon' => self::nextAt(16),
            'evening' => self::nextAt(20),
            'tomorrow' => now()->addDay()->setTime(10, 0),
            'two_days' => now()->addDays(2)->setTime(10, 0),
            default => now(),
        };
    }

    private static function nextAt(int $hour): Carbon
    {
        $at = now()->setTime($hour, 0);

        return $at->isPast() ? $at->addDay() : $at;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->where('status', SalesRequestStatus::Open);
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->open()->where('scheduled_at', '<', now());
    }

    public function scopeDueToday(Builder $q): Builder
    {
        return $q->open()->whereBetween('scheduled_at', [now(), now()->endOfDay()]);
    }

    public function isOverdue(): bool
    {
        return $this->status === SalesRequestStatus::Open && $this->scheduled_at?->isPast();
    }

    /** «متأخرة ساعتين» / «بعد 3 ساعات» / «اتعملت» — the one line the table shows. */
    public function dueLabel(): string
    {
        if ($this->status !== SalesRequestStatus::Open) {
            return $this->completed_at?->locale('ar')->diffForHumans() ?? '—';
        }
        if (! $this->scheduled_at) {
            return 'بدون موعد';
        }

        return $this->isOverdue()
            ? 'متأخرة '.$this->scheduled_at->locale('ar')->diffForHumans(null, true)
            : $this->scheduled_at->locale('ar')->diffForHumans();
    }

    public function dueColor(): string
    {
        return match (true) {
            $this->status !== SalesRequestStatus::Open => 'gray',
            $this->isOverdue() => 'danger',
            $this->scheduled_at?->isToday() => 'warning',
            default => 'info',
        };
    }

    /** Digits for wa.me — uses shared phone helpers (supports international). */
    public static function intlPhone(string $phone, ?string $countryCode = 'EG'): string
    {
        $country = detect_phone_country($phone) ?: ($countryCode ?: 'EG');

        return phone_wa($phone, $country)
            ?? ltrim(preg_replace('/\D/', '', $phone), '0+');
    }

    public static function waLink(string $phone, string $text = '', ?string $countryCode = 'EG'): string
    {
        return 'https://wa.me/'.self::intlPhone($phone, $countryCode).($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    public function getWhatsappUrlAttribute(): string
    {
        $name = $this->customer_name;
        $text = match ($this->type) {
            SalesRequestType::Consultation => "أهلًا {$name}، معاك سند. حابب نتكلم في استشارة عشان نرشح لك اللي يناسبك. إمتى يريحك؟",
            SalesRequestType::Call => "أهلًا {$name}، معاك سند. هكلمك في الميعاد اللي اتفقنا عليه.",
            SalesRequestType::FollowUp => "أهلًا {$name}، معاك سند. بطمّن على طلبك وأي حاجة محتاجها.",
        };

        return self::waLink($this->phone, $text, $this->country_code ?: 'EG');
    }
}
