<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->boolean('is_savings')->default(false);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('monthly_savings_cents')->default(0);
        });
        Schema::table('transfers', function (Blueprint $table): void {
            $table->uuid('confirmation_id')->nullable()->unique();
            $table->string('card_payment_kind', 12)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transfers', function (Blueprint $table): void {
            $table->dropUnique(['confirmation_id']);
            $table->dropColumn(['confirmation_id', 'card_payment_kind']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('monthly_savings_cents'));
        Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn('is_savings'));
    }
};
