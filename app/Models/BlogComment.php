<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogComment extends Model
{
    public const STATUSES = ['pending', 'approved', 'spam'];

    protected $guarded = [];

    protected $casts = ['is_staff' => 'boolean'];

    public function post()
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at')->orderBy('id');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
