<?php

namespace App\Services;

use App\Models\Registration;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SupabaseRegistrationService
{
    /**
     * @return array{user_id: string, registration_id: int}|null
     */
    public function syncRegistration(
        Registration $registration,
        string $password,
    ): ?array {
        $client = $this->client();

        if ($client === null) {
            return null;
        }

        try {
            $userId = $this->createOrFindAuthUser($client, $registration, $password);

            if ($userId === null) {
                Log::error('Supabase auth user could not be created or found.', [
                    'registration_id' => $registration->getKey(),
                    'email' => $registration->email,
                ]);

                return null;
            }

            $response = $client
                ->withHeaders(['Prefer' => 'return=representation'])
                ->post('/rest/v1/registrations', [
                    'user_id' => $userId,
                    'local_registration_id' => $registration->getKey(),
                    'full_name' => $registration->full_name,
                    'email' => $registration->email,
                    'date_of_birth' => $registration->date_of_birth->toDateString(),
                    'status' => $registration->status,
                ])
                ->throw();

            $row = $response->json()[0] ?? null;

            if (! is_array($row) || ! is_numeric($row['id'] ?? null)) {
                Log::error('Supabase registration sync returned an invalid response.', [
                    'registration_id' => $registration->getKey(),
                ]);

                return null;
            }

            return [
                'user_id' => $userId,
                'registration_id' => (int) $row['id'],
            ];
        } catch (ConnectionException|RequestException $exception) {
            Log::error('Supabase registration sync failed.', [
                'registration_id' => $registration->getKey(),
                'exception' => $exception,
            ]);

            return null;
        }
    }

    public function updateRegistrationStatus(Registration $registration): bool
    {
        $client = $this->client();
        $registrationId = $registration->supabase_registration_id;

        if ($client === null || $registrationId === null) {
            return false;
        }

        try {
            $client
                ->patch('/rest/v1/registrations?id=eq.'.$registrationId, [
                    'status' => $registration->status,
                    'updated_at' => now()->toIso8601String(),
                ])
                ->throw();

            return true;
        } catch (ConnectionException|RequestException $exception) {
            Log::error('Supabase registration status update failed.', [
                'registration_id' => $registration->getKey(),
                'supabase_registration_id' => $registrationId,
                'exception' => $exception,
            ]);

            return false;
        }
    }

    private function client(): ?PendingRequest
    {
        $url = rtrim((string) config('services.supabase.url'), '/');
        $serviceRoleKey = (string) config('services.supabase.service_role_key');

        if ($url === '' || $serviceRoleKey === '') {
            Log::warning('Supabase registration sync skipped because configuration is missing.');

            return null;
        }

        return Http::baseUrl($url)
            ->connectTimeout(3)
            ->timeout(10)
            ->acceptJson()
            ->withHeaders([
                'apikey' => $serviceRoleKey,
                'Authorization' => 'Bearer '.$serviceRoleKey,
            ]);
    }

    private function createOrFindAuthUser(
        PendingRequest $client,
        Registration $registration,
        string $password,
    ): ?string {
        $response = $client->post('/auth/v1/admin/users', [
            'email' => $registration->email,
            'password' => $password,
            'email_confirm' => (bool) config('services.supabase.auth_email_confirm', true),
            'user_metadata' => [
                'full_name' => $registration->full_name,
                'date_of_birth' => $registration->date_of_birth->toDateString(),
            ],
        ]);

        if ($response->status() === 422) {
            return $this->findExistingAuthUserId($client, $registration->email);
        }

        $response->throw();
        $userId = $response->json('id');

        return is_string($userId) && $userId !== '' ? $userId : null;
    }

    private function findExistingAuthUserId(PendingRequest $client, string $email): ?string
    {
        $response = $client
            ->get('/auth/v1/admin/users', [
                'page' => 1,
                'per_page' => 1000,
            ])
            ->throw();

        foreach ($response->json('users', []) as $user) {
            if (
                is_array($user)
                && is_string($user['email'] ?? null)
                && Str::lower($user['email']) === Str::lower($email)
                && is_string($user['id'] ?? null)
            ) {
                return $user['id'];
            }
        }

        return null;
    }
}
