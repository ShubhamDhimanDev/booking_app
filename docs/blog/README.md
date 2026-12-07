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

## Adding a section type

1. Add an entry to `app/Cms/BlogSectionTypes.php` (label, icon, `toc`, fields).
2. Add `resources/views/blog/sections/{type}.blade.php` (receives `$data`, `$anchor`, `$post`, `$country`).

The admin form is generated from the field definitions. Styles live in
`resources/views/blog/partials/styles.blade.php`. Tests: `tests/Feature/BlogTest.php`.
