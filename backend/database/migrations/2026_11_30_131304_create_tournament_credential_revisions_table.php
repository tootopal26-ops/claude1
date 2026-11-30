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
        // The room ID/password a TournamentCredential held immediately before an update, kept
        // so staff can see what it used to be. Written by UpdateTournamentCredentialAction
        // before it overwrites the live row — never by the first release, which has no prior
        // version to keep.
        Schema::create('tournament_credential_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_credential_id')->constrained()->cascadeOnDelete();
            $table->text('room_id');
            $table->text('room_password');
            $table->foreignId('changed_by_staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $table->timestamps();

            $table->index('tournament_credential_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tournament_credential_revisions');
    }
};
