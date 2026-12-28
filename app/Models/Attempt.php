<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attempt extends Model
{
    public const MODES = ['text', 'voice', 'code'];

    protected $fillable = ['question_id', 'mode', 'answer', 'score', 'feedback', 'missed'];

    protected function casts(): array
    {
        return ['missed' => 'array'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
