<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->uuid('supabase_user_id')->nullable();
            $table->unsignedBigInteger('supabase_registration_id')->nullable();
            $table->timestamp('supabase_synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn([
                'supabase_user_id',
                'supabase_registration_id',
                'supabase_synced_at',
            ]);
        });
    }
};
