<?php

use App\Models\Registration;
use App\Services\SupabaseRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.supabase.url' => 'https://project.supabase.co',
        'services.supabase.service_role_key' => 'service-role-key',
        'services.supabase.auth_email_confirm' => true,
    ]);

    Http::preventStrayRequests();
});

it('creates a Supabase auth user and syncs a registration', function () {
    Http::fake([
        'https://project.supabase.co/auth/v1/admin/users' => Http::response([
            'id' => '123e4567-e89b-12d3-a456-426614174000',
        ], 201),
        'https://project.supabase.co/rest/v1/registrations' => Http::response([
            ['id' => 42],
        ], 201),
    ]);

    $registration = Registration::factory()->create([
        'email' => 'alex.morgan@example.test',
    ]);

    $result = (new SupabaseRegistrationService)->syncRegistration(
        $registration,
        'Password123!',
    );

    expect($result)->toBe([
        'user_id' => '123e4567-e89b-12d3-a456-426614174000',
        'registration_id' => 42,
    ]);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://project.supabase.co/auth/v1/admin/users'
        && $request->hasHeader('apikey', 'service-role-key')
        && $request->hasHeader('Authorization', 'Bearer service-role-key')
        && $request['email'] === 'alex.morgan@example.test'
        && $request['email_confirm'] === true);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://project.supabase.co/rest/v1/registrations'
        && $request['user_id'] === '123e4567-e89b-12d3-a456-426614174000'
        && $request['local_registration_id'] === $registration->getKey());
});

it('reuses the existing Supabase auth user for repeated email registrations', function () {
    Http::fake([
        'https://project.supabase.co/auth/v1/admin/users*' => Http::sequence()
            ->push(['message' => 'User already registered'], 422)
            ->push([
                'users' => [[
                    'id' => '123e4567-e89b-12d3-a456-426614174000',
                    'email' => 'alex.morgan@example.test',
                ]],
            ], 200),
        'https://project.supabase.co/rest/v1/registrations' => Http::response([
            ['id' => 43],
        ], 201),
    ]);

    $registration = Registration::factory()->create([
        'email' => 'alex.morgan@example.test',
    ]);

    $result = (new SupabaseRegistrationService)->syncRegistration(
        $registration,
        'A-different-password!',
    );

    expect($result)->toBe([
        'user_id' => '123e4567-e89b-12d3-a456-426614174000',
        'registration_id' => 43,
    ]);
    Http::assertSentCount(3);
});

it('updates the Supabase registration status', function () {
    Http::fake([
        'https://project.supabase.co/rest/v1/registrations?id=eq.42' => Http::response([], 204),
    ]);

    $registration = Registration::factory()->create([
        'status' => Registration::STATUS_VERIFIED,
        'supabase_registration_id' => 42,
    ]);

    expect((new SupabaseRegistrationService)->updateRegistrationStatus($registration))->toBeTrue();
    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->url() === 'https://project.supabase.co/rest/v1/registrations?id=eq.42'
        && $request['status'] === Registration::STATUS_VERIFIED);
});
