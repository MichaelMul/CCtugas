<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Registration;
use App\Services\RegistrationMailService;
use App\Services\SupabaseRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('registrations.create');
    }

    public function store(
        StoreRegistrationRequest $request,
        RegistrationMailService $mailService,
        SupabaseRegistrationService $supabaseService,
    ): RedirectResponse {
        $validated = $request->validated();
        $registration = Registration::create([
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'date_of_birth' => $validated['date_of_birth'],
        ]);

        $supabaseSync = $supabaseService->syncRegistration(
            $registration,
            $validated['password'],
        );

        if ($supabaseSync !== null) {
            $registration->forceFill([
                'supabase_user_id' => $supabaseSync['user_id'],
                'supabase_registration_id' => $supabaseSync['registration_id'],
                'supabase_synced_at' => now(),
            ])->save();
        }

        $confirmationUrl = URL::temporarySignedRoute(
            'registrations.verify',
            now()->addDays(7),
            ['registration' => $registration],
        );
        $emailsDelivered = $mailService->sendRegistrationEmails($registration, $confirmationUrl);

        return redirect()
            ->route('registrations.submitted')
            ->with('registration_confirmation_delivered', $emailsDelivered)
            ->with('supabase_sync_status', $supabaseSync !== null);
    }

    public function submitted(): View
    {
        return view('registrations.submitted');
    }

    public function verify(
        Request $request,
        Registration $registration,
        SupabaseRegistrationService $supabaseService,
    ): View|Response {
        if (! $request->hasValidSignature()) {
            return response()->view('registrations.invalid', status: 403);
        }

        if ($registration->status !== Registration::STATUS_VERIFIED) {
            $registration->forceFill([
                'status' => Registration::STATUS_VERIFIED,
                'email_verified_at' => now(),
            ])->save();
        }

        $supabaseService->updateRegistrationStatus($registration);

        return view('registrations.verified');
    }
}
