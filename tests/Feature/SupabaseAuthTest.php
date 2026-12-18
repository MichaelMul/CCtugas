<?php

it('shows Supabase authentication and realtime controls', function () {
    $this->get(route('supabase.auth'))
        ->assertOk()
        ->assertSee('Sign in to your account')
        ->assertSee('Your live registration activity')
        ->assertSee('data-supabase-auth-page', false)
        ->assertSee('data-supabase-sign-in-form', false)
        ->assertSee('data-supabase-registration-list', false);
});
