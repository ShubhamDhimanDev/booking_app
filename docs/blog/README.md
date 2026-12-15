# Blog

Country-scoped blog built on the CMS. Admin: **Blog** in the sidebar.

## Setup

```
php artisan migrate
php artisan db:seed --class=BlogDemoSeeder   # optional: sample article as a draft on en-in
```

Add a header/footer link in **Countries → (country) → menu** pointing to `/{country}/blog`.

## URLs

| URL | What |
|---|---|
| `/{country}/blog` (`?q=` search) | Listing |
| `/{country}/blog/{slug}` | Post (`?preview=1` for admins: drafts and scheduled posts) |
| `/{country}/blog/category/{slug}`, `/tag/{slug}`, `/author/{slug}` | Filtered listings |
| `/{country}/blog/feed.xml` | RSS |
| `/sitemap-blog.xml` | Sitemap for all countries (submit in Search Console) |

`blog` is a reserved CMS page slug.

## How it behaves

- **Status**: draft or published. A published post with a future date is scheduled and appears by itself (no cron).
- **Updated date**: changes only when the content of a live post changes (title, intro, image, sections), not when SEO or publish settings change.
- **Slug change** on a live post leaves a 301 redirect from the old URL.
- **Copy to** duplicates a post (sections, tags, category) into any country as a draft. It is also how to reuse a layout.
- **Comments** are held for approval. Hidden honeypot field, 5 per minute per IP, more than two links = spam. Output is always escaped.
- **Generated automatically**: "On this page", breadcrumbs, reading time, related posts, meta/Open Graph tags, hreflang (same slug in another country) and JSON-LD.
- Section content is admin-authored and not sanitised, as with CMS pages.

## Importing from WordPress

Blog posts → **Import from WordPress** (pick the country first). In WordPress use Tools → Export → Posts and upload the `.xml` file (up to 100 MB; the server's `upload_max_filesize` / `post_max_size` must allow it too).

1. **Upload**: the file is checked and kept in `storage/app/blog-imports` for up to a day.
2. **Review**: choose which posts to bring in (posts whose slug already exists in that country are unticked) and the options: keep or force draft status, author matching, comments (none / approved / all), copy images, use the first image as the feature image, skip or update existing posts.
3. **Result**: a per-post report with links to edit.

What is converted: each `<h2>` starts a text section; a lone image, YouTube/Vimeo link or button link becomes an image / video / CTA section; everything else is cleaned HTML (scripts, forms, styles, classes and unknown iframes removed). Rank Math / Yoast title, description, canonical and noindex are mapped to the SEO fields. Links between imported posts are rewritten to the new `/{country}/blog/{slug}`. Dates keep the original publish time. Pingbacks and spam comments are never imported.

Images are downloaded only from the export's own site (never private or internal addresses, max 15 MB, real JPG/PNG/GIF/WebP only) into the media library; any that fail keep their old URL and are listed in the result. Old WordPress URLs are not redirected automatically (redirects only cover slug changes under `/blog`).

Code lives in `app/Cms/Import/` (`WordPressExport` reads the file, `WordPressContent` converts HTML to sections, `ImageImporter`, `BlogImporter`).

## Adding a section type

1. Add an entry to `app/Cms/BlogSectionTypes.php` (label, icon, `toc`, fields).
2. Add `resources/views/blog/sections/{type}.blade.php` (receives `$data`, `$anchor`, `$post`, `$country`).

The admin form is generated from the field definitions. Styles live in
`resources/views/blog/partials/styles.blade.php`. Tests: `tests/Feature/BlogTest.php`.
