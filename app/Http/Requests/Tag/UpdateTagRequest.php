<?php

declare(strict_types=1);

namespace App\Http\Requests\Tag;

use App\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tag = $this->route('tag');
        $id = $tag instanceof Tag ? $tag->id : $tag;

        return [
            'name' => ['required', 'string', 'min:2', 'max:255', Rule::unique('tags', 'name')->ignore($id)],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('tags', 'slug')->ignore($id)],
            'color' => ['nullable', 'string', 'max:32'],
        ];
    }
}
