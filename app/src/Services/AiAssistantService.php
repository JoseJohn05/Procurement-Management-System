<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use PDO;

final class AiAssistantService
{
    private const DISCLAIMER = 'AI-generated decision aid — verify before acting.';

    public static function bidComparison(int $tenderId): array
    {
        $payload = self::bidComparisonPayload($tenderId);
        $prompt = 'Compare these anonymised, scored bids. Explain the ranking using only the supplied figures. '
            . 'Do not invent supplier identities, prices or facts. Return JSON with text and points. Data: '
            . json_encode($payload, JSON_UNESCAPED_SLASHES);
        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'text' => ['type' => 'STRING'],
                'points' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
            'required' => ['text', 'points'],
        ];
        $fallback = [
            'text' => self::bidFallback($payload),
            'points' => ['The deterministic scores remain authoritative.', 'A human officer must verify the comparison.'],
            'model' => 'template',
        ];
        return self::generate('bid_compare', 'tender', $tenderId, $prompt, $schema, $fallback);
    }

    public static function requestSummary(int $requestId): array
    {
        $payload = self::requestSummaryPayload($requestId);
        $prompt = 'Explain this procurement request using only the supplied structured state. Never invent approvals or facts. '
            . 'Return JSON with text and points. Data: ' . json_encode($payload, JSON_UNESCAPED_SLASHES);
        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'text' => ['type' => 'STRING'],
                'points' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
            'required' => ['text', 'points'],
        ];
        $fallback = [
            'text' => sprintf(
                'Request %s is %s. The amount is in the %s band and budget availability is %s.',
                $payload['reference'], $payload['status'], $payload['amount_band'], $payload['budget_availability_band']
            ),
            'points' => array_map(
                static fn(array $a): string => sprintf('%s: %s', $a['step'], $a['status']),
                $payload['approvals']
            ),
            'model' => 'template',
        ];
        return self::generate('request_summary', 'procurement_request', $requestId, $prompt, $schema, $fallback);
    }

    public static function policyAnswer(string $question): array
    {
        $question = trim(strip_tags($question));
        if ($question === '' || mb_strlen($question) > 300) {
            throw new \InvalidArgumentException('Ask a question between 1 and 300 characters.');
        }
        $payload = self::policyPayload();
        $prompt = 'Answer the internal procurement policy question using only the supplied rules and role/designation knowledge. '
            . 'Cite rule slugs in sources. Do not use web knowledge or invent rules. '
            . 'Return JSON with answer, rules and sources. Question: ' . $question . ' Knowledge: '
            . json_encode($payload, JSON_UNESCAPED_SLASHES);
        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'answer' => ['type' => 'STRING'],
                'rules' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'sources' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
            'required' => ['answer', 'rules', 'sources'],
        ];
        $fallback = [
            'text' => 'The policy assistant is unavailable. Consult the seeded approval rules and user manual.',
            'points' => array_column($payload['rules'], 'slug'),
            'rules' => array_column($payload['rules'], 'slug'),
            'sources' => array_column($payload['rules'], 'slug'),
            'model' => 'template',
        ];
        $result = self::generate('policy', 'policy_question', null, $prompt, $schema, $fallback);
        return [
            'text' => $result['answer'] ?? $result['text'],
            'points' => $result['points'],
            'rules' => $result['rules'] ?? $result['points'],
            'sources' => $result['sources'] ?? $result['points'],
            'model' => $result['model'],
        ];
    }

    public static function supplierSummary(int $supplierId): array
    {
        $payload = self::supplierSummaryPayload($supplierId);
        $prompt = 'Summarise this anonymised supplier performance using only supplied figures. '
            . 'Label uncertainty when data is sparse. Return JSON with text and points. Data: '
            . json_encode($payload, JSON_UNESCAPED_SLASHES);
        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'text' => ['type' => 'STRING'],
                'points' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
            'required' => ['text', 'points'],
        ];
        $fallback = [
            'text' => sprintf(
                'Average evaluation score is %.1f across %d evaluations. On-time delivery rate is %.1f%%; rejected invoices: %d.',
                $payload['average_evaluation_score'], $payload['evaluation_count'],
                $payload['on_time_delivery_rate'], $payload['rejected_invoices_count']
            ),
            'points' => [
                $payload['evaluation_count'] < 3 ? 'Evidence is sparse because there are fewer than three evaluations.' : 'Evaluation history is available.',
                'The deterministic figures remain authoritative.',
            ],
            'model' => 'template',
        ];
        return self::generate('supplier_summary', 'supplier', $supplierId, $prompt, $schema, $fallback);
    }

    public static function bidComparisonPayload(int $tenderId): array
    {
        $db = App::db();
        $stmt = $db->prepare(
            'SELECT e.id, e.total_score, b.status AS bid_status
             FROM evaluations e JOIN bids b ON b.id = e.bid_id
             WHERE e.tender_id = :t ORDER BY e.total_score DESC, e.id'
        );
        $stmt->execute([':t' => $tenderId]);
        $evaluations = $stmt->fetchAll();
        $rows = [];
        foreach ($evaluations as $i => $evaluation) {
            $scoreStmt = $db->prepare(
                'SELECT ec.name, ec.weight, es.normalised_score
                 FROM evaluation_scores es JOIN evaluation_criteria ec ON ec.id = es.criterion_id
                 WHERE es.evaluation_id = :e ORDER BY ec.sort_order'
            );
            $scoreStmt->execute([':e' => (int)$evaluation['id']]);
            $scores = [];
            foreach ($scoreStmt->fetchAll() as $score) {
                $scores[] = [
                    'criterion' => $score['name'],
                    'weight' => (float)$score['weight'],
                    'normalised_score' => (float)$score['normalised_score'],
                ];
            }
            $rows[] = [
                'bid' => 'bid-' . ($i + 1),
                'rank' => $i + 1,
                'total_score' => (float)$evaluation['total_score'],
                'status_label' => (string)$evaluation['bid_status'],
                'criteria' => $scores,
            ];
        }
        return ['tender' => 'tender-' . $tenderId, 'bids' => $rows];
    }

    public static function storedOutput(string $type, string $recordType, int $recordId): ?array
    {
        $stmt = App::db()->prepare(
            'SELECT response FROM ai_outputs WHERE type = :t AND record_type = :r AND record_id = :i
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':t' => $type, ':r' => $recordType, ':i' => $recordId]);
        $response = $stmt->fetchColumn();
        $decoded = is_string($response) ? json_decode($response, true) : null;
        return is_array($decoded) ? $decoded : null;
    }

    private static function requestSummaryPayload(int $requestId): array
    {
        $request = (new \App\Models\RequestModel())->detailed($requestId);
        if (!$request) {
            throw new \InvalidArgumentException('Request not found.');
        }
        $approvals = (new \App\Models\RequestModel())->approvals($requestId);
        $budgetStmt = App::db()->prepare(
            'SELECT total_amount, committed_amount FROM budgets WHERE id = :id LIMIT 1'
        );
        $budgetStmt->execute([':id' => (int)$request['budget_id']]);
        $budget = $budgetStmt->fetch();
        $available = $budget ? (float)$budget['total_amount'] - (float)$budget['committed_amount'] : 0.0;
        return [
            'reference' => $request['reference'],
            'status' => $request['status'],
            'amount_band' => self::amountBand((float)$request['total_amount']),
            'budget_availability_band' => self::availabilityBand($available),
            'approvals' => array_map(static fn(array $a): array => [
                'step' => $a['rule_slug'] ?: ('role-' . $a['role_name']),
                'status' => $a['status'],
            ], $approvals),
            'project_flag' => !empty($request['project_id']),
            'category_flag' => !empty($request['category_id']),
            'contract_flag' => !empty($request['contract_related']),
        ];
    }

    private static function policyPayload(): array
    {
        $db = App::db();
        $rules = $db->query(
            'SELECT ar.slug, r.name AS role_name, ar.min_amount, ar.max_amount, ar.rule_condition,
                    ar.blocking, ar.step_order
             FROM approval_rules ar JOIN roles r ON r.id = ar.role_id
             WHERE ar.active = 1 ORDER BY ar.step_order, ar.slug'
        )->fetchAll();
        $roles = $db->query('SELECT name FROM roles ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
        $designations = $db->query(
            'SELECT name FROM designations WHERE active = 1 ORDER BY name'
        )->fetchAll(PDO::FETCH_COLUMN);
        return [
            'rules' => $rules,
            'roles' => $roles,
            'designations' => $designations,
            'manual' => 'Procurement requests require the seeded approval steps. Human officers approve or reject; AI never changes records.',
        ];
    }

    private static function supplierSummaryPayload(int $supplierId): array
    {
        $db = App::db();
        $evaluation = $db->prepare(
            'SELECT COUNT(*) AS count, COALESCE(AVG(total_score), 0) AS average FROM evaluations WHERE supplier_id = :s'
        );
        $evaluation->execute([':s' => $supplierId]);
        $evaluationRow = $evaluation->fetch();
        $delivery = $db->prepare(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN d.status = \'complete\' AND d.received_at <= DATE_ADD(po.issued_at, INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS ontime
             FROM deliveries d JOIN purchase_orders po ON po.id = d.po_id WHERE po.supplier_id = :s'
        );
        $delivery->execute([':s' => $supplierId]);
        $deliveryRow = $delivery->fetch();
        $rejected = $db->prepare("SELECT COUNT(*) FROM invoices WHERE supplier_id = :s AND status = 'rejected'");
        $rejected->execute([':s' => $supplierId]);
        $totalDeliveries = (int)($deliveryRow['total'] ?? 0);
        $onTime = (int)($deliveryRow['ontime'] ?? 0);
        return [
            'average_evaluation_score' => round((float)$evaluationRow['average'], 2),
            'evaluation_count' => (int)$evaluationRow['count'],
            'on_time_delivery_rate' => $totalDeliveries > 0 ? round($onTime / $totalDeliveries * 100, 2) : 0.0,
            'delivery_count' => $totalDeliveries,
            'rejected_invoices_count' => (int)$rejected->fetchColumn(),
        ];
    }

    private static function generate(
        string $type,
        string $recordType,
        ?int $recordId,
        string $prompt,
        array $schema,
        array $fallback
    ): array {
        $cfg = App::config();
        $featureCfg = $cfg['ai']['features'][$type] ?? false;
        $promptLimit = max(500, (int)($cfg['ai']['prompt_max_chars'] ?? 6000));
        $prompt = mb_substr($prompt, 0, $promptLimit);
        $promptHash = hash('sha256', $prompt);
        $model = 'template';
        $result = $fallback;
        $enabled = !empty($cfg['llm']['enabled']) && !empty($cfg['llm']['api_key']) && !empty($featureCfg);
        if ($enabled && self::rateLimited()) {
            $result = $fallback;
            AuditService::log('ai_rate_limited', 'ai_output', $recordId, ['type' => $type]);
        } elseif ($enabled) {
            try {
                $response = self::geminiRequest($prompt, $schema);
                if ($response !== null) {
                    $model = (string)($cfg['llm']['model'] ?? 'gemini');
                    $parsed = json_decode($response, true);
                    if (is_array($parsed) && self::validResponse($parsed, $schema)) {
                        $result = array_merge($fallback, $parsed);
                        $result['model'] = $model;
                        AuditService::log('ai_gemini_success', 'ai_output', $recordId, ['type' => $type, 'model' => $model]);
                    } else {
                        AuditService::log('ai_gemini_failure', 'ai_output', $recordId, ['type' => $type, 'reason' => 'invalid_response']);
                    }
                } else {
                    AuditService::log('ai_gemini_failure', 'ai_output', $recordId, ['type' => $type, 'reason' => 'request_failed']);
                }
            } catch (\Throwable $e) {
                AuditService::log('ai_gemini_failure', 'ai_output', $recordId, ['type' => $type, 'reason' => $e->getMessage()]);
            }
        }

        $responseLimit = max(500, (int)($cfg['ai']['response_max_chars'] ?? 6000));
        $stored = self::safeResponse($result, $responseLimit);
        $stmt = App::db()->prepare(
            'INSERT INTO ai_outputs (user_id, type, record_type, record_id, prompt_hash, response, model)
             VALUES (:u, :t, :r, :i, :h, :response, :m)'
        );
        $stmt->execute([
            ':u' => App::auth()->check() ? App::auth()->id() : null,
            ':t' => $type, ':r' => $recordType, ':i' => $recordId,
            ':h' => $promptHash, ':response' => json_encode($stored), ':m' => $model,
        ]);
        AuditService::log('ai_output', 'ai_output', $recordId, [
            'type' => $type, 'record_type' => $recordType, 'model' => $model,
        ]);
        return $stored;
    }

    private static function geminiRequest(string $prompt, array $schema): ?string
    {
        $cfg = App::config()['llm'];
        $body = json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0,
                'responseSchema' => $schema,
            ],
        ], JSON_UNESCAPED_SLASHES);
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . rawurlencode($cfg['model']) . ':generateContent?key=' . rawurlencode($cfg['api_key']);
        $tmp = sys_get_temp_dir();
        $prefix = 'ai_' . bin2hex(random_bytes(8));
        $payloadPath = $tmp . '/' . $prefix . '.json';
        $configPath = $tmp . '/' . $prefix . '.cfg';
        $responsePath = $tmp . '/' . $prefix . '.out';
        $errorPath = $tmp . '/' . $prefix . '.err';
        file_put_contents($payloadPath, (string)$body);
        $curl = is_file('C:/Windows/System32/curl.exe') ? 'C:/Windows/System32/curl.exe' : 'curl.exe';
        $config = 'url = "' . str_replace('"', '\\"', $url) . '"' . "\n"
            . "request = POST\nheader = \"Content-Type: application/json\"\n"
            . 'data-binary = "@' . str_replace('\\', '/', $payloadPath) . '"' . "\n"
            . 'max-time = ' . max(5, (int)($cfg['timeout'] ?? 30)) . "\n"
            . "silent\nshow-error\noutput = \"" . str_replace('\\', '/', $responsePath) . "\"\n";
        file_put_contents($configPath, $config);
        exec(escapeshellarg($curl) . ' -K ' . escapeshellarg($configPath) . ' 2> ' . escapeshellarg($errorPath), $output, $status);
        $raw = is_file($responsePath) ? file_get_contents($responsePath) : false;
        @unlink($payloadPath);
        @unlink($configPath);
        @unlink($responsePath);
        @unlink($errorPath);
        if ($status !== 0 || $raw === false) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? (string)($decoded['candidates'][0]['content']['parts'][0]['text'] ?? '') : null;
    }

    private static function rateLimited(): bool
    {
        $limit = max(1, (int)(App::config()['ai']['rate_limit_per_hour'] ?? 20));
        $stmt = App::db()->prepare(
            'SELECT COUNT(*) FROM ai_outputs WHERE user_id = :u AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );
        $stmt->execute([':u' => App::auth()->id()]);
        return (int)$stmt->fetchColumn() >= $limit;
    }

    private static function validResponse(array $parsed, array $schema): bool
    {
        foreach ($schema['required'] ?? [] as $key) {
            if (!array_key_exists($key, $parsed)) {
                return false;
            }
        }
        foreach ($schema['properties'] ?? [] as $key => $property) {
            if (!array_key_exists($key, $parsed)) {
                continue;
            }
            if ($property['type'] === 'STRING' && !is_string($parsed[$key])) {
                return false;
            }
            if ($property['type'] === 'ARRAY' && !is_array($parsed[$key])) {
                return false;
            }
        }
        return true;
    }

    private static function safeResponse(array $result, int $limit): array
    {
        foreach (['text', 'answer'] as $key) {
            if (isset($result[$key])) {
                $result[$key] = mb_substr(strip_tags((string)$result[$key]), 0, $limit);
            }
        }
        foreach (['points', 'rules', 'sources'] as $key) {
            if (isset($result[$key]) && is_array($result[$key])) {
                $result[$key] = array_slice(array_map(
                    static fn(mixed $value): string => mb_substr(strip_tags((string)$value), 0, 500),
                    $result[$key]
                ), 0, 20);
            }
        }
        $result['text'] = $result['text'] ?? $result['answer'] ?? '';
        $result['points'] = $result['points'] ?? [];
        $result['model'] = $result['model'] ?? 'template';
        $result['disclaimer'] = self::DISCLAIMER;
        return $result;
    }

    private static function bidFallback(array $payload): string
    {
        $bids = $payload['bids'] ?? [];
        if (!$bids) {
            return 'No scored bids are available for comparison.';
        }
        $top = $bids[0];
        return sprintf(
            'The highest deterministic score is %s at %.2f/100. Ranking uses the stored criterion scores and weights.',
            $top['bid'], (float)$top['total_score']
        );
    }

    private static function amountBand(float $amount): string
    {
        if ($amount < 250000) return 'under MWK 250,000';
        if ($amount < 1000000) return 'MWK 250,000 to under 1 million';
        if ($amount < 5000000) return 'MWK 1 million to under 5 million';
        if ($amount < 10000000) return 'MWK 5 million to under 10 million';
        return 'MWK 10 million or more';
    }

    private static function availabilityBand(float $available): string
    {
        if ($available <= 0) return 'none';
        if ($available < 1000000) return 'low';
        if ($available < 5000000) return 'medium';
        return 'high';
    }
}
