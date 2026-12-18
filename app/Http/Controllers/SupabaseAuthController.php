<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SupabaseAuthController extends Controller
{
    public function index(): View
    {
        return view('supabase.auth');
    }
}
