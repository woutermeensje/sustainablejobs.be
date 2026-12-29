<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Sollicitatie via het formulier op de vacaturepagina. */
class VacancyResponse extends Model
{
    protected $fillable = ['first_name', 'last_name', 'email', 'phone', 'message', 'cv_path', 'cv_original_name'];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function hasCv(): bool
    {
        return $this->cv_path !== null && Storage::disk(config('filesystems.private_disk'))->exists($this->cv_path);
    }
}
