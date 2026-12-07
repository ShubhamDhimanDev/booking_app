<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogPostSection extends Model
{
    protected $guarded = [];

    protected $casts = [
        'content' => 'array',
        'is_visible' => 'boolean',
    ];

    public function post()
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }
}
