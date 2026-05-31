<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            if (! Schema::hasColumn('patients', 'uuid')) {
                $table->uuid('uuid')->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('patients', 'registration_number')) {
                $table->string('registration_number')->nullable()->unique()->after('unit_id');
            }
            if (! Schema::hasColumn('patients', 'rg')) {
                $table->string('rg')->nullable()->after('cpf');
            }
            if (! Schema::hasColumn('patients', 'rg_issuer')) {
                $table->string('rg_issuer')->nullable()->after('rg');
            }
            if (! Schema::hasColumn('patients', 'nationality')) {
                $table->string('nationality')->nullable()->after('rg_issuer');
            }
            if (! Schema::hasColumn('patients', 'birth_place')) {
                $table->string('birth_place')->nullable()->after('nationality');
            }
            if (! Schema::hasColumn('patients', 'mobile_phone')) {
                $table->string('mobile_phone')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('patients', 'zipcode')) {
                $table->string('zipcode', 12)->nullable()->after('emergency_contact_phone');
            }
            if (! Schema::hasColumn('patients', 'street')) {
                $table->string('street')->nullable()->after('zipcode');
            }
            if (! Schema::hasColumn('patients', 'country')) {
                $table->string('country')->nullable()->after('state');
            }
            if (! Schema::hasColumn('patients', 'rh_factor')) {
                $table->string('rh_factor', 12)->nullable()->after('blood_type');
            }
            if (! Schema::hasColumn('patients', 'weight')) {
                $table->decimal('weight', 6, 2)->nullable()->after('rh_factor');
            }
            if (! Schema::hasColumn('patients', 'height')) {
                $table->decimal('height', 5, 2)->nullable()->after('weight');
            }
            if (! Schema::hasColumn('patients', 'allergies')) {
                $table->text('allergies')->nullable()->after('height');
            }
            if (! Schema::hasColumn('patients', 'comorbidities')) {
                $table->text('comorbidities')->nullable()->after('allergies');
            }
            if (! Schema::hasColumn('patients', 'active')) {
                $table->boolean('active')->default(true)->index()->after('status');
            }
            if (! Schema::hasColumn('patients', 'deceased_at')) {
                $table->timestamp('deceased_at')->nullable()->after('active');
            }
            if (! Schema::hasColumn('patients', 'lgpd_consent')) {
                $table->boolean('lgpd_consent')->default(false)->after('deceased_at');
            }
            if (! Schema::hasColumn('patients', 'metadata')) {
                $table->json('metadata')->nullable()->after('lgpd_consent');
            }
        });

        DB::table('patients')->whereNull('uuid')->orderBy('id')->each(function (object $patient): void {
            DB::table('patients')->where('id', $patient->id)->update(['uuid' => (string) Str::uuid()]);
        });

        DB::table('patients')->whereNull('registration_number')->orderBy('id')->each(function (object $patient): void {
            DB::table('patients')->where('id', $patient->id)->update([
                'registration_number' => sprintf('NCR-%s-%06d', now()->format('Y'), $patient->id),
            ]);
        });

        DB::table('patients')->whereNull('full_name')->update(['full_name' => DB::raw('name')]);
        DB::table('patients')->whereNull('registration_number')->whereNotNull('medical_record_number')->update(['registration_number' => DB::raw('medical_record_number')]);
        DB::table('patients')->whereNull('active')->update(['active' => true]);
        DB::table('patients')->whereNull('status')->update(['status' => 'active']);
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            foreach ([
                'metadata', 'lgpd_consent', 'deceased_at', 'active', 'comorbidities', 'allergies', 'height', 'weight',
                'rh_factor', 'country', 'street', 'zipcode', 'mobile_phone', 'birth_place', 'nationality', 'rg_issuer',
                'rg', 'registration_number', 'uuid',
            ] as $column) {
                if (Schema::hasColumn('patients', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
