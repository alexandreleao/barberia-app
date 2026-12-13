<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportKnowledgeArticle extends Model
{
    protected $fillable = [
        'title',
        'content',
        'category',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
