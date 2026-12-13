<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('savings_reminder_month', 7)->nullable();
        });
        Schema::create('fixed_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 90);
            $table->unsignedBigInteger('amount_cents');
            $table->date('due_on');
            $table->unsignedTinyInteger('monthly_day')->nullable();
            $table->unsignedTinyInteger('remind_days');
            $table->timestamp('completed_at')->nullable();
            $table->index(['user_id', 'completed_at', 'due_on']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_expenses');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('savings_reminder_month'));
    }
};
