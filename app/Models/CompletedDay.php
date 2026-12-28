<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Пройденный день учебного плана (номера недели и дня считаются с единицы). */
class CompletedDay extends Model
{
    protected $fillable = ['week', 'day'];
}
