<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payment_provider_configs', function (Blueprint $table) {
            // Every credential field for this provider (see GatewayCredentialCatalog), as one
            // encrypted JSON blob — Laravel's `encrypted:array` cast, keyed to APP_KEY (an env
            // value, never stored in the database or committed source). A blank/missing field
            // here falls back to the matching config('services.*') env value, so an existing
            // deployment keeps working unchanged until an admin saves an override here.
            $table->text('credentials')->nullable()->after('webhook_signature_header');
            // 'live' | 'test' — only meaningful for a provider whose catalog entry declares
            // sandbox support; null otherwise (Alpha UPI has no sandbox today).
            $table->string('mode')->nullable()->after('credentials');
            $table->dateTime('last_tested_at')->nullable()->after('mode');
            $table->string('last_test_status')->nullable()->after('last_tested_at');
            $table->string('last_test_message', 500)->nullable()->after('last_test_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_provider_configs', function (Blueprint $table) {
            $table->dropColumn(['credentials', 'mode', 'last_tested_at', 'last_test_status', 'last_test_message']);
        });
    }
};
