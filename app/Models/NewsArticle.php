<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string|null $image_path
 * @property-read string|null $image_url
 */
class NewsArticle extends Model
{
    protected $appends = ['image_url'];

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'scope',
        'excerpt',
        'body',
        'source_name',
        'source_url',
        'image_path',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');
        $imageUrl = $publicDisk->url($this->image_path);

        if (config('filesystems.disks.public.driver') === 'local') {
            return parse_url($imageUrl, PHP_URL_PATH) ?: '/storage/'.ltrim($this->image_path, '/');
        }

        return $imageUrl;
    }
}
