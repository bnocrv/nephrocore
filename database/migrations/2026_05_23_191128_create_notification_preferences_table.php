<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 40)->default('database');
            $table->string('category', 40);
            $table->boolean('enabled')->default(true);
            $table->boolean('email_enabled')->default(false);
            $table->boolean('database_enabled')->default(true);
            $table->boolean('toast_enabled')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('category');
            $table->index('channel');
            $table->unique(['user_id', 'category', 'channel'], 'notification_preferences_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
