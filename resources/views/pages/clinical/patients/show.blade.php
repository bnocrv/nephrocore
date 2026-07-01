<x-layouts.app title="Paciente" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name]]">
    <div class="space-y-6">
        <x-ui.page-intro eyebrow="Prontuário" :title="$patient->display_name" description="Resumo assistencial, documentos, convênios, evoluções, prescrições e linha do tempo do paciente." icon="stethoscope">
            <x-ui.button :href="route('clinical.patients.index')" variant="secondary" icon="arrow-left">Pacientes</x-ui.button>
            @can('update', $patient)
                <x-ui.button :href="route('clinical.patients.edit', $patient)" icon="pencil">Editar cadastro</x-ui.button>
            @endcan
        </x-ui.page-intro>

    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <x-clinical.patient-summary-card :patient="$patient" />

            <div class="grid gap-6 lg:grid-cols-2">
                <x-clinical.patient-info-section title="Dados pessoais" :items="[
                    'Nome completo' => $patient->full_name,
                    'Nome social' => $patient->social_name,
                    'Nascimento' => $patient->birth_date?->format('d/m/Y'),
                    'Sexo' => $patient->gender_label,
                    'CPF' => $patient->formatted_cpf,
                    'Estado civil' => \App\Modules\Clinical\Enums\MaritalStatus::tryFrom((string) $patient->marital_status)?->label(),
                    'Mãe' => $patient->mother_name,
                    'Pai' => $patient->father_name,
                ]" />
                <x-clinical.patient-info-section title="Contato e endereço" :items="[
                    'Email' => $patient->email,
                    'Telefone' => $patient->phone,
                    'Celular' => $patient->mobile_phone,
                    'Endereço' => trim(($patient->street ?: $patient->address).' '.$patient->number),
                    'Bairro' => $patient->district,
                    'Cidade/UF' => trim(($patient->city ?: '').'/'.($patient->state ?: ''), '/'),
                ]" />
                <x-clinical.patient-info-section title="Dados clínicos iniciais" :items="[
                    'Tipo sanguíneo' => $patient->blood_type,
                    'Fator RH' => \App\Modules\Clinical\Enums\RhFactor::tryFrom((string) $patient->rh_factor)?->label(),
                    'Peso' => $patient->weight ? $patient->weight.' kg' : null,
                    'Altura' => $patient->height ? $patient->height.' m' : null,
                    'Alergias' => $patient->allergies,
                    'Comorbidades' => $patient->comorbidities,
                ]" />
                <x-clinical.patient-info-section title="Administrativo" :items="[
                    'Matrícula' => $patient->registration_number,
                    'Unidade' => $patient->unit?->name,
                    'LGPD' => $patient->lgpd_consent ? 'Consentimento registrado' : 'Pendente',
                    'Contato emergência' => $patient->emergency_contact_name,
                    'Telefone emergência' => $patient->emergency_contact_phone,
                    'Criado por' => $patient->createdBy?->full_name,
                ]" />
            </div>

            @if(auth()->user()?->hasPermission('dialysis_indicators.view_trends'))
                @php($recentDialysisIndicators = \App\Modules\Dialysis\Models\DialysisSessionIndicator::query()->where('patient_id', $patient->id)->latest('calculated_at')->limit(6)->get())
                <x-ui.card title="Indicadores dialíticos" subtitle="Últimos Kt/V calculados e atalho para adequação terapêutica.">
                    <div class="grid gap-3 sm:grid-cols-6">
                        @forelse($recentDialysisIndicators as $indicator)
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                <p class="text-xs font-semibold text-slate-500">{{ $indicator->calculated_at?->format('d/m') }}</p>
                                <p class="mt-1 text-lg font-semibold text-slate-950">{{ $indicator->ktv_daugirdas ?? '—' }}</p>
                                <x-dialysis.adequacy-status-badge :status="$indicator->overall_adequacy_status"/>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500 sm:col-span-6">Sem indicadores dialíticos calculados.</p>
                        @endforelse
                    </div>
                    <div class="mt-4"><x-ui.button variant="secondary" :href="route('dialysis.patients.adequacy', $patient)" icon="bar-chart-3">Painel de adequação</x-ui.button></div>
                </x-ui.card>
            @endif

            @if(auth()->user()?->hasPermission('medical_appointments.view'))
                @php($patientAppointments = $patient->medicalAppointments()->with('professional')->latest('scheduled_at')->limit(6)->get())
                <x-ui.card title="Agenda e Consultas" subtitle="Próximas consultas, retornos, faltas e histórico de agendamento.">
                    <div class="grid gap-3 md:grid-cols-3">
                        <x-clinical.patient-metric-card label="Próximas" :value="$patient->medicalAppointments()->where('scheduled_at', '>=', now())->whereIn('status', ['scheduled','confirmed','checked_in'])->count()" icon="calendar-days" />
                        <x-clinical.patient-metric-card label="Faltas" :value="$patient->medicalAppointments()->where('status', 'no_show')->count()" icon="calendar-x" />
                        <x-clinical.patient-metric-card label="Retornos" :value="$patient->medicalAppointments()->where('appointment_type', 'return')->where('scheduled_at', '>=', now())->count()" icon="rotate-ccw" />
                    </div>
                    <div class="mt-4 grid gap-3">
                        @forelse($patientAppointments as $appointment)
                            <x-clinical.appointment-card :appointment="$appointment" />
                        @empty
                            <x-ui.empty-state icon="calendar-clock" title="Sem consultas" description="Agende consultas médicas vinculadas ao prontuário." />
                        @endforelse
                    </div>
                    <div class="mt-4"><x-ui.button :href="route('clinical.appointments.create', ['patient_id' => $patient->id])" icon="plus">Agendar consulta</x-ui.button></div>
                </x-ui.card>
            @endif

            <x-ui.card title="Observações" subtitle="Resumo inicial sem prontuário completo.">
                <p class="whitespace-pre-line text-sm leading-7 text-slate-700">{{ $patient->observations ?: 'Sem observações registradas.' }}</p>
            </x-ui.card>

            @can('viewAny', [\App\Modules\Clinical\Models\PatientClinicalCondition::class, $patient])
                <x-clinical.clinical-profile-summary :patient="$patient" :summary="$clinicalProfile" />
            @endcan

            @can('viewAny', [\App\Modules\Clinical\Models\MedicalSoapNote::class, $patient])
                <x-ui.card title="Prontuário Médico SOAP" subtitle="Evoluções médicas estruturadas, auditáveis e vinculadas ao prontuário eletrônico.">
                    @php($soapMetrics = [
                        'finalized' => $patient->medicalSoapNotes()->finalized()->count(),
                        'drafts' => $patient->medicalSoapNotes()->draft()->count(),
                        'follow_up' => $patient->medicalSoapNotes()->requiringFollowUp()->count(),
                        'important' => $patient->medicalSoapNotes()->important()->count(),
                    ])
                    <div class="grid gap-3 sm:grid-cols-4">
                        <x-clinical.patient-metric-card label="Finalizadas" :value="$soapMetrics['finalized']" icon="check-circle" />
                        <x-clinical.patient-metric-card label="Rascunhos" :value="$soapMetrics['drafts']" icon="file-pen" />
                        <x-clinical.patient-metric-card label="Follow-up" :value="$soapMetrics['follow_up']" icon="calendar-clock" />
                        <x-clinical.patient-metric-card label="Importantes" :value="$soapMetrics['important']" icon="shield-alert" />
                    </div>
                    <div class="mt-4 grid gap-3">
                        @forelse($patient->medicalSoapNotes()->with('createdBy')->latestFirst()->limit(3)->get() as $note)
                            <x-clinical.soap-note-card :note="$note" :patient="$patient" />
                        @empty
                            <x-ui.empty-state icon="file-heart" title="Sem evoluções SOAP" description="Inicie o prontuário médico estruturado com rascunhos e finalização auditável." />
                        @endforelse
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <x-ui.button :href="route('clinical.patients.medical-record.soap-notes.index', $patient)" variant="secondary" icon="file-heart">Ver evoluções</x-ui.button>
                        @can('create', [\App\Modules\Clinical\Models\MedicalSoapNote::class, $patient])
                            <x-ui.button :href="route('clinical.patients.medical-record.soap-notes.create', $patient)" icon="plus">Nova evolução médica</x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>
            @endcan

            @can('viewAny', [\App\Modules\Clinical\Models\MultidisciplinaryNote::class, $patient])
                <x-ui.card title="Evolução Multidisciplinar" subtitle="Registros assistenciais por disciplina, com follow-up, confidencialidade e correção formal.">
                    @php($multiMetrics = [
                        'finalized' => $patient->multidisciplinaryNotes()->finalized()->count(),
                        'drafts' => $patient->multidisciplinaryNotes()->draft()->count(),
                        'follow_up' => $patient->multidisciplinaryNotes()->requiringFollowUp()->count(),
                        'important' => $patient->multidisciplinaryNotes()->important()->count(),
                    ])
                    <div class="grid gap-3 sm:grid-cols-4">
                        <x-clinical.patient-metric-card label="Finalizadas" :value="$multiMetrics['finalized']" icon="check-circle" />
                        <x-clinical.patient-metric-card label="Rascunhos" :value="$multiMetrics['drafts']" icon="file-pen" />
                        <x-clinical.patient-metric-card label="Follow-up" :value="$multiMetrics['follow_up']" icon="calendar-clock" />
                        <x-clinical.patient-metric-card label="Importantes" :value="$multiMetrics['important']" icon="shield-alert" />
                    </div>
                    <div class="mt-4 grid gap-3">
                        @forelse($patient->multidisciplinaryNotes()->with('createdBy')->latestFirst()->limit(3)->get() as $multiNote)
                            <x-clinical.multidisciplinary-note-card :note="$multiNote" :patient="$patient" />
                        @empty
                            <x-ui.empty-state icon="users-round" title="Sem evoluções multidisciplinares" description="Registre evolução de enfermagem, nutrição, psicologia, fisioterapia e outras áreas." />
                        @endforelse
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <x-ui.button :href="route('clinical.patients.medical-record.multidisciplinary-notes.index', $patient)" variant="secondary" icon="users-round">Ver evoluções</x-ui.button>
                        @can('create', [\App\Modules\Clinical\Models\MultidisciplinaryNote::class, $patient])
                            <x-ui.button :href="route('clinical.patients.medical-record.multidisciplinary-notes.create', $patient)" icon="plus">Nova evolução multidisciplinar</x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>
            @endcan

            @can('viewAny', [\App\Modules\Clinical\Models\MedicalPrescription::class, $patient])
                <x-ui.card title="Prescrição Médica" subtitle="Prescrições clínicas com itens, alertas básicos e vínculo ao prontuário.">
                    @php($rxMetrics = ['finalized'=>$patient->medicalPrescriptions()->finalized()->count(), 'drafts'=>$patient->medicalPrescriptions()->draft()->count(), 'alerts'=>$patient->medicalPrescriptions()->where('has_alert', true)->count(), 'active'=>$patient->medicalPrescriptions()->active()->count()])
                    <div class="grid gap-3 sm:grid-cols-4">
                        <x-clinical.patient-metric-card label="Finalizadas" :value="$rxMetrics['finalized']" icon="check-circle" />
                        <x-clinical.patient-metric-card label="Rascunhos" :value="$rxMetrics['drafts']" icon="file-pen" />
                        <x-clinical.patient-metric-card label="Alertas" :value="$rxMetrics['alerts']" icon="alert-triangle" />
                        <x-clinical.patient-metric-card label="Ativas" :value="$rxMetrics['active']" icon="pill" />
                    </div>
                    <div class="mt-4 grid gap-3">
                        @forelse($patient->medicalPrescriptions()->with('items','createdBy')->latestFirst()->limit(3)->get() as $rx)
                            <a href="{{ route('clinical.patients.medical-record.prescriptions.show', [$patient, $rx]) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 p-3">
                                <span class="text-sm font-semibold text-slate-950">{{ $rx->title ?: 'Prescrição médica' }}</span>
                                <span class="block text-xs text-slate-500">{{ $rx->prescription_number }} · {{ $rx->display_status }} · {{ $rx->items->count() }} itens</span>
                            </a>
                        @empty
                            <x-ui.empty-state icon="clipboard-list" title="Sem prescrições" description="Crie prescrições médicas com validações clínicas básicas." />
                        @endforelse
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <x-ui.button :href="route('clinical.patients.medical-record.prescriptions.index', $patient)" variant="secondary" icon="clipboard-list">Ver prescrições</x-ui.button>
                        @can('create', [\App\Modules\Clinical\Models\MedicalPrescription::class, $patient])
                            <x-ui.button :href="route('clinical.patients.medical-record.prescriptions.create', $patient)" icon="plus">Nova prescrição</x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>
            @endcan

            @can('viewAny', [\App\Modules\Clinical\Models\PatientDiagnosis::class, $patient])
                <x-ui.card title="Diagnósticos" subtitle="CID-10, CIAP-2, hipóteses, diagnóstico principal e base nefrológica.">
                    @php($diagnosisMetrics = ['active'=>$patient->activeDiagnoses()->count(), 'primary'=>$patient->activeDiagnoses()->where('is_primary', true)->count(), 'hypotheses'=>$patient->activeDiagnoses()->where('diagnosis_type', 'hypothesis')->count(), 'alerts'=>$patient->activeDiagnoses()->where('requires_alert', true)->count()])
                    <div class="grid gap-3 sm:grid-cols-4">
                        <x-clinical.patient-metric-card label="Ativos" :value="$diagnosisMetrics['active']" icon="activity" />
                        <x-clinical.patient-metric-card label="Principal" :value="$diagnosisMetrics['primary']" icon="badge-check" />
                        <x-clinical.patient-metric-card label="Hipóteses" :value="$diagnosisMetrics['hypotheses']" icon="help-circle" />
                        <x-clinical.patient-metric-card label="Alertas" :value="$diagnosisMetrics['alerts']" icon="shield-alert" />
                    </div>
                    <div class="mt-4 grid gap-3">
                        @forelse($patient->activeDiagnoses()->latest()->limit(3)->get() as $diagnosis)
                            <x-clinical.diagnosis-card :diagnosis="$diagnosis" />
                        @empty
                            <x-ui.empty-state icon="stethoscope" title="Sem diagnósticos estruturados" description="Registre diagnóstico principal, hipóteses e referências CID/CIAP." />
                        @endforelse
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <x-ui.button :href="route('clinical.patients.diagnoses.index', $patient)" variant="secondary" icon="stethoscope">Ver diagnósticos</x-ui.button>
                        @can('create', [\App\Modules\Clinical\Models\PatientDiagnosis::class, $patient])
                            <x-ui.button :href="route('clinical.patients.diagnoses.create', $patient)" icon="plus">Novo diagnóstico</x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>
            @endcan

            @if(auth()->user()?->hasPermission('patient_portal.view'))
                <x-ui.card title="Portal do Paciente" subtitle="Acesso separado, limitado e auditável para o próprio paciente.">
                    @php($portal = $patient->portalAccount)
                    @if($portal)
                        <div class="grid gap-3 sm:grid-cols-5">
                            <x-clinical.patient-metric-card label="Status" :value="$portal->active ? 'Ativo' : 'Inativo'" icon="globe-2" />
                            <x-clinical.patient-metric-card label="Último login" :value="$portal->last_login_at?->format('d/m/Y') ?: '-'" icon="activity" />
                            <x-clinical.patient-metric-card label="Convite" :value="$portal->invitation_sent_at?->format('d/m/Y') ?: '-'" icon="mail" />
                            <x-clinical.patient-metric-card label="Termos" :value="$portal->terms_accepted_at ? 'Aceitos' : 'Pendente'" icon="shield-check" />
                            <x-clinical.patient-metric-card label="Email" :value="$portal->email" icon="mail" />
                        </div>
                        <div class="mt-4 flex flex-wrap gap-3">
                            @if(auth()->user()?->hasPermission('patient_portal.send_invite'))<form method="POST" action="{{ route('clinical.patients.portal-account.invite', $patient) }}">@csrf <x-ui.button variant="secondary" icon="mail">Enviar convite</x-ui.button></form>@endif
                            @if(auth()->user()?->hasPermission('patient_portal.reset_access'))<form method="POST" action="{{ route('clinical.patients.portal-account.reset-password', $patient) }}">@csrf <x-ui.button variant="secondary" icon="refresh-cw">Resetar acesso</x-ui.button></form>@endif
                            @if(auth()->user()?->hasPermission('patient_portal.deactivate'))
                                <form method="POST" action="{{ $portal->active ? route('clinical.patients.portal-account.deactivate', $patient) : route('clinical.patients.portal-account.reactivate', $patient) }}">@csrf @method('PATCH')<x-ui.button variant="secondary" icon="{{ $portal->active ? 'lock' : 'unlock' }}">{{ $portal->active ? 'Desativar' : 'Reativar' }}</x-ui.button></form>
                            @endif
                        </div>
                    @else
                        <form method="POST" action="{{ route('clinical.patients.portal-account.store', $patient) }}" class="grid gap-3 md:grid-cols-[1fr_auto]">@csrf
                            <input name="email" type="email" value="{{ $patient->email }}" placeholder="email@paciente.com" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                            <x-ui.button icon="user-plus">Criar conta</x-ui.button>
                        </form>
                    @endif
                </x-ui.card>
            @endif

            <x-ui.card title="Convênios e Cobertura" subtitle="Vínculos assistenciais para autorização, TISS e faturamento.">
                <div class="space-y-3">
                    @forelse($patient->activeInsurances()->with('provider','plan')->get() as $insurance)
                        <x-billing.patient-insurance-summary :insurance="$insurance" />
                    @empty
                        <x-ui.empty-state icon="receipt" title="Sem convênio ativo" description="Vincule uma cobertura para preparar o fluxo assistencial e financeiro." />
                    @endforelse
                </div>
                @can('create', \App\Modules\Billing\Models\PatientInsurance::class)
                    <div class="mt-4">
                        <x-ui.button :href="route('billing.patient-insurances.create', ['patient_id' => $patient->id])" variant="secondary" icon="receipt">Vincular convênio</x-ui.button>
                    </div>
                @endcan
            </x-ui.card>

            <x-ui.card title="Documentos do Paciente" subtitle="Arquivos privados, versionados e auditáveis.">
                @php($documentMetrics = [
                    'total' => $patient->documents()->count(),
                    'pending' => $patient->documents()->pendingReview()->count(),
                    'expired' => $patient->documents()->expired()->count(),
                    'approved' => $patient->documents()->approved()->count(),
                ])
                <div class="grid gap-3 sm:grid-cols-4">
                    <x-clinical.patient-metric-card label="Total" :value="$documentMetrics['total']" icon="files" />
                    <x-clinical.patient-metric-card label="Pendentes" :value="$documentMetrics['pending']" icon="clock" />
                    <x-clinical.patient-metric-card label="Vencidos" :value="$documentMetrics['expired']" icon="alert-triangle" />
                    <x-clinical.patient-metric-card label="Aprovados" :value="$documentMetrics['approved']" icon="check-circle" />
                </div>
                <div class="mt-4 space-y-3">
                    @forelse($patient->documents()->with('category','currentVersion')->latest()->limit(3)->get() as $document)
                        <div class="flex items-center justify-between gap-4 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-950">{{ $document->title }}</p>
                                <p class="text-xs text-slate-500">{{ $document->category?->name ?? $document->typeLabel() }} · v{{ $document->currentVersion?->version_number ?? '-' }}</p>
                            </div>
                            <x-clinical.document-status-badge :status="$document->status" />
                        </div>
                    @empty
                        <x-ui.empty-state icon="files" title="Sem documentos" description="Envie documentos clínicos, administrativos ou de convênio com storage privado." />
                    @endforelse
                </div>
                <div class="mt-4 flex flex-wrap gap-3">
                    @can('viewAny', [\App\Modules\Clinical\Models\PatientDocument::class, $patient])
                        <x-ui.button :href="route('clinical.patients.documents.index', $patient)" variant="secondary" icon="files">Ver documentos</x-ui.button>
                    @endcan
                    @can('create', [\App\Modules\Clinical\Models\PatientDocument::class, $patient])
                        <x-ui.button :href="route('clinical.patients.documents.create', $patient)" icon="upload">Adicionar documento</x-ui.button>
                    @endcan
                </div>
            </x-ui.card>

            @can('viewAny', [\App\Modules\Clinical\Models\PatientContact::class, $patient])
                <x-ui.card title="Contatos e Responsáveis" subtitle="Vínculos familiares, emergenciais, legais e financeiros com controle LGPD.">
                    @php($contactMetrics = [
                        'total' => $patient->contacts()->count(),
                        'emergency' => $patient->emergencyContacts()->count(),
                        'legal' => $patient->legalResponsibles()->count(),
                        'financial' => $patient->financialResponsibles()->count(),
                        'caregivers' => $patient->caregivers()->count(),
                    ])
                    <div class="grid gap-3 sm:grid-cols-5">
                        <x-clinical.patient-metric-card label="Total" :value="$contactMetrics['total']" icon="users" />
                        <x-clinical.patient-metric-card label="Emergência" :value="$contactMetrics['emergency']" icon="phone-call" />
                        <x-clinical.patient-metric-card label="Legal" :value="$contactMetrics['legal']" icon="shield-check" />
                        <x-clinical.patient-metric-card label="Financeiro" :value="$contactMetrics['financial']" icon="receipt" />
                        <x-clinical.patient-metric-card label="Cuidadores" :value="$contactMetrics['caregivers']" icon="heart-handshake" />
                    </div>
                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        <x-clinical.contact-responsibility-card title="Contato principal" :contact="$patient->primaryContact()->first()" icon="star" />
                        <x-clinical.contact-responsibility-card title="Contato de emergência" :contact="$patient->emergencyContacts()->first()" icon="phone-call" />
                        <x-clinical.contact-responsibility-card title="Responsável legal" :contact="$patient->legalResponsibles()->first()" icon="shield-check" />
                        <x-clinical.contact-responsibility-card title="Responsável financeiro" :contact="$patient->financialResponsibles()->first()" icon="receipt" />
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <x-ui.button :href="route('clinical.patients.contacts.index', $patient)" variant="secondary" icon="users">Gerenciar contatos</x-ui.button>
                        @can('create', [\App\Modules\Clinical\Models\PatientContact::class, $patient])
                            <x-ui.button :href="route('clinical.patients.contacts.create', $patient)" icon="user-plus">Adicionar contato</x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>
            @endcan

            @can('viewAny', [\App\Modules\Clinical\Models\PatientTimelineEvent::class, $patient])
                <x-clinical.patient-clinical-summary :patient="$patient" :summary="$clinicalSummary" />
            @endcan

            <x-ui.card title="Linha do tempo clínica" subtitle="Preparada para prontuário, hemodiálise, exames e prescrições.">
                <x-ui.empty-state icon="file-heart" title="Timeline sem eventos" description="Eventos clínicos aparecem aqui conforme evoluções, exames, documentos e sessões são registrados." />
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-clinical.patient-quick-actions :patient="$patient" :units="\App\Modules\Administration\Models\Unit::query()->orderBy('name')->get()" />
            <x-ui.card title="Auditoria resumida" subtitle="Rastreabilidade LGPD pronta para expansão.">
                <p class="text-sm leading-6 text-slate-600">Criação e alterações deste cadastro são registradas na auditoria enterprise com matrícula, unidade e identificador do paciente.</p>
            </x-ui.card>
        </div>
    </div>
    </div>
</x-layouts.app>
