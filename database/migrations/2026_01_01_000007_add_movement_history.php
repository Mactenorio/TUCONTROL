<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('movements', function (Blueprint $table): void {
            $table->softDeletes();
        });

        Schema::create('movement_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movement_id')->constrained()->cascadeOnDelete();
            $table->string('action', 16);
            $table->json('previous')->nullable();
            $table->json('current')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movement_changes');
        Schema::table('movements', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
