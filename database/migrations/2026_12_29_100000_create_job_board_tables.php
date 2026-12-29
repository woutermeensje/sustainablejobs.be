<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Er zijn geen werkgeversaccounts: de bedrijfsgegevens staan bij de vacature zelf.
        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 5)->default('nl');
            $table->string('package')->nullable();
            $table->string('company_name');
            $table->string('website_url', 2048)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('title');
            $table->string('location')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->json('employment_types')->nullable();
            $table->string('specialism')->nullable()->index();
            $table->json('skills')->nullable();
            $table->unsignedSmallInteger('hours_per_week')->nullable();
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->string('salary_period', 10)->nullable();
            $table->text('description')->nullable();
            $table->string('apply_url', 2048)->nullable();
            $table->string('contact_first_name')->nullable();
            $table->string('contact_last_name')->nullable();
            $table->string('contact_email')->nullable()->index();
            $table->string('contact_phone', 50)->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->index(['latitude', 'longitude']);
        });

        Schema::create('vacancy_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('phone', 40);
            $table->text('message');
            $table->string('cv_path')->nullable();
            $table->string('cv_original_name')->nullable();
            $table->timestamps();

            $table->unique(['vacancy_id', 'email']);
        });

        // Afgemeld of gebounced blijft staan, zodat we het adres nooit opnieuw mailen.
        Schema::create('job_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('locale', 5)->default('nl');
            $table->json('specialisms');
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamp('bounced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('first_name');
            $table->string('locale', 5)->default('nl');
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamp('bounced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('job_alerts');
        Schema::dropIfExists('vacancy_responses');
        Schema::dropIfExists('vacancies');
    }
};
