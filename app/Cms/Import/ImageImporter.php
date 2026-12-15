<?php

namespace App\Cms\Import;

use App\Models\Media;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copies images from the old WordPress site into the media library.
 *
 * Only files from the site the export came from are fetched (never any host
 * named inside a post), and never from private or reserved addresses, so an
 * export cannot be used to make the server call into its own network.
 * Anything that cannot be fetched keeps its original URL.
 */
class ImageImporter
{
    private const MAX_BYTES = 15 * 1024 * 1024;

    private const MAX_REDIRECTS = 3;

    private const TYPES = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];

    private string $host = '';

    private ?int $userId = null;

    /** @var array<string, string|null> source URL => local URL (null: could not be copied) */
    private array $done = [];

    /** @var array<string, string> source URL => why it was not copied */
    public array $failed = [];

    public int $copied = 0;

    public function for(string $siteHost, ?int $userId): self
    {
        $this->host = $siteHost;
        $this->userId = $userId;

        return $this;
    }

    /** Local URL of the copied image, or null when it is not on the old site or could not be copied. */
    public function import(string $url): ?string
    {
        if (! array_key_exists($url, $this->done)) {
            $this->done[$url] = $this->isOldSite($url) ? $this->fetch($url) : null;
        }

        return $this->done[$url];
    }

    private function fetch(string $url): ?string
    {
        try {
            $body = $this->download($url);

            $info = @getimagesizefromstring($body);
            if (! $info || ! isset(self::TYPES[$info[2]])) {
                return $this->fail($url, 'not a JPG, PNG, GIF or WebP image');
            }

            $name = basename((string) parse_url($url, PHP_URL_PATH));
            $size = strlen($body);

            $existing = Media::where('original_name', Str::limit($name, 250, ''))->where('size', $size)->where('type', 'image')->first();
            if ($existing) {
                return $this->copied($existing);
            }

            $slug = Str::slug(pathinfo($name, PATHINFO_FILENAME)) ?: 'image';
            $path = 'media/' . now()->format('Y/m') . '/' . $slug . '-' . Str::lower(Str::random(8)) . '.' . self::TYPES[$info[2]];
            Storage::disk('public')->put($path, $body);

            return $this->copied(Media::create([
                'user_id' => $this->userId,
                'type' => 'image',
                'disk' => 'public',
                'path' => $path,
                'original_name' => Str::limit($name, 250, ''),
                'mime_type' => $info['mime'],
                'size' => $size,
                'width' => $info[0],
                'height' => $info[1],
            ]));
        } catch (Throwable $e) {
            return $this->fail($url, Str::limit($e->getMessage(), 120));
        }
    }

    private function copied(Media $media): string
    {
        $this->copied++;

        return $media->url;
    }

    private function fail(string $url, string $reason): ?string
    {
        $this->failed[$url] = $reason;

        return null;
    }

    private function download(string $url): string
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            if (! $this->isOldSite($url) || ! $this->hostIsPublic((string) parse_url($url, PHP_URL_HOST))) {
                throw new \RuntimeException('address not allowed');
            }

            $response = Http::timeout(20)->withOptions(['allow_redirects' => false])->accept('image/*')->get($url);

            if ($response->redirect() && $response->header('Location') !== '') {
                $url = $this->absolute($response->header('Location'), $url);
                continue;
            }
            if (! $response->successful()) {
                throw new \RuntimeException('HTTP ' . $response->status());
            }
            $body = $response->body();
            if (strlen($body) > self::MAX_BYTES) {
                throw new \RuntimeException('larger than 15 MB');
            }

            return $body;
        }

        throw new \RuntimeException('too many redirects');
    }

    private function isOldSite(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = WordPressExport::hostOf($url);

        return in_array($scheme, ['http', 'https'], true)
            && $host !== '' && $this->host !== ''
            && ($host === $this->host || str_ends_with($host, '.' . $this->host));
    }

    /** Overridable so tests need no DNS. */
    protected function hostIsPublic(string $host): bool
    {
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private function absolute(string $location, string $from): string
    {
        if (preg_match('~^https?://~i', $location)) {
            return $location;
        }
        $parts = parse_url($from);
        $origin = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');

        return $origin . ($location[0] === '/' ? $location : '/' . $location);
    }
}
