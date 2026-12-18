@extends('layouts.app')

@section('title', 'Supabase Account')

@section('content')
    <div class="auth-layout" data-supabase-auth-page>
        <section class="form-card" aria-labelledby="auth-title">
            <p class="eyebrow">Supabase Authentication</p>
            <h1 class="form-heading" id="auth-title">Sign in to your account</h1>
            <p class="form-subheading">
                Use the email and password from your registration to access your live registration data.
            </p>

            <p class="auth-status" data-supabase-auth-status aria-live="polite">Checking your session…</p>

            <form class="form-fields" data-supabase-sign-in-form>
                <div>
                    <label class="field-label" for="supabase-email">Email address</label>
                    <input
                        class="field-control"
                        id="supabase-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        data-supabase-email
                    >
                </div>

                <div>
                    <label class="field-label" for="supabase-password">Password</label>
                    <input
                        class="field-control"
                        id="supabase-password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        minlength="8"
                        required
                        data-supabase-password
                    >
                </div>

                <button class="submit-button" type="submit" data-supabase-sign-in>
                    Sign in
                </button>
            </form>

            <button class="submit-button auth-sign-out" type="button" data-supabase-sign-out hidden>
                Sign out
            </button>

            <p class="field-error" data-supabase-auth-error aria-live="polite" hidden></p>

            <p class="privacy-note">
                <span>Need a Supabase account? Submit the <a href="{{ route('registrations.create') }}">student registration form</a>.</span>
            </p>
        </section>

        <section class="form-card realtime-card" aria-labelledby="realtime-title">
            <p class="eyebrow">Realtime Database</p>
            <h2 class="form-heading" id="realtime-title">Your live registration activity</h2>
            <p class="form-subheading">
                Changes are streamed from Supabase and shown here without refreshing the page.
            </p>
            <p class="auth-status" data-supabase-realtime-status aria-live="polite">
                Sign in to subscribe to realtime updates.
            </p>
            <ul class="realtime-list" data-supabase-registration-list></ul>
            <p class="realtime-empty" data-supabase-empty>
                No registration records are available yet.
            </p>
        </section>
    </div>
@endsection
