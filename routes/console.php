<?php

use App\Support\Localization;
use App\Support\TranslationKeys;
use Illuminate\Support\Facades\Artisan;

// Welke teksten nog geen vertaling hebben in lang/{taal}.json.
Artisan::command('translations:missing', function () {
    foreach (Localization::supported() as $locale) {
        $missing = TranslationKeys::missing($locale);
        $this->info($locale.': '.count($missing).' missing');
        foreach ($missing as $key) {
            $this->line('  '.$key);
        }
    }
})->purpose('List texts without a translation');
