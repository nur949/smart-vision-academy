<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class AnatomyModel extends Model
{
    use HasActive;

    public const SYSTEMS = [
        'skeletal' => 'Skeletal system',
        'muscular' => 'Muscular system',
        'cardiovascular' => 'Heart and blood vessels',
        'respiratory' => 'Respiratory system',
        'nervous' => 'Brain and nerves',
        'digestive' => 'Digestive system',
        'urinary' => 'Kidney and urinary tract',
        'reproductive' => 'Reproductive system',
        'endocrine' => 'Endocrine system',
        'senses' => 'Eye, ear and skin',
    ];

    // Only Sketchfab embed links are framed; anything else is ignored.
    public const EMBED_PATTERN = '#^https://sketchfab\.com/models/[a-f0-9]{32}/embed(\?[A-Za-z0-9=&_\-]*)?$#';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }

    public function systemLabel(): ?string
    {
        return $this->system ? (self::SYSTEMS[$this->system] ?? $this->system) : null;
    }

    public function embedSrc(): ?string
    {
        return preg_match(self::EMBED_PATTERN, (string) $this->embed_url) ? $this->embed_url : null;
    }
}
