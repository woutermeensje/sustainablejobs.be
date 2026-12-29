<?php

namespace App\Support;

class PortalOptions
{
    /** Zelfde dienstverbanden als in de inlog-omgeving (Fulltime, Parttime, Freelance, Tijdelijk, Traineeship, Stage, Vrijwilligerswerk). */
    public const EMPLOYMENT_TYPES = ['Full-time', 'Part-time', 'Freelance', 'Temporary', 'Traineeship', 'Internship', 'Volunteer'];

    public const SPECIALISMS = [
        'Sustainability Manager',
        'Sustainability Consultant',
        'ESG Analyst',
        'CSR Manager',
        'Carbon Accountant',
        'Energy Consultant',
        'Energy Transition Advisor',
        'Renewable Energy Engineer',
        'Solar & Wind Technician',
        'Climate Policy Advisor',
        'Climate Adaptation Specialist',
        'Circular Economy Specialist',
        'Sustainable Supply Chain Manager',
        'Environmental Engineer',
        'Environmental Scientist',
        'Ecologist',
        'Sustainable Finance Specialist',
        'Impact Investment Analyst',
        'Sustainability Communications Specialist',
        'Sustainable Building Specialist',
        'Mobility Specialist',
        'Fundraiser',
        'Animal Welfare Specialist',
    ];

    /**
     * Categorieën voor het vacaturefilter; elke categorie bundelt een of meer specialismen.
     */
    public const CATEGORIES = [
        'Climate & Environment' => ['Climate Policy Advisor', 'Climate Adaptation Specialist', 'Carbon Accountant', 'Environmental Engineer', 'Environmental Scientist'],
        'Circular Economy & Recycling' => ['Circular Economy Specialist', 'Sustainable Supply Chain Manager'],
        'Ecology & Biodiversity' => ['Environmental Scientist', 'Ecologist'],
        'Social' => ['Sustainability Communications Specialist', 'Fundraiser'],
        'Sustainable Business' => ['Sustainability Manager', 'Sustainability Consultant', 'ESG Analyst', 'Sustainable Finance Specialist', 'Impact Investment Analyst'],
        'Energy Transition' => ['Energy Consultant', 'Energy Transition Advisor', 'Renewable Energy Engineer', 'Solar & Wind Technician'],
        'Sustainable Mobility' => ['Sustainable Building Specialist', 'Mobility Specialist'],
        'Diversity & Inclusion' => ['ESG Analyst'],
        'CSR' => ['CSR Manager'],
        'Fundraising' => ['Fundraiser'],
        'Marketing & Communications' => ['Sustainability Communications Specialist'],
        'Management & Governance' => ['Sustainability Manager', 'Sustainability Consultant', 'ESG Analyst', 'CSR Manager'],
        'NGO & Non-Profit' => ['Fundraiser', 'Sustainability Communications Specialist', 'CSR Manager'],
        'Animal Welfare' => ['Animal Welfare Specialist'],
    ];

    /**
     * SEO-landingspagina's voor categoriefilters. Meerdere zoektermen kunnen naar dezelfde filtercategorie wijzen.
     */
    public const CATEGORY_LANDING_PAGES = [
        'climate' => ['title' => 'Climate', 'category' => 'Climate & Environment'],
        'environment' => ['title' => 'Environment', 'category' => 'Climate & Environment'],
        'circular-economy' => ['title' => 'Circular Economy', 'category' => 'Circular Economy & Recycling'],
        'recycling' => ['title' => 'Recycling', 'category' => 'Circular Economy & Recycling'],
        'ecology' => ['title' => 'Ecology', 'category' => 'Ecology & Biodiversity'],
        'biodiversity' => ['title' => 'Biodiversity', 'category' => 'Ecology & Biodiversity'],
        'social' => ['title' => 'Social', 'category' => 'Social'],
        'social-sustainability' => ['title' => 'Social Sustainability', 'category' => 'Social'],
        'sustainable-business' => ['title' => 'Sustainable Business', 'category' => 'Sustainable Business'],
        'energy-transition' => ['title' => 'Energy Transition', 'category' => 'Energy Transition'],
        'sustainable-mobility' => ['title' => 'Sustainable Mobility', 'category' => 'Sustainable Mobility'],
        'diversity' => ['title' => 'Diversity', 'category' => 'Diversity & Inclusion'],
        'inclusion' => ['title' => 'Inclusion', 'category' => 'Diversity & Inclusion'],
        'csr' => ['title' => 'CSR', 'category' => 'CSR'],
        'fundraising' => ['title' => 'Fundraising', 'category' => 'Fundraising'],
        'marketing' => ['title' => 'Marketing', 'category' => 'Marketing & Communications'],
        'communications' => ['title' => 'Communications', 'category' => 'Marketing & Communications'],
        'management' => ['title' => 'Management', 'category' => 'Management & Governance'],
        'governance' => ['title' => 'Governance', 'category' => 'Management & Governance'],
        'ngo' => ['title' => 'NGO', 'category' => 'NGO & Non-Profit'],
        'non-profit' => ['title' => 'Non-Profit', 'category' => 'NGO & Non-Profit'],
        'animal-welfare' => ['title' => 'Animal Welfare', 'category' => 'Animal Welfare'],
    ];

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function categoryLandingPages(): array
    {
        return self::CATEGORY_LANDING_PAGES;
    }

    /**
     * @param  array<string, mixed>  $landing
     * @return list<string>
     */
    public static function categoriesForLanding(array $landing): array
    {
        $categories = $landing['categories'] ?? (isset($landing['category']) ? [$landing['category']] : []);

        return array_values(array_filter(
            (array) $categories,
            fn ($category) => is_string($category) && isset(self::CATEGORIES[$category])
        ));
    }

    /**
     * @param  array<string, mixed>  $landing
     * @return list<string>
     */
    public static function specialismsForLanding(array $landing): array
    {
        $specialisms = [];

        foreach (self::categoriesForLanding($landing) as $category) {
            foreach (self::CATEGORIES[$category] as $specialism) {
                if (! in_array($specialism, $specialisms, true)) {
                    $specialisms[] = $specialism;
                }
            }
        }

        return $specialisms;
    }
}
