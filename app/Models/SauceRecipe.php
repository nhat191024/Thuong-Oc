<?php

namespace App\Models;

use App\Enums\VideoProvider;
use App\Services\VideoLinkService;
use Database\Factories\SauceRecipeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $name
 * @property string|null $video_url
 * @property VideoProvider|null $video_provider
 * @property string|null $video_id
 * @property bool $video_is_vertical
 * @property int $order
 */
class SauceRecipe extends Model implements HasMedia
{
    /** @use HasFactory<SauceRecipeFactory> */
    use HasFactory, InteractsWithMedia, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'video_url',
        'order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'video_provider' => VideoProvider::class,
            'video_is_vertical' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SauceRecipe $recipe): void {
            $recipe->order ??= (int) static::max('order') + 1;
        });

        static::saving(function (SauceRecipe $recipe): void {
            if (! $recipe->isDirty('video_url')) {
                return;
            }

            $video = filled($recipe->video_url) ? VideoLinkService::parse($recipe->video_url) : null;

            $recipe->video_provider = $video['provider'] ?? null;
            $recipe->video_id = $video['id'] ?? null;
            $recipe->video_is_vertical = $video['is_vertical'] ?? false;
        });
    }

    /**
     * Converted while uploading so the image shows without a queue worker.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this
            ->addMediaConversion('preview')
            ->fit(Fit::Max, 1080, 1080)
            ->nonQueued();
    }

    public function videoEmbedUrl(): ?string
    {
        return $this->video_provider && $this->video_id
            ? $this->video_provider->embedUrl($this->video_id)
            : null;
    }
}
