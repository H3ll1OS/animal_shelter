<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adoption_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adoption_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('amount', 8, 2);
            $table->char('currency', 3)->default('PHP');
            $table->string('status', 30)->default('Unpaid')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('adoption_payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adoption_payment_id')->constrained()->restrictOnDelete();
            $table->string('receipt_path');
            $table->string('status', 30)->default('Pending Verification')->index();
            $table->timestamp('submitted_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['adoption_payment_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adoption_payment_submissions');
        Schema::dropIfExists('adoption_payments');
    }
};
