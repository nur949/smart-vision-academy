<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FeedSource extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'auto_publish' => 'boolean',
        'is_active' => 'boolean',
        'last_fetched_at' => 'datetime',
    ];

    public const TYPES = [
        'rss' => 'RSS or Atom feed',
        'html' => 'HTML notice list page',
    ];

    public function notices()
    {
        return $this->hasMany(GovNotice::class);
    }

    public static function adminRules(Request $request): array
    {
        return [
            'url' => 'required|url:http,https|max:500',
            'link_pattern' => 'nullable|string|max:200|required_if:type,html',
        ];
    }
}
