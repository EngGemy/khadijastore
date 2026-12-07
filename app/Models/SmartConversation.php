<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartConversation extends Model
{
    protected $guarded = [];

    protected $casts = [
        'messages' => 'array',
        'meta' => 'array',
    ];

    public function appendMessage(string $role, string $content): self
    {
        $messages = $this->messages ?: [];
        $messages[] = ['role' => $role, 'content' => $content, 'at' => now()->toIso8601String()];
        $this->messages = $messages;
        $this->save();

        return $this;
    }
}