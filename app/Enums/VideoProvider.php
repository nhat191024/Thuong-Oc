<?php

namespace App\Enums;

enum VideoProvider: string
{
    case YOUTUBE = 'youtube';
    case TIKTOK = 'tiktok';

    public function embedUrl(string $videoId): string
    {
        return match ($this) {
            self::YOUTUBE => "https://www.youtube-nocookie.com/embed/{$videoId}?playsinline=1&rel=0",
            self::TIKTOK => "https://www.tiktok.com/player/v1/{$videoId}",
        };
    }
}
