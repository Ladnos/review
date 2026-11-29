<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['slug', 'name', 'position'];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
