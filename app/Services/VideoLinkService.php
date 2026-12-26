<?php

namespace App\Services;

use App\Enums\VideoProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class VideoLinkService
{
    private const YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

    private const TIKTOK_HOSTS = ['tiktok.com', 'www.tiktok.com', 'm.tiktok.com'];

    private const TIKTOK_SHORT_HOSTS = ['vt.tiktok.com', 'vm.tiktok.com'];

    private const MAX_REDIRECTS = 3;

    /**
     * Read a YouTube or TikTok link into the data needed to embed it.
     * TikTok share links are followed, but only while they stay on TikTok.
     *
     * @return array{provider: VideoProvider, id: string, is_vertical: bool}|null
     */
    public static function parse(string $url): ?array
    {
        return once(fn (): ?array => self::read(trim($url), self::MAX_REDIRECTS));
    }

    /**
     * @return array{provider: VideoProvider, id: string, is_vertical: bool}|null
     */
    private static function read(string $url, int $redirectsLeft): ?array
    {
        if (! preg_match('#^https?://#i', $url)) {
            $url = "https://{$url}";
        }

        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['host'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';

        if ($host === 'youtu.be') {
            return self::youtube(trim($path, '/'), false);
        }

        if (in_array($host, self::YOUTUBE_HOSTS, true)) {
            if (preg_match('#^/(shorts|embed|live)/([^/]+)#', $path, $matches)) {
                return self::youtube($matches[2], $matches[1] === 'shorts');
            }

            parse_str($parts['query'] ?? '', $query);
            $videoId = $query['v'] ?? null;

            return $path === '/watch' && is_string($videoId) ? self::youtube($videoId, false) : null;
        }

        $isTikTok = in_array($host, self::TIKTOK_HOSTS, true);

        if ($isTikTok && preg_match('#^/(?:@[^/]*/video|player/v1|embed/v2)/(\d{5,25})(?:/|$)#', $path, $matches)) {
            return ['provider' => VideoProvider::TIKTOK, 'id' => $matches[1], 'is_vertical' => true];
        }

        if (in_array($host, self::TIKTOK_SHORT_HOSTS, true) || ($isTikTok && str_starts_with($path, '/t/'))) {
            $target = $redirectsLeft > 0 ? self::redirectTarget("https://{$host}{$path}") : null;

            return $target !== null ? self::read($target, $redirectsLeft - 1) : null;
        }

        return null;
    }

    /**
     * @return array{provider: VideoProvider, id: string, is_vertical: bool}|null
     */
    private static function youtube(string $videoId, bool $isVertical): ?array
    {
        if (! preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId)) {
            return null;
        }

        return ['provider' => VideoProvider::YOUTUBE, 'id' => $videoId, 'is_vertical' => $isVertical];
    }

    private static function redirectTarget(string $url): ?string
    {
        try {
            $response = Http::timeout(5)->withoutRedirecting()->get($url);
        } catch (ConnectionException) {
            return null;
        }

        $location = $response->header('Location');

        return $response->redirect() && str_starts_with($location, 'http') ? $location : null;
    }
}
