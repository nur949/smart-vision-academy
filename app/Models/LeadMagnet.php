<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

/** A free download (MCQ set, guide PDF) given in exchange for a phone number. */
class LeadMagnet extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'download_count' => 'integer'];

    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }

    /** Absolute path of the private file, only when it really sits inside storage/app/private. */
    public function filePath(): ?string
    {
        if (! $this->file || ! str_starts_with($this->file, 'private/')) {
            return null;
        }
        $path = realpath(storage_path('app/'.$this->file));
        $root = realpath(storage_path('app/private'));

        return $path && $root && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path) ? $path : null;
    }
}
