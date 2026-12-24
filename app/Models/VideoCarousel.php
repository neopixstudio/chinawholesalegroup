<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoCarousel extends Model
{
    protected $fillable = [
        'title',
        'youtube_url',
        'thumbnail',
        'order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $appends = ['thumbnail_url', 'youtube_id', 'embed_url'];

    /**
     * Extract the YouTube video ID from any YouTube URL format.
     */
    public function getYoutubeIdAttribute(): ?string
    {
        $url = $this->youtube_url;
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * Proper embed URL for iframes.
     */
    public function getEmbedUrlAttribute(): ?string
    {
        $id = $this->youtube_id;
        return $id ? "https://www.youtube.com/embed/{$id}?rel=0&modestbranding=1" : null;
    }

    /**
     * Thumbnail: custom upload URL, or auto YouTube thumbnail.
     */
    public function getThumbnailUrlAttribute(): string
    {
        if ($this->thumbnail) {
            return asset('storage/' . $this->thumbnail);
        }
        $id = $this->youtube_id;
        return $id
            ? "https://img.youtube.com/vi/{$id}/hqdefault.jpg"
            : 'https://placehold.co/600x340/e2e8f0/94a3b8?text=Video';
    }
}
