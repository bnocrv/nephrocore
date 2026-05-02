<?php
/**
 * NephroCore - Controller de LGPD e Privacidade.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';
require_once dirname(__DIR__) . '/Services/PrivacyService.php';

class PrivacyController
{
    private PrivacyService $service;

    public function __construct(PDO $pdo)
    {
        startSecureSession();
        $this->service = new PrivacyService($pdo);
    }

    public function handle(): array
    {
        $filters = $this->filters();

        if (($_GET['export'] ?? '') === 'access_logs_csv') {
            $this->service->exportAccessLogsCsv($filters);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->handlePost();
        }

        $this->auditViewed();

        return [
            'tab' => $this->tab(),
            'filters' => $filters,
            'logs' => $this->service->accessLogs($filters),
            'terms' => $this->service->consentTerms(),
            'patients' => $this->service->patientsForSelect(),
            'users' => $this->service->usersForSelect(),
            'activeTerms' => $this->service->activeTerms(),
            'selectedPatientId' => (int) ($_GET['consent_patient_id'] ?? 0),
            'patientConsents' => ((int) ($_GET['consent_patient_id'] ?? 0)) > 0 ? $this->service->patientConsents((int) $_GET['consent_patient_id']) : [],
            'csrfToken' => $this->csrf(),
            'flash' => $this->consumeFlash(),
        ];
    }

    private function handlePost(): void
    {
        if (!$this->validCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            $this->flash('danger', 'Sessão expirada. Tente novamente.');
            $this->redirect();
        }

        try {
            match ((string) ($_POST['action'] ?? '')) {
                'create_term' => $this->createTerm(),
                'update_term_status' => $this->updateTermStatus(),
                'accept_consent' => $this->acceptConsent(),
                'revoke_consent' => $this->revokeConsent(),
                default => $this->flash('danger', 'Ação inválida.'),
            };
        } catch (InvalidArgumentException $exception) {
            $this->flash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[' . date('Y-m-d H:i:s') . '] Erro em privacidade: ' . $exception->getMessage() . PHP_EOL, 3, dirname(__DIR__, 2) . '/logs/app.log');
            $this->flash('danger', 'Não foi possível concluir a operação.');
        }

        $this->redirect($this->postRedirect());
    }

    private function createTerm(): void
    {
        $this->service->createTerm(
            (string) ($_POST['title'] ?? ''),
            (string) ($_POST['content'] ?? ''),
            (string) ($_POST['version'] ?? ''),
            (int) ($_SESSION['user_id'] ?? 0)
        );
        $this->flash('success', 'Termo criado com sucesso.');
    }

    private function updateTermStatus(): void
    {
        $this->service->updateTermStatus((int) ($_POST['id'] ?? 0), (string) ($_POST['status'] ?? ''));
        $this->flash('success', 'Status do termo atualizado.');
    }

    private function acceptConsent(): void
    {
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $this->service->acceptConsent($patientId, (int) ($_POST['consent_term_id'] ?? 0), (int) ($_SESSION['user_id'] ?? 0));
        $this->flash('success', 'Consentimento registrado.');
    }

    private function revokeConsent(): void
    {
        $this->service->revokeConsent((int) ($_POST['consent_id'] ?? 0), (int) ($_SESSION['user_id'] ?? 0));
        $this->flash('success', 'Consentimento revogado.');
    }

    private function filters(): array
    {
        return [
            'patient_id' => max(0, (int) ($_GET['patient_id'] ?? 0)),
            'user_id' => max(0, (int) ($_GET['user_id'] ?? 0)),
            'start_date' => $this->date('start_date'),
            'end_date' => $this->date('end_date'),
        ];
    }

    private function tab(): string
    {
        $tab = (string) ($_GET['tab'] ?? 'logs');
        return in_array($tab, ['logs', 'terms', 'consents'], true) ? $tab : 'logs';
    }

    private function date(string $key): string
    {
        $value = (string) ($_GET[$key] ?? '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }

    private function auditViewed(): void
    {
        $this->service->auditEvent('privacy_access_log_viewed', 'patient_access_logs');
    }

    private function postRedirect(): string
    {
        $tab = (string) ($_POST['tab'] ?? 'logs');
        $patient = (int) ($_POST['patient_id'] ?? 0);
        if ($tab === 'consents' && $patient > 0) {
            return 'privacy.php?tab=consents&consent_patient_id=' . $patient;
        }
        return 'privacy.php?tab=' . (in_array($tab, ['logs', 'terms', 'consents'], true) ? $tab : 'logs');
    }

    private function csrf(): string
    {
        if (empty($_SESSION['privacy_csrf_token'])) {
            $_SESSION['privacy_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['privacy_csrf_token'];
    }

    private function validCsrf(string $token): bool
    {
        return !empty($_SESSION['privacy_csrf_token']) && hash_equals((string) $_SESSION['privacy_csrf_token'], $token);
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['privacy_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['privacy_flash'] ?? null;
        unset($_SESSION['privacy_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function redirect(string $url = 'privacy.php'): void
    {
        header('Location: ' . $url);
        exit;
    }
}
