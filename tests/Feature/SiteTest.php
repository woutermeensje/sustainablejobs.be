<?php

namespace Tests\Feature;

use App\Mail\AdminSignupMail;
use App\Mail\AdminVacancySubmittedMail;
use App\Mail\JobPostingPublishedMail;
use App\Mail\JobPostingReceivedMail;
use App\Mail\NewsletterConfirmationMail;
use App\Mail\VacancyResponseConfirmationMail;
use App\Mail\VacancyResponseMail;
use App\Mail\FavoriteVacanciesMail;
use App\Mail\AdminVacancyApplicationMail;
use App\Models\JobAlert;
use App\Models\NewsletterSubscriber;
use App\Models\Vacancy;
use App\Support\LocalizedSlug;
use App\Support\RegistrationGuard as Guard;
use App\Support\TranslationKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response([])]);
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
        config(['mail.admin_address' => 'admin@example.test']);
    }

    private function vacancy(array $attributes = []): Vacancy
    {
        return Vacancy::create($attributes + [
            'locale' => 'nl', 'package' => 'gratis', 'company_name' => 'Groen BV', 'title' => 'ESG-analist', 'location' => 'Gent',
            'specialism' => 'ESG Analyst', 'employment_types' => ['Full-time'], 'description' => '<p>Mooie baan</p>',
            'contact_first_name' => 'An', 'contact_last_name' => 'Peeters', 'contact_email' => 'an@groen.test', 'status' => Vacancy::STATUS_ONLINE,
        ]);
    }

    private function guard(): array
    {
        return [
            Guard::STARTED_AT_FIELD => Crypt::encryptString((string) now()->subMinute()->timestamp),
            Guard::MATH_FIELD => '5',
            Guard::MATH_TOKEN_FIELD => Crypt::encryptString('5|'.now()->timestamp),
        ];
    }

    private function posting(array $overrides = []): array
    {
        return $overrides + $this->guard() + [
            'package' => 'standaard', 'logo' => UploadedFile::fake()->image('logo.png', 200, 200), 'title' => 'Ecoloog', 'location' => 'Leuven',
            'employment_types' => ['Part-time'], 'description' => '<p>Tekst <script>alert(1)</script></p>', 'company_name' => 'Natuur VZW',
            'contact_first_name' => 'An', 'contact_last_name' => 'Peeters', 'contact_email' => 'An@Natuur.test', 'expires_at' => now()->addMonth()->format('Y-m-d'),
        ];
    }

    public static function pages(): array
    {
        $paths = [
            'nl', 'nl/tarieven', 'nl/contact', 'nl/vacature-plaatsen', 'nl/vacature-plaatsen/ontvangen', 'nl/job-alerts', 'nl/nieuwsbrief', 'nl/vacatures/klimaat',
            'fr', 'fr/tarifs', 'fr/contact', 'fr/publier-une-offre', 'fr/publier-une-offre/recue', 'fr/alertes-emploi', 'fr/newsletter', 'fr/emplois/climat',
        ];

        return array_combine($paths, array_map(fn ($p) => [$p], $paths));
    }

    #[DataProvider('pages')]
    public function test_pages_work_with_one_h1_and_a_canonical(string $path): void
    {
        $this->vacancy();
        $html = $this->get('/'.$path)->assertOk()->assertDontSee('Sustainablejobs.be.be')->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), $path);
        $this->assertStringContainsString('<link rel="canonical" href="'.url($path).'">', $html);
        $this->assertStringContainsString('hreflang="nl-BE"', $html);
        $this->assertStringContainsString('hreflang="fr-BE"', $html);
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $m);
        $this->assertLessThanOrEqual(160, mb_strlen(html_entity_decode($m[1])));
        $this->assertStringNotContainsString('…', $m[1], 'Metabeschrijving is afgekapt');
    }

    public function test_every_text_is_translated_and_slugs_are_unique(): void
    {
        foreach (['nl', 'fr'] as $locale) {
            $this->assertSame([], TranslationKeys::missing($locale));
            $slugs = LocalizedSlug::map('landings', $locale);
            $this->assertSame([], array_diff_assoc($slugs, array_unique($slugs)), "Dubbele slug in $locale");
        }
    }

    public function test_root_follows_browser_language(): void
    {
        $this->get('/', ['Accept-Language' => 'fr-BE,fr;q=0.9'])->assertRedirect('/fr');
        $this->get('/', ['Accept-Language' => 'de'])->assertRedirect('/nl');
    }

    public function test_search_and_filters(): void
    {
        $this->vacancy();
        $this->vacancy(['title' => 'Ecoloog', 'specialism' => 'Ecologist', 'location' => 'Luik', 'company_name' => 'Natuur VZW', 'employment_types' => ['Part-time']]);
        $this->vacancy(['title' => 'Verborgen', 'status' => Vacancy::STATUS_PENDING]);
        $this->vacancy(['title' => 'Verlopen', 'expires_at' => now()->subDay()]);

        $this->get('/nl')->assertSee('2 vacatures gevonden')->assertDontSee('Verborgen')->assertDontSee('Verlopen');
        $this->get('/nl?si_search=natuur')->assertSee('1 vacature gevonden')->assertSee('noindex');
        $this->get('/nl?si_location=Luik')->assertSee('1 vacature gevonden');
        $this->get('/nl?si_type[]=Full-time')->assertSee('1 vacature gevonden');
        $this->get('/nl/vacatures/ecologie')->assertSee('1 vacature gevonden');
        $this->get('/nl/vacatures/dierenwelzijn')->assertOk()->assertSee('noindex');
        $this->get('/nl/vacatures/ecology')->assertRedirect('/nl/vacatures/ecologie');
        $this->get('/nl/vacatures/bestaat-niet')->assertNotFound();
        $this->get('/nl/vacatures/bewaard?ids[]=1')->assertOk()->assertJsonPath('vacancies.0.company', 'Groen BV');
    }

    public function test_job_page_status_and_structured_data(): void
    {
        $vacancy = $this->vacancy();
        $this->get($vacancy->publicUrl())->assertOk()->assertSee('"@type":"JobPosting"', false)->assertSee('"addressCountry":"BE"', false);
        $this->get('/fr/emploi/'.$vacancy->routeSlug())->assertOk()->assertSee('<link rel="canonical" href="'.$vacancy->publicUrl('nl').'">', false);
        $this->get('/nl/vacature/oude-titel-'.$vacancy->id)->assertRedirect($vacancy->publicUrl());

        $vacancy->update(['status' => Vacancy::STATUS_OFFLINE]);
        $this->get($vacancy->publicUrl())->assertStatus(410);
        $vacancy->update(['status' => Vacancy::STATUS_PENDING]);
        $this->get($vacancy->publicUrl())->assertNotFound();
    }

    public function test_employer_posts_and_admin_approves(): void
    {
        $this->post('/nl/vacature-plaatsen', $this->posting())->assertSessionHasNoErrors()->assertRedirect('/nl/vacature-plaatsen/ontvangen');

        $vacancy = Vacancy::sole();
        $this->assertSame('pending', $vacancy->status);
        $this->assertSame('an@natuur.test', $vacancy->contact_email);
        $this->assertStringNotContainsString('script', $vacancy->description);
        Storage::disk('public')->assertExists($vacancy->logo_path);
        Mail::assertSent(JobPostingReceivedMail::class, fn ($m) => $m->hasTo('an@natuur.test'));

        $urls = [];
        Mail::assertSent(AdminVacancySubmittedMail::class, function ($m) use (&$urls) {
            $urls = [$m->approveUrl, $m->rejectUrl];

            return $m->hasTo('admin@example.test');
        });

        // Alleen openen (zoals een mailscanner doet) verandert niets.
        $this->get($urls[0])->assertOk()->assertSee('Zet vacature online');
        $this->assertSame('pending', $vacancy->fresh()->status);
        $this->post(strtok($urls[0], '?'))->assertForbidden();

        $this->post($urls[0])->assertRedirect();
        $this->assertTrue($vacancy->fresh()->isPublished());
        Mail::assertSent(JobPostingPublishedMail::class, 1);
        // Later alsnog op afwijzen klikken haalt een online vacature niet weg.
        $this->post($urls[1]);
        $this->assertTrue($vacancy->fresh()->isPublished());
        $this->get('/nl')->assertSee('Ecoloog');
    }

    public function test_posting_validation_and_free_limit(): void
    {
        $this->post('/nl/vacature-plaatsen', $this->guard())->assertSessionHasErrors(['package', 'logo', 'title', 'location', 'employment_types', 'description', 'company_name', 'contact_email']);
        $this->post('/nl/vacature-plaatsen', $this->posting(['description' => '<p><br></p>']))->assertSessionHasErrors('description');
        $this->post('/nl/vacature-plaatsen', $this->posting(['apply_url' => 'javascript:alert(1)']))->assertSessionHasErrors('apply_url');

        foreach (range(1, 3) as $i) {
            $this->vacancy(['contact_email' => 'an@natuur.test']);
        }
        $this->post('/nl/vacature-plaatsen', $this->posting(['package' => 'gratis']))->assertSessionHasErrors('package');
    }

    public function test_applying(): void
    {
        $vacancy = $this->vacancy();
        $url = '/nl/vacature/'.$vacancy->id.'/solliciteren';
        $data = $this->guard() + [
            'first_name' => 'Sanne', 'last_name' => 'De Vries', 'email' => 'Sanne@Example.test', 'phone' => '0470 12 34 56',
            'message' => 'Ik heb vijf jaar ervaring met rapportage.', 'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ];

        $this->post($url, $this->guard())->assertSessionHasErrors(['first_name', 'email', 'phone', 'message']);
        $this->post($url, [Guard::MATH_FIELD => '9'] + $data)->assertSessionHasErrors(Guard::MATH_FIELD);
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect($vacancy->publicUrl().'#apply');
        $this->post($url, $data)->assertSessionHasNoErrors();

        $application = $vacancy->responses()->sole();
        Storage::disk('local')->assertExists($application->cv_path);
        Mail::assertSent(VacancyResponseMail::class, 1);
        Mail::assertSent(VacancyResponseMail::class, fn ($m) => $m->hasTo('an@groen.test') && count($m->attachments()) === 1);
        Mail::assertSent(VacancyResponseConfirmationMail::class, fn ($m) => $m->hasTo('sanne@example.test'));

        $vacancy->update(['status' => Vacancy::STATUS_OFFLINE]);
        $this->post($url, $data)->assertNotFound();
    }

    public function test_job_alert_and_newsletter(): void
    {
        $alert = $this->guard() + ['first_name' => 'Luc', 'last_name' => 'Maes', 'email' => 'Luc@Example.test', 'specialisms' => ['Ecologist']];
        $this->post('/fr/alertes-emploi', $alert)->assertSessionHasNoErrors()->assertRedirect('/fr/alertes-emploi');
        $this->post('/nl/job-alerts', $alert)->assertSessionHasNoErrors();
        $this->assertSame('nl', JobAlert::sole()->locale);

        $signup = $this->guard() + ['first_name' => 'Luc', 'email' => 'luc@example.test'];
        $this->post('/fr/newsletter', $signup)->assertRedirect('/fr/newsletter');
        $this->post('/fr/newsletter', $signup)->assertRedirect('/fr/newsletter');
        $this->assertSame('fr', NewsletterSubscriber::sole()->locale);
        Mail::assertSent(NewsletterConfirmationMail::class, 1);
        Mail::assertSent(AdminSignupMail::class, 4);
    }

    public function test_bots_are_ignored(): void
    {
        $this->post('/nl/nieuwsbrief', [Guard::HONEYPOT_FIELD => 'x', 'first_name' => 'Bot', 'email' => 'bot@example.test'] + $this->guard())->assertRedirect();
        $this->assertSame(0, NewsletterSubscriber::count());
        Mail::assertNothingSent();
    }

    public function test_all_mails_render_in_both_languages(): void
    {
        $vacancy = $this->vacancy(['package' => 'standaard', 'expires_at' => now()->addMonth()]);
        $application = $vacancy->responses()->create(['first_name' => 'Sanne', 'last_name' => 'De Vries', 'email' => 's@example.test', 'phone' => '0470123456', 'message' => 'Hallo']);
        $subscriber = NewsletterSubscriber::create(['email' => 's@example.test', 'first_name' => 'Sanne', 'locale' => 'nl']);

        foreach (['nl' => 'Hoi', 'fr' => 'Bonjour'] as $locale => $greeting) {
            foreach ([new JobPostingReceivedMail($vacancy), new JobPostingPublishedMail($vacancy), new VacancyResponseConfirmationMail($application), new NewsletterConfirmationMail($subscriber)] as $mail) {
                $this->assertStringContainsString($greeting, $mail->locale($locale)->render());
            }
            (new VacancyResponseMail($application))->locale($locale)->render();
            (new FavoriteVacanciesMail(Vacancy::all()))->locale($locale)->render();
        }
        (new AdminVacancySubmittedMail($vacancy, 'https://a.test', 'https://b.test'))->render();
        (new AdminVacancyApplicationMail($application))->render();
        (new AdminSignupMail('Nieuwsbrief', 'Luc', 'l@example.test'))->render();
    }

    public function test_sitemap_robots_and_404(): void
    {
        $vacancy = $this->vacancy();
        $xml = $this->get('/sitemap.xml')->assertOk()->assertSee($vacancy->publicUrl('nl'))->assertSee(url('/fr/tarifs'))->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringNotContainsString($vacancy->publicUrl('fr'), $xml);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
        $this->get('/nl/bestaat-niet')->assertNotFound()->assertSee('Deze pagina is niet gevonden');
        $this->get('/fr/existe-pas')->assertNotFound()->assertSee('404')->assertDontSee('Deze pagina');
    }
}
