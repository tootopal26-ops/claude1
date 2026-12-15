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
        Schema::create('business_expenses', function (Blueprint $table) {
            $table->id();
            // The day the expense was actually incurred (for bucketing into the dashboard's
            // chosen date range), not necessarily the day a staff member recorded it.
            $table->date('expense_date');
            $table->string('title', 120);
            $table->decimal('amount', 12, 2);
            $table->string('category', 60)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('recorded_by_staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $table->timestamps();

            $table->index('expense_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_expenses');
    }
};
