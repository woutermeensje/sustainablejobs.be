<?php

namespace App\Models;

use App\Casts\RichTextCast;
use App\Services\LocationGeocoder;
use App\Support\Localization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Vacancy extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ONLINE = 'online';
    public const STATUS_OFFLINE = 'offline';
    public const STATUS_REJECTED = 'rejected';

    /** Zoveel gratis vacatures mag een werkgever (per e-mailadres) tegelijk online of in review hebben. */
    public const FREE_LIMIT = 3;

    public const SALARY_PERIODS = ['hour' => 'per hour', 'month' => 'per month', 'year' => 'per year'];

    /** Pakketten zoals op de tarievenpagina. */
    public const PACKAGES = [
        'gratis' => ['label' => 'Free job', 'price' => 'Free', 'free' => true],
        'standaard' => ['label' => 'Standard job', 'price' => '€275 excluding VAT', 'free' => false],
        'spotlight' => ['label' => 'Spotlight job', 'price' => '€375 excluding VAT', 'free' => false],
    ];

    protected $fillable = [
        'locale', 'package', 'company_name', 'website_url', 'logo_path', 'title', 'location', 'employment_types',
        'specialism', 'skills', 'hours_per_week', 'salary_min', 'salary_max', 'salary_period', 'description',
        'apply_url', 'contact_first_name', 'contact_last_name', 'contact_email', 'contact_phone', 'status',
        'published_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'employment_types' => 'array',
            'skills' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'description' => RichTextCast::class,
        ];
    }

    protected static function booted(): void
    {
        // Coördinaten bijwerken als de locatie verandert, voor zoeken binnen een straal.
        static::saving(function (Vacancy $vacancy): void {
            if ($vacancy->isDirty('location')) {
                $coordinates = app(LocationGeocoder::class)->geocode($vacancy->location);
                $vacancy->latitude = $coordinates['lat'] ?? null;
                $vacancy->longitude = $coordinates['lng'] ?? null;
            }
        });
    }

    public function responses(): HasMany
    {
        return $this->hasMany(VacancyResponse::class);
    }

    /** Publiek zichtbaar. Een verlopen vacature verdwijnt direct, zonder dat er een taak hoeft te draaien. */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_ONLINE)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_ONLINE
            && ($this->published_at === null || $this->published_at->lte(now()))
            && ($this->expires_at === null || $this->expires_at->gt(now()));
    }

    /** Hoeveel gratis vacatures dit e-mailadres nog mag plaatsen. */
    public static function freeJobsLeft(string $email): int
    {
        $used = static::query()
            ->where('contact_email', $email)
            ->where('package', 'gratis')
            ->whereIn('status', [self::STATUS_ONLINE, self::STATUS_PENDING])
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();

        return max(0, self::FREE_LIMIT - $used);
    }

    /**
     * Skills op gepubliceerde vacatures, met het aantal vacatures per skill.
     *
     * @return array<string, int>
     */
    public static function publishedSkillCounts(): array
    {
        return static::query()->published()->whereNotNull('skills')->pluck('skills')
            ->flatten()->filter()->countBy()
            ->sortKeys(SORT_NATURAL | SORT_FLAG_CASE)->sortDesc()->all();
    }

    /**
     * Spaties, dubbelingen en schrijfwijze gelijktrekken: bestaat "Canva" al, dan wordt "canva" dat ook.
     *
     * @param  array<int, mixed>  $skills
     * @return list<string>
     */
    public static function normalizeSkills(array $skills): array
    {
        $known = static::query()->whereNotNull('skills')->pluck('skills')->flatten()->filter()
            ->mapWithKeys(fn (string $skill) => [mb_strtolower($skill) => $skill]);

        return collect($skills)
            ->map(fn ($skill) => preg_replace('/\s+/u', ' ', trim((string) $skill)))
            ->filter()
            ->map(fn (string $skill) => $known[mb_strtolower($skill)] ?? $skill)
            ->unique(fn (string $skill) => mb_strtolower($skill))
            ->values()
            ->all();
    }

    public function salaryLabel(): ?string
    {
        if (! $this->salary_min && ! $this->salary_max) {
            return null;
        }

        $format = fn (int $amount) => '€ '.number_format($amount, 0, ',', '.');
        $period = isset(self::SALARY_PERIODS[$this->salary_period]) ? ' '.__(self::SALARY_PERIODS[$this->salary_period]) : '';

        return match (true) {
            $this->salary_min && $this->salary_max && $this->salary_min !== $this->salary_max => $format($this->salary_min).' - '.$format($this->salary_max),
            $this->salary_min && $this->salary_max => $format($this->salary_min),
            (bool) $this->salary_min => __('From :amount', ['amount' => $format($this->salary_min)]),
            default => __('Up to :amount', ['amount' => $format($this->salary_max)]),
        }.$period;
    }

    /** Dienstverbanden in de huidige taal, bijv. "Voltijds, Deeltijds". */
    public function employmentLabel(): ?string
    {
        return implode(', ', array_map(fn ($type) => __($type), array_filter((array) $this->employment_types))) ?: null;
    }

    public function packageLabel(): string
    {
        $package = self::PACKAGES[$this->package] ?? null;

        return $package ? __($package['label']).' ('.__($package['price']).')' : '-';
    }

    public function isFree(): bool
    {
        return self::PACKAGES[$this->package]['free'] ?? true;
    }

    public function anchorId(): string
    {
        return 'job-'.$this->id;
    }

    /** Functietitel en plaats, met het id achteraan: esg-analist-gent-12. */
    public function routeSlug(): string
    {
        $words = Str::slug(Str::limit(trim($this->title.' '.$this->location), 80, ''));

        return ($words === '' ? 'job' : $words).'-'.$this->id;
    }

    /** De vacaturetekst zelf wordt niet vertaald; de canonical is de taal waarin de vacature geplaatst is. */
    public function publicUrl(?string $locale = null): string
    {
        return Localization::route('vacancies.show', $this->routeSlug(), locale: $locale);
    }

    public function canonicalUrl(): string
    {
        return $this->publicUrl($this->locale);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk(config('filesystems.media_disk'))->url($this->logo_path) : null;
    }
}
