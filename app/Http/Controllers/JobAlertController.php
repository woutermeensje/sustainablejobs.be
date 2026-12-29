<?php

namespace App\Http\Controllers;

use App\Mail\AdminSignupMail;
use App\Models\JobAlert;
use App\Support\Localization;
use App\Support\PortalOptions;
use App\Support\RegistrationGuard;
use App\Support\SafeMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobAlertController extends Controller
{
    public function create(): View
    {
        return view('job-alerts', ['specialisms' => PortalOptions::SPECIALISMS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $done = redirect()->to(Localization::route('job-alerts.create'))
            ->with('job_alert_status', __('Your job alert has been set up. From now on you will receive matching jobs by email.'));

        // Bots krijgen dezelfde bevestiging als mensen, zodat ze niet leren wat er misging.
        if (RegistrationGuard::isBot($request, [$request->input('first_name'), $request->input('last_name')])) {
            Log::info('Job alert als spam geweigerd', ['ip' => $request->ip()]);

            return $done;
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'specialisms' => ['required', 'array', 'min:1'],
            'specialisms.*' => ['string', Rule::in(PortalOptions::SPECIALISMS)],
        ], [
            'first_name.required' => __('Please enter your first name.'),
            'last_name.required' => __('Please enter your last name.'),
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
            'specialisms.required' => __('Please select at least one category.'),
        ]);

        // Opnieuw aanmelden werkt de alert bij en zet hem weer aan na een eerdere afmelding.
        $alert = JobAlert::updateOrCreate(['email' => Str::lower($data['email'])], [
            'first_name' => trim($data['first_name']),
            'last_name' => trim($data['last_name']),
            'locale' => Localization::current(),
            'specialisms' => array_values($data['specialisms']),
            'unsubscribed_at' => null,
        ]);

        SafeMail::send(config('mail.admin_address'), new AdminSignupMail('Job alert', $alert->first_name.' '.$alert->last_name, $alert->email, [
            'Vakgebieden' => implode(', ', array_map(fn ($s) => __($s, [], 'nl'), $alert->specialisms)),
            'Taal' => strtoupper($alert->locale),
        ]));

        return $done;
    }
}
