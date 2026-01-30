<?php

namespace App\Models;

use App\Enums\ComicStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Comic extends Model
{
    /** @use HasFactory<\Database\Factories\ComicFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'project_data',
        'status',
        'published_at',
        'rendered_path',
        'thumbnail_path',
    ];

    protected function casts(): array
    {
        return [
            'project_data' => 'array',
            'status' => ComicStatus::class,
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Comic $comic) {
            if (empty($comic->slug)) {
                $comic->slug = Str::slug($comic->title);
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ComicStatus::Published)
            ->orderByDesc('published_at');
    }

    public function scopeScheduledAndDue(Builder $query): Builder
    {
        return $query
            ->where('status', ComicStatus::Scheduled)
            ->where('published_at', '<=', now());
    }

    public function publish(): void
    {
        $this->update([
            'status' => ComicStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function schedule(\DateTimeInterface $at): void
    {
        $this->update([
            'status' => ComicStatus::Scheduled,
            'published_at' => $at,
        ]);
    }
}
