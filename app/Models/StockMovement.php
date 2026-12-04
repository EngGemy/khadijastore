<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $guarded = [];

    public const TYPE_ADJUST = 'adjust';

    public const TYPE_DEDUCT = 'deduct';

    public const TYPE_RESTORE = 'restore';

    public const TYPE_RESTOCK = 'restock';

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_ADJUST => 'تعديل يدوي',
            self::TYPE_DEDUCT => 'خصم طلب',
            self::TYPE_RESTORE => 'إرجاع مخزون',
            self::TYPE_RESTOCK => 'إضافة كمية',
            default => $this->type,
        };
    }
}
