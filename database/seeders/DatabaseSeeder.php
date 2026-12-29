<?php

namespace Database\Seeders;

use App\Models\Vacancy;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Verzonnen vacatures om de site lokaal te bekijken; nooit in productie. */
    public function run(): void
    {
        if (! app()->isLocal()) {
            $this->command->warn('Voorbeeldvacatures worden alleen lokaal aangemaakt.');

            return;
        }

        foreach ([
            ['ESG-analist', 'ESG Analyst', 'Gent', 51.0538, 3.7250, ['Full-time'], 'nl'],
            ['Adviseur energietransitie', 'Energy Transition Advisor', 'Antwerpen', 51.2211, 4.3997, ['Full-time', 'Part-time'], 'nl'],
            ['Ecoloog', 'Ecologist', 'Leuven', 50.8793, 4.7009, ['Part-time'], 'nl'],
            ['Conseiller en économie circulaire', 'Circular Economy Specialist', 'Liège', 50.6451, 5.5736, ['Full-time'], 'fr'],
        ] as $i => [$title, $specialism, $location, $lat, $lng, $types, $locale]) {
            (new Vacancy())->forceFill([
                'locale' => $locale, 'package' => 'gratis', 'company_name' => 'Voorbeeldbedrijf '.($i + 1),
                'title' => $title, 'specialism' => $specialism, 'location' => $location, 'latitude' => $lat, 'longitude' => $lng,
                'employment_types' => $types, 'salary_min' => 3200, 'salary_max' => 4500, 'salary_period' => 'month',
                'description' => '<p>Dit is een voorbeeldvacature om de site lokaal te bekijken.</p>',
                'contact_first_name' => 'Test', 'contact_last_name' => 'Persoon', 'contact_email' => 'test@example.com',
                'status' => Vacancy::STATUS_ONLINE, 'published_at' => now()->subDays($i),
            ])->saveQuietly();
        }
    }
}
