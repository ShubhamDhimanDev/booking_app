<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('blog_authors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('job_title')->nullable();
            $table->text('bio')->nullable();
            $table->string('photo')->nullable();
            $table->string('url')->nullable(); // "about" page
            $table->timestamps();
        });

        Schema::create('blog_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['country_id', 'slug']);
        });

        Schema::create('blog_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->timestamps();

            $table->unique(['country_id', 'slug']);
        });

        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blog_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('blog_author_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('title_highlight')->nullable(); // part of the title shown in gold
            $table->string('slug');
            $table->string('eyebrow')->nullable();
            $table->text('lead')->nullable();
            $table->text('excerpt')->nullable();
            $table->string('feature_image', 2048)->nullable();
            $table->string('feature_image_alt')->nullable();
            $table->string('cta_label')->nullable();
            $table->string('cta_url', 2048)->nullable();
            $table->string('status', 16)->default('draft'); // draft | published (future date = scheduled)
            $table->dateTime('published_at')->nullable();
            $table->dateTime('content_updated_at')->nullable(); // last real edit after going live
            $table->boolean('show_toc')->default(true);
            $table->boolean('allow_comments')->default(true);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();

            $table->unique(['country_id', 'slug']);
            $table->index(['country_id', 'status', 'published_at']);
        });

        Schema::create('blog_post_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->longText('content')->nullable(); // json
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('blog_post_tag', function (Blueprint $table) {
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blog_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['blog_post_id', 'blog_tag_id']);
        });

        Schema::create('blog_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('blog_comments')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('email')->nullable(); // never shown publicly
            $table->text('body');
            $table->string('status', 16)->default('pending'); // pending | approved | spam
            $table->boolean('is_staff')->default(false);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        // Old slugs of published posts, so shared links keep working.
        Schema::create('blog_redirects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->string('old_slug');
            $table->timestamps();

            $table->unique(['country_id', 'old_slug']);
        });
    }

    public function down()
    {
        foreach (['blog_redirects', 'blog_comments', 'blog_post_tag', 'blog_post_sections', 'blog_posts', 'blog_tags', 'blog_categories', 'blog_authors'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
