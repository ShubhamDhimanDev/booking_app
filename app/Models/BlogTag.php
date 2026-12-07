<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BlogTag extends Model
{
    protected $guarded = [];

    public function posts()
    {
        return $this->belongsToMany(BlogPost::class, 'blog_post_tag');
    }

    /** Str::slug() is empty for non-Latin names (e.g. Hindi), so fall back to a stable hash. */
    public static function slugFor(string $name): string
    {
        return Str::slug($name) ?: 'tag-' . substr(md5(mb_strtolower($name)), 0, 8);
    }
}
