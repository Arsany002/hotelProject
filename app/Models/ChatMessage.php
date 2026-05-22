<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $fillable = ['session_id', 'role', 'content', 'tool_calls', 'citations'];

    protected $casts = [
        'tool_calls' => 'array',
        'citations'  => 'array',
    ];
}
