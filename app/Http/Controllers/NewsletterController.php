<?php

namespace App\Http\Controllers;

use App\Mail\AdminSignupMail;
use App\Mail\NewsletterConfirmationMail;
use App\Models\NewsletterSubscriber;
use App\Support\Localization;
use App\Support\RegistrationGuard;
use App\Support\SafeMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Aanmelden voor de nieuwsbrief: alleen voornaam en e-mailadres. */
class NewsletterController extends Controller
{
    public function show(): View
    {
        return view('newsletter');
    }

    public function store(Request $request): RedirectResponse
    {
        // Zelfde melding voor bots, nieuwe en bestaande adressen: verklapt niet wie er al op de lijst staat.
        $done = redirect()->to(Localization::route('newsletter'))
            ->with('newsletter_status', __('You are subscribed to the sustainability job newsletter. Thank you!'));

        if (RegistrationGuard::isBot($request, [$request->input('first_name')])) {
            Log::info('Nieuwsbriefaanmelding als spam geweigerd', ['ip' => $request->ip()]);

            return $done;
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
        ], [
            'first_name.required' => __('Please enter your first name.'),
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
        ]);

        if (! RegistrationGuard::mathAnswerIsCorrect($request)) {
            return back()
                ->withInput($request->only('first_name', 'email'))
                ->withErrors([RegistrationGuard::MATH_FIELD => __('That answer is not right. Please try again.')]);
        }

        $subscriber = NewsletterSubscriber::updateOrCreate(['email' => Str::lower($data['email'])], [
            'first_name' => trim($data['first_name']),
            'locale' => Localization::current(),
            'unsubscribed_at' => null,
        ]);

        if ($subscriber->wasRecentlyCreated) {
            SafeMail::send($subscriber->email, (new NewsletterConfirmationMail($subscriber))->locale($subscriber->locale));
        }

        SafeMail::send(config('mail.admin_address'), new AdminSignupMail('Nieuwsbrief', $subscriber->first_name, $subscriber->email, [
            'Status' => $subscriber->wasRecentlyCreated ? 'Nieuwe aanmelding' : 'Stond al op de lijst',
            'Taal' => strtoupper($subscriber->locale),
        ]));

        return $done;
    }
}
