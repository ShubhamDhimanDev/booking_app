<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'content_updated_at' => 'datetime',
        'show_toc' => 'boolean',
        'allow_comments' => 'boolean',
        'noindex' => 'boolean',
    ];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function category()
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function author()
    {
        return $this->belongsTo(BlogAuthor::class, 'blog_author_id');
    }

    public function tags()
    {
        return $this->belongsToMany(BlogTag::class, 'blog_post_tag')->orderBy('name');
    }

    public function sections()
    {
        return $this->hasMany(BlogPostSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function comments()
    {
        return $this->hasMany(BlogComment::class);
    }

    /** Publicly visible: published and its publish time has arrived. */
    public function scopeLive($query)
    {
        return $query->where('blog_posts.status', 'published')->where('blog_posts.published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    /** draft | scheduled | published */
    public function state(): string
    {
        if ($this->status !== 'published') {
            return 'draft';
        }

        return $this->isLive() ? 'published' : 'scheduled';
    }

    public function url(): string
    {
        return $this->country->url('blog/' . $this->slug);
    }

    public function canonical(): string
    {
        return $this->canonical_url ?: $this->url();
    }

    public function summary(): string
    {
        return $this->excerpt ?: Str::limit(trim(strip_tags((string) $this->lead)), 160);
    }

    /** Date shown as "Updated": only when it is a later day than publishing. */
    public function updatedOn()
    {
        $updated = $this->content_updated_at;

        return $updated && $this->published_at && $updated->gt($this->published_at) && ! $updated->isSameDay($this->published_at)
            ? $updated
            : null;
    }

    /** Record a real content edit (drives "Updated", dateModified and sitemap lastmod). */
    public function touchContent(): void
    {
        if ($this->isLive()) {
            $this->forceFill(['content_updated_at' => now()])->save();
        }
    }

    /** Replace the post's tags from a comma-separated string, creating new ones for its country. */
    public function syncTagNames(?string $csv): void
    {
        $ids = [];
        foreach (explode(',', (string) $csv) as $name) {
            $name = Str::limit(trim($name), 60, '');
            if ($name === '') {
                continue;
            }
            $ids[] = BlogTag::firstOrCreate(
                ['country_id' => $this->country_id, 'slug' => BlogTag::slugFor($name)],
                ['name' => $name]
            )->id;
        }
        $this->tags()->sync(array_unique($ids));
    }
}
