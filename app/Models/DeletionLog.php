<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DeletionLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'snapshot' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function subjectTypeLabel(): string
    {
        return match ($this->subject_type) {
            Order::class => 'طلب',
            Customer::class => 'عميل',
            default => class_basename($this->subject_type),
        };
    }
}
