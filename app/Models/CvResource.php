<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class CvResource extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    public const GROUPS = [
        'bd_cv' => 'Bangladesh CV',
        'intl_cv' => 'International CV / Resume',
        'academic_cv' => 'Academic CV',
        'cover_letter' => 'Cover letter',
        'application_email' => 'Application email',
        'supporting_statement' => 'Supporting statement',
        'checklist' => 'Checklists',
        'website' => 'Useful websites',
    ];

    public const COSTS = ['free' => 'Free', 'paid' => 'Paid', 'free_and_paid' => 'Free and paid plans'];

    protected $casts = ['is_active' => 'boolean', 'last_checked_on' => 'date'];

    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }

    public function isExternal(): bool
    {
        return filled($this->external_url) && ! $this->word_file && ! $this->pdf_file;
    }
}
