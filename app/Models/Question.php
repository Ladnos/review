<?php

namespace App\Models;

use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Теоретический вопрос или практическое задание (см. type). */
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    public const LEVELS = ['junior', 'middle', 'senior'];

    public const TYPES = ['theory', 'code', 'review', 'design'];

    protected $fillable = [
        'category_id', 'key', 'type', 'title', 'question', 'answer', 'level', 'position',
        'minutes', 'source', 'lesson', 'origin', 'hints', 'rubric', 'files', 'run',
        'learned_at', 'box', 'due_at', 'flag',
    ];

    protected function casts(): array
    {
        return [
            'learned_at' => 'datetime',
            'due_at' => 'datetime',
            'origin' => 'array',
            'hints' => 'array',
            'rubric' => 'array',
            'files' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }
}
