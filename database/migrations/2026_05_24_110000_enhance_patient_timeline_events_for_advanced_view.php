<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_timeline_events')) {
            return;
        }

        Schema::table('patient_timeline_events', function (Blueprint $table): void {
            if (! Schema::hasColumn('patient_timeline_events', 'source_label')) {
                $table->string('source_label')->nullable()->after('source_id');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'icon')) {
                $table->string('icon')->nullable()->after('source_label');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'color')) {
                $table->string('color')->nullable()->after('icon');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'priority')) {
                $table->integer('priority')->default(0)->index()->after('color');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'event_group')) {
                $table->string('event_group')->nullable()->index()->after('priority');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'episode_id')) {
                $table->foreignId('episode_id')->nullable()->after('event_group')->constrained('medical_record_episodes')->nullOnDelete();
            }

            if (! Schema::hasColumn('patient_timeline_events', 'medical_record_id')) {
                $table->foreignId('medical_record_id')->nullable()->after('episode_id')->constrained('electronic_medical_records')->nullOnDelete();
            }

            if (! Schema::hasColumn('patient_timeline_events', 'medical_record_entry_id')) {
                $table->foreignId('medical_record_entry_id')->nullable()->after('medical_record_id')->constrained('medical_record_entries')->nullOnDelete();
            }

            if (! Schema::hasColumn('patient_timeline_events', 'is_patient_visible')) {
                $table->boolean('is_patient_visible')->default(false)->index()->after('patient_visible_until');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'patient_friendly_summary')) {
                $table->text('patient_friendly_summary')->nullable()->after('is_patient_visible');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'is_system_generated')) {
                $table->boolean('is_system_generated')->default(false)->index()->after('patient_friendly_summary');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'is_clinically_relevant')) {
                $table->boolean('is_clinically_relevant')->default(true)->index()->after('is_system_generated');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'requires_attention')) {
                $table->boolean('requires_attention')->default(false)->index()->after('is_clinically_relevant');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'attention_reason')) {
                $table->string('attention_reason')->nullable()->after('requires_attention');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->index()->after('attention_reason');
            }

            if (! Schema::hasColumn('patient_timeline_events', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('patient_timeline_events')) {
            return;
        }

        Schema::table('patient_timeline_events', function (Blueprint $table): void {
            foreach (['reviewed_by', 'medical_record_entry_id', 'medical_record_id', 'episode_id'] as $column) {
                if (Schema::hasColumn('patient_timeline_events', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }

            foreach ([
                'reviewed_at',
                'attention_reason',
                'requires_attention',
                'is_clinically_relevant',
                'is_system_generated',
                'patient_friendly_summary',
                'is_patient_visible',
                'event_group',
                'priority',
                'color',
                'icon',
                'source_label',
            ] as $column) {
                if (Schema::hasColumn('patient_timeline_events', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
