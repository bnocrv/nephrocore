<?php
/**
 * NephroCore - Controller de exportação PDF.
 *
 * Usa Dompdf quando a biblioteca estiver instalada em vendor/autoload.php.
 * O endpoint valida permissão por tipo de relatório, monta HTML seguro e
 * salva uma cópia em storage/pdfs antes de abrir no navegador.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';
require_once dirname(__DIR__) . '/Services/PrivacyService.php';

class PdfController
{
    private PDO $pdo;
    private string $basePath;
    private PrivacyService $privacy;

    public function __construct(PDO $pdo, string $basePath)
    {
        $this->pdo = $pdo;
        $this->basePath = $basePath;
        $this->privacy = new PrivacyService($pdo);
        startSecureSession();
    }

    public function handle(): void
    {
        $type = (string) ($_GET['type'] ?? '');
        $this->ensureDompdfInstalled();

        [$title, $subtitle, $filename, $html, $auditAction] = match ($type) {
            'patient' => $this->patientPdf(),
            'medical_record' => $this->medicalRecordPdf(),
            'session' => $this->sessionPdf(),
            'finance' => $this->financePdf(),
            'stock' => $this->stockPdf(),
            default => throw new InvalidArgumentException('Tipo de PDF inválido.'),
        };

        $document = $this->wrapDocument($title, $subtitle, $html);
        $this->audit($auditAction, $type, null, ['filename' => $filename]);
        $this->renderPdf($document, $filename);
    }

    private function patientPdf(): array
    {
        $this->requireRole(['admin', 'medico', 'enfermeiro', 'recepcao']);
        $id = $this->positiveId('id');
        $patient = $this->single('SELECT * FROM patients WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$patient) {
            throw new InvalidArgumentException('Paciente não encontrado.');
        }
        $this->privacy->logPatientAccess($id, 'patient_pdf_generated', 'pdf.php');

        $insurances = $this->fetch(
            'SELECT hi.name, hi.registration_code, phi.card_number, phi.valid_until, phi.status
             FROM patient_health_insurances phi
             INNER JOIN health_insurances hi ON hi.id = phi.health_insurance_id
             WHERE phi.patient_id = :id
             ORDER BY phi.status ASC, hi.name ASC',
            ['id' => $id]
        );
        $sessions = $this->fetch(
            'SELECT session_date, shift, status, machine_number, chair_number, pre_weight, post_weight
             FROM dialysis_sessions
             WHERE patient_id = :id
             ORDER BY session_date DESC, id DESC
             LIMIT 10',
            ['id' => $id]
        );
        $records = $this->fetch(
            'SELECT mr.record_type, mr.description, mr.created_at, u.name AS professional_name
             FROM medical_records mr
             INNER JOIN users u ON u.id = mr.created_by
             WHERE mr.patient_id = :id
             ORDER BY mr.created_at DESC
             LIMIT 10',
            ['id' => $id]
        );

        $html = '<section><h2>Dados cadastrais</h2>' . $this->keyValueTable([
            'Nome' => $patient['full_name'] ?? '',
            'CPF' => $patient['cpf'] ?? 'Não informado',
            'CNS' => $patient['cns'] ?? 'Não informado',
            'Nascimento' => $this->dateBr($patient['birth_date'] ?? null),
            'Sexo' => $patient['gender'] ?? '',
            'Telefone' => $patient['phone'] ?? 'Não informado',
            'Email' => $patient['email'] ?? 'Não informado',
            'Cidade/UF' => trim((string) (($patient['city'] ?? '') . ' / ' . ($patient['state'] ?? ''))),
            'Status' => $patient['status'] ?? '',
        ]) . '</section>';

        $html .= '<section><h2>Convênios vinculados</h2>' . $this->table(['Convênio', 'Registro', 'Carteirinha', 'Validade', 'Status'], $insurances, ['name', 'registration_code', 'card_number', 'valid_until', 'status']) . '</section>';
        $html .= '<section><h2>Últimas sessões</h2>' . $this->table(['Data', 'Turno', 'Status', 'Máquina', 'Cadeira', 'Peso pré', 'Peso pós'], $sessions, ['session_date', 'shift', 'status', 'machine_number', 'chair_number', 'pre_weight', 'post_weight']) . '</section>';
        $html .= '<section><h2>Últimos registros de prontuário</h2>' . $this->recordsTable($records) . '</section>';

        return ['Relatório do paciente', (string) $patient['full_name'], $this->fileName('paciente_' . $patient['full_name']), $html, 'pdf_patient_generated'];
    }

    private function medicalRecordPdf(): array
    {
        $this->requireRole(['admin', 'medico', 'enfermeiro']);
        $patientId = $this->positiveId('patient_id');
        $patient = $this->single('SELECT id, full_name, cpf, cns, status FROM patients WHERE id = :id LIMIT 1', ['id' => $patientId]);
        if (!$patient) {
            throw new InvalidArgumentException('Paciente não encontrado.');
        }

        $start = $this->dateParam('start_date');
        $end = $this->dateParam('end_date');
        $type = (string) ($_GET['record_type'] ?? ($_GET['type_filter'] ?? ''));
        $allowedTypes = ['', 'evolucao_medica', 'evolucao_enfermagem', 'observacao', 'prescricao'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = '';
        }

        $where = ['mr.patient_id = :patient_id'];
        $params = ['patient_id' => $patientId];
        if ($start !== null) { $where[] = 'DATE(mr.created_at) >= :start_date'; $params['start_date'] = $start; }
        if ($end !== null) { $where[] = 'DATE(mr.created_at) <= :end_date'; $params['end_date'] = $end; }
        if ($type !== '') { $where[] = 'mr.record_type = :record_type'; $params['record_type'] = $type; }

        $records = $this->fetch(
            'SELECT mr.record_type, mr.description, mr.created_at, u.name AS professional_name, u.role AS professional_role
             FROM medical_records mr
             INNER JOIN users u ON u.id = mr.created_by
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY mr.created_at ASC',
            $params
        );

        $period = ($start ? $this->dateBr($start) : 'início') . ' até ' . ($end ? $this->dateBr($end) : 'hoje');
        $html = '<section><h2>Paciente</h2>' . $this->keyValueTable([
            'Nome' => $patient['full_name'],
            'CPF' => $patient['cpf'] ?? 'Não informado',
            'CNS' => $patient['cns'] ?? 'Não informado',
            'Status' => $patient['status'],
            'Período' => $period,
        ]) . '</section>';
        $html .= '<section><h2>Registros em ordem cronológica</h2>' . $this->recordsTable($records, true) . '</section>';

        return ['Prontuário eletrônico', (string) $patient['full_name'], $this->fileName('prontuario_' . $patient['full_name']), $html, 'pdf_medical_record_generated'];
    }

    private function sessionPdf(): array
    {
        $this->requireRole(['admin', 'medico', 'enfermeiro']);
        $id = $this->positiveId('id');
        $session = $this->single(
            'SELECT ds.*, p.full_name, p.cpf, p.cns, p.birth_date
             FROM dialysis_sessions ds
             INNER JOIN patients p ON p.id = ds.patient_id
             WHERE ds.id = :id LIMIT 1',
            ['id' => $id]
        );
        if (!$session) {
            throw new InvalidArgumentException('Sessão não encontrada.');
        }

        $html = '<section><h2>Dados do paciente</h2>' . $this->keyValueTable([
            'Paciente' => $session['full_name'],
            'CPF' => $session['cpf'] ?? 'Não informado',
            'CNS' => $session['cns'] ?? 'Não informado',
            'Nascimento' => $this->dateBr($session['birth_date'] ?? null),
        ]) . '</section>';
        $html .= '<section><h2>Dados da sessão</h2>' . $this->keyValueTable([
            'Data' => $this->dateBr($session['session_date'] ?? null),
            'Turno' => $session['shift'] ?? '',
            'Status' => $session['status'] ?? '',
            'Máquina' => $session['machine_number'] ?? 'Não informado',
            'Cadeira' => $session['chair_number'] ?? 'Não informado',
            'Início/Fim' => trim((string) (($session['start_time'] ?? '-') . ' / ' . ($session['end_time'] ?? '-'))),
        ]) . '</section>';
        $html .= '<section><h2>Parâmetros clínicos</h2>' . $this->keyValueTable([
            'Peso pré' => ($session['pre_weight'] ?? '-') . ' kg',
            'Peso pós' => ($session['post_weight'] ?? '-') . ' kg',
            'Peso seco' => ($session['dry_weight'] ?? '-') . ' kg',
            'PA inicial' => ($session['systolic_pressure_start'] ?? '-') . '/' . ($session['diastolic_pressure_start'] ?? '-'),
            'PA final' => ($session['systolic_pressure_end'] ?? '-') . '/' . ($session['diastolic_pressure_end'] ?? '-'),
            'FC inicial/final' => ($session['heart_rate_start'] ?? '-') . ' / ' . ($session['heart_rate_end'] ?? '-'),
            'Temperatura inicial/final' => ($session['temperature_start'] ?? '-') . ' / ' . ($session['temperature_end'] ?? '-'),
            'UF prevista' => ($session['ultrafiltration_goal'] ?? '-') . ' L',
            'UF atingida' => ($session['ultrafiltration_achieved'] ?? '-') . ' L',
        ]) . '</section>';
        $html .= '<section><h2>Observações</h2>' . $this->keyValueTable([
            'Intercorrências' => $session['complications'] ?? 'Sem registro',
            'Notas de enfermagem' => $session['nursing_notes'] ?? 'Sem registro',
            'Notas médicas' => $session['medical_notes'] ?? 'Sem registro',
        ]) . '</section>';

        return ['Sessão de diálise', 'Sessão #' . $id, $this->fileName('sessao_' . $id), $html, 'pdf_session_generated'];
    }

    private function financePdf(): array
    {
        $this->requireRole(['admin', 'financeiro']);
        $filters = [
            'type' => $this->enumParam('account_type', ['pagar', 'receber']),
            'status' => $this->enumParam('status', ['aberto', 'pago', 'cancelado', 'vencido']),
            'start_date' => $this->dateParam('start_date'),
            'end_date' => $this->dateParam('end_date'),
            'patient_id' => $this->optionalId('patient_id'),
            'health_insurance_id' => $this->optionalId('health_insurance_id'),
        ];
        $where = [];
        $params = [];
        foreach (['type', 'status', 'patient_id', 'health_insurance_id'] as $field) {
            if ($filters[$field] !== null) { $where[] = 'fa.' . $field . ' = :' . $field; $params[$field] = $filters[$field]; }
        }
        if ($filters['start_date'] !== null) { $where[] = 'fa.due_date >= :start_date'; $params['start_date'] = $filters['start_date']; }
        if ($filters['end_date'] !== null) { $where[] = 'fa.due_date <= :end_date'; $params['end_date'] = $filters['end_date']; }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $accounts = $this->fetch(
            "SELECT fa.*, p.full_name AS patient_name, hi.name AS insurance_name
             FROM financial_accounts fa
             LEFT JOIN patients p ON p.id = fa.patient_id
             LEFT JOIN health_insurances hi ON hi.id = fa.health_insurance_id
             {$whereSql}
             ORDER BY fa.due_date ASC, fa.id ASC",
            $params
        );
        $totals = ['pagar' => 0.0, 'receber' => 0.0];
        foreach ($accounts as $account) {
            $totals[$account['type']] += (float) $account['amount'];
        }

        $rows = array_map(fn(array $a): array => [
            'type' => $a['type'],
            'description' => $a['description'],
            'category' => $a['category'] ?? '',
            'amount' => $this->moneyBr($a['amount']),
            'due_date' => $this->dateBr($a['due_date']),
            'payment_date' => $this->dateBr($a['payment_date'] ?? null),
            'status' => $a['status'],
            'patient_name' => $a['patient_name'] ?? '',
            'insurance_name' => $a['insurance_name'] ?? '',
        ], $accounts);

        $html = '<section><h2>Totais</h2>' . $this->keyValueTable([
            'Total a receber' => $this->moneyBr($totals['receber']),
            'Total a pagar' => $this->moneyBr($totals['pagar']),
            'Quantidade de contas' => count($accounts),
        ]) . '</section>';
        $html .= '<section><h2>Contas financeiras</h2>' . $this->table(['Tipo', 'Descrição', 'Categoria', 'Valor', 'Vencimento', 'Pagamento', 'Status', 'Paciente', 'Convênio'], $rows, ['type', 'description', 'category', 'amount', 'due_date', 'payment_date', 'status', 'patient_name', 'insurance_name']) . '</section>';

        return ['Relatório financeiro', 'Contas a pagar e receber', $this->fileName('financeiro'), $html, 'pdf_finance_generated'];
    }

    private function stockPdf(): array
    {
        $this->requireRole(['admin', 'estoque', 'enfermeiro', 'medico']);
        $special = (string) ($_GET['special'] ?? '');
        $includeMovements = ($_GET['movements'] ?? '') === '1';
        $where = [];
        if ($special === 'expired') { $where[] = 'expiration_date IS NOT NULL AND expiration_date < CURDATE()'; }
        if ($special === 'below_minimum') { $where[] = 'current_quantity < minimum_quantity'; }
        if ($special === 'active') { $where[] = "status = 'ativo'"; }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $items = $this->fetch("SELECT * FROM stock_items {$whereSql} ORDER BY name ASC", []);
        $rows = array_map(fn(array $i): array => [
            'name' => $i['name'],
            'category' => $i['category'],
            'unit' => $i['unit'],
            'current_quantity' => $i['current_quantity'],
            'minimum_quantity' => $i['minimum_quantity'],
            'batch_number' => $i['batch_number'] ?? '',
            'expiration_date' => $this->dateBr($i['expiration_date'] ?? null),
            'supplier' => $i['supplier'] ?? '',
            'status' => $i['status'],
        ], $items);

        $html = '<section><h2>Itens de estoque</h2>' . $this->table(['Item', 'Categoria', 'Un.', 'Qtd. atual', 'Qtd. mínima', 'Lote', 'Vencimento', 'Fornecedor', 'Status'], $rows, ['name', 'category', 'unit', 'current_quantity', 'minimum_quantity', 'batch_number', 'expiration_date', 'supplier', 'status']) . '</section>';

        if ($includeMovements) {
            $movements = $this->fetch(
                'SELECT sm.created_at, si.name, sm.movement_type, sm.quantity, sm.reason, u.name AS user_name
                 FROM stock_movements sm
                 INNER JOIN stock_items si ON si.id = sm.stock_item_id
                 LEFT JOIN users u ON u.id = sm.created_by
                 ORDER BY sm.created_at DESC
                 LIMIT 200',
                []
            );
            $html .= '<section><h2>Movimentações recentes</h2>' . $this->table(['Data', 'Item', 'Tipo', 'Qtd.', 'Motivo', 'Usuário'], $movements, ['created_at', 'name', 'movement_type', 'quantity', 'reason', 'user_name']) . '</section>';
        }

        return ['Relatório de estoque', 'Itens, vencimentos e estoque mínimo', $this->fileName('estoque'), $html, 'pdf_stock_generated'];
    }

    private function ensureDompdfInstalled(): void
    {
        $autoload = $this->basePath . '/vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (!class_exists('Dompdf\\Dompdf')) {
            http_response_code(500);
            echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Dompdf não instalado</title><body style="font-family:Arial,sans-serif;padding:32px;max-width:850px"><h1>Biblioteca PDF não instalada</h1><p>Para gerar PDFs profissionais no NephroCore, instale o Dompdf pelo Composer na pasta do projeto:</p><pre style="background:#f3f4f6;padding:16px;border-radius:8px">cd C:\\laragon\\www\\nephrocore
composer require dompdf/dompdf</pre><p>Depois recarregue esta página. Nenhum dado sensível foi exibido.</p></body></html>';
            exit;
        }
    }

    private function renderPdf(string $html, string $filename): void
    {
        $options = new Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $canvas->page_text(520, 820, 'Página {PAGE_NUM} de {PAGE_COUNT}', $font, 8, [0.25, 0.25, 0.25]);

        $output = $dompdf->output();
        $path = $this->basePath . '/storage/pdfs/' . $filename;
        file_put_contents($path, $output);

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($output));
        echo $output;
        exit;
    }

    private function wrapDocument(string $title, string $subtitle, string $body): string
    {
        $issuedAt = date('d/m/Y H:i');
        $issuer = (string) ($_SESSION['user_name'] ?? 'Usuário');
        return '<!doctype html><html lang="pt-BR"><head><meta charset="UTF-8"><style>
            @page { margin: 118px 36px 70px 36px; }
            body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 11px; line-height: 1.45; }
            header { position: fixed; top: -88px; left: 0; right: 0; height: 76px; border-bottom: 2px solid #0f766e; }
            footer { position: fixed; bottom: -46px; left: 0; right: 0; height: 34px; border-top: 1px solid #d8e5df; color: #667085; text-align: center; font-size: 9px; padding-top: 10px; }
            h1 { margin: 0; color: #134e4a; font-size: 24px; }
            h2 { margin: 18px 0 8px; color: #0f766e; font-size: 15px; border-bottom: 1px solid #d8e5df; padding-bottom: 4px; }
            .subtitle { color: #667085; font-size: 12px; margin-top: 4px; }
            .meta { margin-top: 8px; color: #475569; font-size: 10px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
            th { background: #0f766e; color: #fff; text-align: left; font-size: 9px; padding: 6px; }
            td { border: 1px solid #d8e5df; padding: 6px; vertical-align: top; }
            .kv th { width: 28%; background: #eef4f1; color: #134e4a; }
            .empty { padding: 14px; color: #667085; border: 1px solid #d8e5df; }
            .record { border: 1px solid #d8e5df; padding: 10px; margin-bottom: 10px; border-left: 4px solid #0f766e; }
            .record strong { color: #134e4a; }
        </style></head><body><header><h1>NephroCore</h1><div class="subtitle">' . $this->h($title) . ' - ' . $this->h($subtitle) . '</div><div class="meta">Emissão: ' . $this->h($issuedAt) . ' | Usuário emissor: ' . $this->h($issuer) . '</div></header><footer>© 2026 Desenvolvido por Bruno Carvalho</footer><main>' . $body . '</main></body></html>';
    }

    private function keyValueTable(array $data): string
    {
        $html = '<table class="kv"><tbody>';
        foreach ($data as $key => $value) {
            $html .= '<tr><th>' . $this->h((string) $key) . '</th><td>' . nl2br($this->h((string) ($value ?: 'Não informado'))) . '</td></tr>';
        }
        return $html . '</tbody></table>';
    }

    private function table(array $headers, array $rows, array $keys): string
    {
        if (!$rows) {
            return '<div class="empty">Nenhum dado encontrado.</div>';
        }
        $html = '<table><thead><tr>';
        foreach ($headers as $header) {
            $html .= '<th>' . $this->h((string) $header) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($keys as $key) {
                $html .= '<td>' . nl2br($this->h((string) ($row[$key] ?? ''))) . '</td>';
            }
            $html .= '</tr>';
        }
        return $html . '</tbody></table>';
    }

    private function recordsTable(array $records, bool $chronological = false): string
    {
        if (!$records) {
            return '<div class="empty">Nenhum registro encontrado.</div>';
        }
        $html = '';
        foreach ($records as $record) {
            $html .= '<article class="record"><strong>' . $this->h((string) $record['record_type']) . '</strong> - ' . $this->h((string) ($record['professional_name'] ?? '')) . ' ' . $this->h((string) ($record['professional_role'] ?? '')) . '<br><small>' . $this->h((string) $record['created_at']) . '</small><p>' . nl2br($this->h((string) $record['description'])) . '</p></article>';
        }
        return $html;
    }

    private function requireRole(array $roles): void
    {
        if (!in_array((string) ($_SESSION['user_role'] ?? ''), $roles, true)) {
            http_response_code(403);
            throw new RuntimeException('Você não tem permissão para gerar este PDF.');
        }
    }

    private function positiveId(string $key): int
    {
        $id = (int) ($_GET[$key] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Identificador inválido.');
        }
        return $id;
    }

    private function optionalId(string $key): ?int
    {
        $id = (int) ($_GET[$key] ?? 0);
        return $id > 0 ? $id : null;
    }

    private function dateParam(string $key): ?string
    {
        $date = trim((string) ($_GET[$key] ?? ''));
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;
    }

    private function enumParam(string $key, array $allowed): ?string
    {
        $value = (string) ($_GET[$key] ?? '');
        return in_array($value, $allowed, true) ? $value : null;
    }

    private function fetch(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function single(string $sql, array $params): ?array
    {
        $rows = $this->fetch($sql, $params);
        return $rows[0] ?? null;
    }

    private function h(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function dateBr(?string $date): string
    {
        return $date ? date('d/m/Y', strtotime($date)) : 'Não informado';
    }

    private function moneyBr(float|string|null $value): string
    {
        return 'R$ ' . number_format((float) $value, 2, ',', '.');
    }

    private function fileName(string $base): string
    {
        $base = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base) ?: $base;
        $base = strtolower(preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $base) ?? 'relatorio');
        $base = trim($base, '_') ?: 'relatorio';
        return $base . '_' . date('Y-m-d') . '.pdf';
    }

    private function audit(string $action, string $table, ?int $recordId, ?array $newData): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent, created_at)
                 VALUES (:user_id, :action, :table_name, :record_id, NULL, :new_data, :ip_address, :user_agent, NOW())'
            );
            $stmt->execute([
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => $action,
                'table_name' => $table,
                'record_id' => $recordId,
                'new_data' => $newData ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable) {
            // Falha de auditoria não deve expor erro técnico nem quebrar o PDF.
        }
    }
}
