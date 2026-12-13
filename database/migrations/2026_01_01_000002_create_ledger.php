<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 70);
            $table->string('kind', 16);
            $table->unique(['user_id', 'name']);
            $table->unique(['user_id', 'id']);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 70);
            $table->string('type', 12);
            $table->unique(['user_id', 'type', 'name']);
            $table->unique(['user_id', 'id', 'type']);
            $table->timestamps();
        });

        Schema::create('movements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('category_id');
            $table->string('type', 12);
            $table->unsignedBigInteger('amount_cents');
            $table->date('occurred_on');
            $table->string('note', 160)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'occurred_on']);
            $table->foreign(['user_id', 'account_id'], 'movements_account_owner_fk')
                ->references(['user_id', 'id'])->on('accounts')->cascadeOnDelete();
            $table->foreign(['user_id', 'category_id', 'type'], 'movements_category_owner_type_fk')
                ->references(['user_id', 'id', 'type'])->on('categories')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movements');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('accounts');
    }
};
