<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Поставить или снять отметку: «выучено» у вопроса, «пройден» у дня. */
class MarkRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['done' => ['required', 'boolean']];
    }
}
