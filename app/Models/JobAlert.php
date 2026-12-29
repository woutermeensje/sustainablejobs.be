<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Aanmelding voor job alerts, zonder account. Eén alert per e-mailadres. */
class JobAlert extends Model
{
    protected $fillable = ['email', 'first_name', 'last_name', 'locale', 'specialisms', 'unsubscribed_at'];

    protected function casts(): array
    {
        return ['specialisms' => 'array', 'unsubscribed_at' => 'datetime', 'bounced_at' => 'datetime'];
    }
}
