<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('scope_type')->nullable();
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->string('group');
            $table->string('key');
            $table->string('label');
            $table->text('description')->nullable();
            $table->string('type');
            $table->longText('value')->nullable();
            $table->longText('encrypted_value')->nullable();
            $table->longText('default_value')->nullable();
            $table->json('options')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->boolean('is_public')->default(false);
            $table->boolean('is_editable')->default(true);
            $table->boolean('is_required')->default(false);
            $table->json('validation_rules')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('group');
            $table->index('key');
            $table->index(['scope_type', 'scope_id']);
            $table->index('is_public');
            $table->index('is_encrypted');
            $table->unique(['scope_type', 'scope_id', 'group', 'key'], 'settings_scope_group_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
