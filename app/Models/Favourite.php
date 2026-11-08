<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Something a learner marked as a favourite: a course, book, paper, free resource or post. */
class Favourite extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'favouritable_type', 'favouritable_id'];

    /** Route key => model, list heading and icon. Order is the order on the favourites page. */
    public const TYPES = [
        'course' => [Course::class, 'Courses', 'graduation'],
        'book' => [Book::class, 'Books', 'book'],
        'paper' => [Paper::class, 'Question bank papers', 'clipboard-check'],
        'resource' => [Resource::class, 'Free resources', 'file-text'],
        'career' => [CareerPost::class, 'Career posts', 'briefcase'],
        'blog' => [BlogPost::class, 'Blog posts', 'pen'],
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function favouritable()
    {
        return $this->morphTo();
    }

    public static function modelFor(string $type): ?string
    {
        return self::TYPES[$type][0] ?? null;
    }

    public static function typeOf(Model $item): ?string
    {
        foreach (self::TYPES as $key => [$class]) {
            if ($item instanceof $class) {
                return $key;
            }
        }

        return null;
    }

    /** Only items a visitor can open today, matching each detail page's own lookup. */
    public static function visible(string $type): Builder
    {
        return match ($type) {
            'course' => Course::active(),
            'book' => Book::active(),
            'paper' => Paper::listed(),
            'resource' => Resource::query(),
            'career' => CareerPost::active(),
            'blog' => BlogPost::published(),
        };
    }

    public static function has(?User $user, Model $item): bool
    {
        return $user !== null && self::where('user_id', $user->id)
            ->where('favouritable_type', $item->getMorphClass())
            ->where('favouritable_id', $item->getKey())
            ->exists();
    }

    /** Title, link and picture for one favourite row. */
    public static function present(string $type, Model $item): array
    {
        return match ($type) {
            'course' => ['title' => $item->label(), 'url' => $item->url(), 'image' => $item->thumbnail],
            'book' => ['title' => $item->title, 'url' => $item->url(), 'image' => $item->cover],
            'paper' => ['title' => $item->label(), 'url' => $item->url(), 'image' => null],
            'resource' => ['title' => $item->title, 'url' => $item->url(), 'image' => null],
            'career' => ['title' => $item->title, 'url' => route('career.show', $item->slug), 'image' => $item->image],
            'blog' => ['title' => $item->title, 'url' => $item->url(), 'image' => $item->cover],
        };
    }
}
