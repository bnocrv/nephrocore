<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            if (! Schema::hasColumn('patients', 'full_name')) {
                $table->string('full_name')->nullable()->after('medical_record_number');
            }
            if (! Schema::hasColumn('patients', 'social_name')) {
                $table->string('social_name')->nullable()->after('full_name');
            }
            if (! Schema::hasColumn('patients', 'cpf')) {
                $table->string('cpf', 14)->nullable()->unique()->after('social_name');
            }
            if (! Schema::hasColumn('patients', 'sus_card')) {
                $table->string('sus_card')->nullable()->index()->after('cpf');
            }
            if (! Schema::hasColumn('patients', 'gender')) {
                $table->string('gender', 30)->nullable()->after('birth_date');
            }
            if (! Schema::hasColumn('patients', 'marital_status')) {
                $table->string('marital_status', 40)->nullable()->after('gender');
            }
            if (! Schema::hasColumn('patients', 'blood_type')) {
                $table->string('blood_type', 5)->nullable()->after('marital_status');
            }
            if (! Schema::hasColumn('patients', 'secondary_phone')) {
                $table->string('secondary_phone')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('patients', 'mother_name')) {
                $table->string('mother_name')->nullable()->after('email');
            }
            if (! Schema::hasColumn('patients', 'father_name')) {
                $table->string('father_name')->nullable()->after('mother_name');
            }
            if (! Schema::hasColumn('patients', 'emergency_contact')) {
                $table->string('emergency_contact')->nullable()->after('father_name');
            }
            if (! Schema::hasColumn('patients', 'emergency_phone')) {
                $table->string('emergency_phone')->nullable()->after('emergency_contact');
            }
            if (! Schema::hasColumn('patients', 'zip_code')) {
                $table->string('zip_code', 12)->nullable()->after('emergency_phone');
            }
            if (! Schema::hasColumn('patients', 'number')) {
                $table->string('number', 30)->nullable()->after('address');
            }
            if (! Schema::hasColumn('patients', 'district')) {
                $table->string('district')->nullable()->after('number');
            }
            if (! Schema::hasColumn('patients', 'city')) {
                $table->string('city')->nullable()->after('district');
            }
            if (! Schema::hasColumn('patients', 'state')) {
                $table->string('state', 2)->nullable()->after('city');
            }
            if (! Schema::hasColumn('patients', 'complement')) {
                $table->string('complement')->nullable()->after('state');
            }
            if (! Schema::hasColumn('patients', 'photo')) {
                $table->string('photo')->nullable()->after('complement');
            }
            if (! Schema::hasColumn('patients', 'health_insurance_id')) {
                $table->foreignId('health_insurance_id')->nullable()->after('photo')->constrained('health_insurance_providers')->nullOnDelete();
            }
            if (! Schema::hasColumn('patients', 'status')) {
                $table->string('status')->default('active')->index()->after('health_insurance_id');
            }
            if (! Schema::hasColumn('patients', 'treatment_phase')) {
                $table->string('treatment_phase')->default('conservative')->index()->after('status');
            }
            if (! Schema::hasColumn('patients', 'admission_date')) {
                $table->date('admission_date')->nullable()->after('treatment_phase');
            }
            if (! Schema::hasColumn('patients', 'discharge_date')) {
                $table->date('discharge_date')->nullable()->after('admission_date');
            }
            if (! Schema::hasColumn('patients', 'death_date')) {
                $table->date('death_date')->nullable()->after('discharge_date');
            }
            if (! Schema::hasColumn('patients', 'observations')) {
                $table->text('observations')->nullable()->after('death_date');
            }
            if (! Schema::hasColumn('patients', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('observations')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('patients', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
        });

        DB::table('patients')->whereNull('full_name')->orderBy('id')->get(['id', 'name', 'document_number', 'health_insurance_provider_id'])->each(function (object $patient): void {
            DB::table('patients')->where('id', $patient->id)->update([
                'full_name' => $patient->name,
                'cpf' => $patient->document_number,
                'health_insurance_id' => $patient->health_insurance_provider_id,
            ]);
        });

        Schema::table('medical_records', function (Blueprint $table): void {
            if (! Schema::hasColumn('medical_records', 'chief_complaint')) {
                $table->text('chief_complaint')->nullable()->after('patient_id');
            }
            if (! Schema::hasColumn('medical_records', 'clinical_history')) {
                $table->text('clinical_history')->nullable()->after('chief_complaint');
            }
            if (! Schema::hasColumn('medical_records', 'family_history')) {
                $table->text('family_history')->nullable()->after('clinical_history');
            }
            if (! Schema::hasColumn('medical_records', 'chronic_diseases')) {
                $table->text('chronic_diseases')->nullable()->after('allergies');
            }
            if (! Schema::hasColumn('medical_records', 'current_medications')) {
                $table->text('current_medications')->nullable()->after('chronic_diseases');
            }
            if (! Schema::hasColumn('medical_records', 'observations')) {
                $table->text('observations')->nullable()->after('current_medications');
            }
            if (! Schema::hasColumn('medical_records', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('observations')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('medical_records', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('clinical_evolutions')) {
            Schema::create('clinical_evolutions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                $table->foreignId('professional_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('evolution_type')->index();
                $table->longText('content');
                $table->string('visibility')->default('team')->index();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('clinical_alerts')) {
            Schema::create('clinical_alerts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                $table->string('type')->index();
                $table->string('severity')->default('medium')->index();
                $table->text('message');
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_alerts');
        Schema::dropIfExists('clinical_evolutions');
    }
};
