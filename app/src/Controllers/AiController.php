<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\AiAssistantService;

final class AiController extends Controller
{
    public function policyPost(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo 'Invalid request (CSRF check failed).';
            return;
        }
        try {
            $this->json(AiAssistantService::policyAnswer((string)$this->input('question', '')));
        } catch (\InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function audit(): void
    {
        $this->requirePermission('users.manage');
        $outputs = App::db()->query(
            'SELECT a.*, u.name AS user_name FROM ai_outputs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT 200'
        )->fetchAll();
        $this->view('ai/audit', [
            'outputs' => $outputs,
            'csrf' => $this->csrfToken(),
        ]);
    }

    public function health(): void
    {
        $this->requirePermission('users.manage');
        $db = App::db();
        $success = $db->query(
            "SELECT created_at, details FROM audit_logs WHERE action = 'ai_gemini_success' ORDER BY id DESC LIMIT 1"
        )->fetch();
        $failure = $db->query(
            "SELECT created_at, details FROM audit_logs WHERE action = 'ai_gemini_failure' ORDER BY id DESC LIMIT 1"
        )->fetch();
        $this->view('ai/health', [
            'success' => $success,
            'failure' => $failure,
            'enabled' => !empty(App::config()['llm']['enabled']),
            'features' => App::config()['ai']['features'] ?? [],
        ]);
    }
}
