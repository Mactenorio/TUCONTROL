<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->unsignedBigInteger('opening_cents')->default(0);
            $table->unsignedBigInteger('credit_limit_cents')->nullable();
            $table->unsignedTinyInteger('closing_day')->nullable();
            $table->unsignedTinyInteger('due_day')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('large_expense_cents')->default(100000);
        });

        Schema::create('budgets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('category_id');
            $table->string('type', 12)->default('expense');
            $table->date('month');
            $table->unsignedBigInteger('limit_cents');
            $table->unique(['user_id', 'month', 'category_id']);
            $table->foreign(['user_id', 'category_id', 'type'], 'budget_owner_category_fk')
                ->references(['user_id', 'id', 'type'])->on('categories')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('transfers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('destination_id');
            $table->unsignedBigInteger('amount_cents');
            $table->date('occurred_on');
            $table->string('note', 160)->nullable();
            $table->index(['user_id', 'occurred_on']);
            $table->foreign(['user_id', 'source_id'], 'transfer_source_owner_fk')
                ->references(['user_id', 'id'])->on('accounts')->cascadeOnDelete();
            $table->foreign(['user_id', 'destination_id'], 'transfer_destination_owner_fk')
                ->references(['user_id', 'id'])->on('accounts')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('budgets');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('large_expense_cents'));
        Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn([
            'opening_cents', 'credit_limit_cents', 'closing_day', 'due_day',
        ]));
    }
};
