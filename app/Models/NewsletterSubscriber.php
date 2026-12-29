<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Aanmelding voor de nieuwsbrief, los van de job alerts. */
class NewsletterSubscriber extends Model
{
    protected $fillable = ['email', 'first_name', 'locale', 'unsubscribed_at'];

    protected function casts(): array
    {
        return ['unsubscribed_at' => 'datetime', 'bounced_at' => 'datetime'];
    }
}
