<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogCategory extends Model
{
    protected $guarded = [];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function posts()
    {
        return $this->hasMany(BlogPost::class);
    }

    public function url(): string
    {
        return $this->country->url('blog/category/' . $this->slug);
    }
}
