<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use PDO;

final class EvaluationService
{
    /**
     * Tier 1: transparent multi-criteria scoring. The formula is:
     * total = sum(normalised criterion score x weight / 100).
     * No supplier identifiers or prices are sent anywhere.
     *
     * @return array{total: float, scores: array<int, array{criterion: string, raw: float, normalised: float, weighted: float}>}
     */
    public static function score(int $tenderId, int $bidId): array
    {
        $db = App::db();
        $bidStmt = $db->prepare('SELECT * FROM bids WHERE id = :b LIMIT 1');
        $bidStmt->execute([':b' => $bidId]);
        $bid = $bidStmt->fetch();
        if (!$bid) {
            throw new \InvalidArgumentException('Bid not found');
        }

        $tenderStmt = $db->prepare('SELECT * FROM tenders WHERE id = :t LIMIT 1');
        $tenderStmt->execute([':t' => $tenderId]);
        $tender = $tenderStmt->fetch();

        $all = $db->prepare('SELECT total_price, lead_time_days FROM bids WHERE tender_id = :t');
        $all->execute([':t' => $tenderId]);
        $bids = $all->fetchAll();
        $prices = array_map(static fn($b) => (float)$b['total_price'], $bids);
        $leads = array_map(static fn($b) => (float)($b['lead_time_days'] ?? 0), $bids);
        $minP = min($prices ?: [0]);
        $maxP = max($prices ?: [0]);
        $minL = min($leads ?: [0]);
        $maxL = max($leads ?: [0]);

        $supplierStmt = $db->prepare('SELECT * FROM suppliers WHERE id = :s LIMIT 1');
        $supplierStmt->execute([':s' => $bid['supplier_id']]);
        $supplier = $supplierStmt->fetch();

        $docStmt = $db->prepare('SELECT COUNT(*) FROM supplier_documents WHERE supplier_id = :s');
        $docStmt->execute([':s' => $bid['supplier_id']]);
        $docCount = (int)$docStmt->fetchColumn();

        $onTime = self::onTimeRate((int)$bid['supplier_id']);
        $budget = $tender && $tender['budget_id'] ? self::budgetFor((int)$tender['budget_id']) : 0.0;

        $raw = [
            'right_quality' => $onTime,
            'right_price'   => self::lowerIsBetter((float)$bid['total_price'], $minP, $maxP, $budget),
            'right_place'   => stripos((string)($supplier['address'] ?? ''), 'Blantyre') !== false ? 100.0 : 70.0,
            'right_time'    => self::lowerIsBetter((float)($bid['lead_time_days'] ?? 0), $minL, $maxL, 30.0),
            'right_product' => 90.0,
            'compliance'    => ($supplier && $supplier['status'] === 'verified' ? 70.0 : 30.0) + min(30.0, $docCount * 10.0),
        ];

        $criteria = $db->query('SELECT * FROM evaluation_criteria WHERE active = 1 ORDER BY sort_order')->fetchAll();
        $scores = [];
        $total = 0.0;
        foreach ($criteria as $c) {
            $norm = max(0.0, min(100.0, (float)($raw[$c['slug']] ?? 0)));
            $weight = (float)$c['weight'];
            $weighted = $norm * $weight / 100.0;
            $total += $weighted;
            $scores[] = [
                'criterion'   => $c['slug'],
                'name'        => $c['name'],
                'raw'         => (float)($raw[$c['slug']] ?? 0),
                'normalised'  => $norm,
                'weight'      => $weight,
                'weighted'    => $weighted,
            ];
        }

        return ['total' => round($total, 2), 'scores' => $scores];
    }

    public static function store(int $tenderId, int $bidId, array $result, ?string $rationale): int
    {
        $db = App::db();
        $bid = $db->prepare('SELECT supplier_id FROM bids WHERE id = :b LIMIT 1');
        $bid->execute([':b' => $bidId]);
        $supplierId = (int)$bid->fetchColumn();

        $stmt = $db->prepare(
            'INSERT INTO evaluations (tender_id, supplier_id, bid_id, total_score, rationale, model, created_by)
             VALUES (:t, :s, :b, :sc, :r, :m, :u)'
        );
        $stmt->execute([
            ':t' => $tenderId, ':s' => $supplierId, ':b' => $bidId,
            ':sc' => $result['total'], ':r' => $rationale, ':m' => 'tier1-5rs', ':u' => App::auth()->id(),
        ]);
        $evaluationId = (int)$db->lastInsertId();

        $ins = $db->prepare(
            'INSERT INTO evaluation_scores (evaluation_id, criterion_id, raw_value, normalised_score, weighted_score)
             VALUES (:e, :c, :r, :n, :w)'
        );
        $crit = $db->prepare('SELECT id, slug FROM evaluation_criteria');
        $crit->execute();
        $map = [];
        foreach ($crit->fetchAll() as $c) {
            $map[$c['slug']] = (int)$c['id'];
        }
        foreach ($result['scores'] as $s) {
            $ins->execute([
                ':e' => $evaluationId, ':c' => $map[$s['criterion']] ?? 0,
                ':r' => $s['raw'], ':n' => $s['normalised'], ':w' => $s['weighted'],
            ]);
        }
        return $evaluationId;
    }

    /** Tier 2: optional hosted rationale. Sends only criterion names, weights and scores. */
    public static function rationale(array $result): string
    {
        $template = self::templateRationale($result);
        $cfg = App::config()['llm'];
        if (empty($cfg['enabled']) || empty($cfg['api_key'])) {
            return $template;
        }

        $payload = [];
        foreach ($result['scores'] as $s) {
            $payload[] = ['criterion' => $s['name'], 'weight' => $s['weight'], 'score' => round($s['normalised'], 1)];
        }
        $prompt = 'You are assisting a procurement officer. Given only these criterion names, weights and 0-100 scores '
            . '(no supplier names, prices or confidential figures), write two short sentences explaining the overall result. '
            . 'Do not invent facts. Return JSON with a single "rationale" string. Data: ' . json_encode($payload);

        $body = json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0,
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => ['rationale' => ['type' => 'STRING']],
                    'required' => ['rationale'],
                ],
            ],
        ]);

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . rawurlencode($cfg['model']) . ':generateContent?key=' . rawurlencode($cfg['api_key']);
        $response = self::geminiRequest($url, $body, (int)($cfg['timeout'] ?? 30));
        if ($response === null) {
            return $template;
        }
        $json = json_decode($response, true);
        $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($text, true);
        return is_array($parsed) && !empty($parsed['rationale']) ? (string)$parsed['rationale'] : $template;
    }

    /** Use system curl.exe (Schannel) with a temp config so the key is not in process arguments. */
    private static function geminiRequest(string $url, string $body, int $timeout): ?string
    {
        $tmp = sys_get_temp_dir();
        $prefix = 'gemini_' . bin2hex(random_bytes(8));
        $payloadPath = $tmp . '/' . $prefix . '.json';
        $configPath = $tmp . '/' . $prefix . '.cfg';
        $responsePath = $tmp . '/' . $prefix . '.out';
        $errorPath = $tmp . '/' . $prefix . '.err';

        file_put_contents($payloadPath, $body);
        $curl = 'C:/Windows/System32/curl.exe';
        if (!is_file($curl)) {
            $curl = 'curl.exe';
        }
        $config = 'url = "' . str_replace('"', '\\"', $url) . '"' . "\n"
            . "request = POST\n"
            . "header = \"Content-Type: application/json\"\n"
            . 'data-binary = "@' . str_replace('\\', '/', $payloadPath) . '"' . "\n"
            . 'max-time = ' . max(5, $timeout) . "\n"
            . "silent\nshow-error\n"
            . 'output = "' . str_replace('\\', '/', $responsePath) . '"' . "\n";
        file_put_contents($configPath, $config);

        $command = escapeshellarg($curl) . ' -K ' . escapeshellarg($configPath) . ' 2> ' . escapeshellarg($errorPath);
        exec($command, $output, $status);
        $response = is_file($responsePath) ? file_get_contents($responsePath) : false;

        @unlink($payloadPath);
        @unlink($configPath);
        @unlink($responsePath);
        @unlink($errorPath);

        return $status === 0 && $response !== false ? $response : null;
    }

    public static function templateRationale(array $result): string
    {
        usort($result['scores'], static fn($a, $b) => $b['weighted'] <=> $a['weighted']);
        $best = $result['scores'][0] ?? null;
        $worst = $result['scores'][count($result['scores']) - 1] ?? null;
        if (!$best || !$worst) {
            return 'Weighted 5 Rs score calculated from the recorded criteria.';
        }
        return sprintf(
            'Weighted 5 Rs score: %.2f/100. Strongest area: %s (%.0f/100); weakest area: %s (%.0f/100). '
            . 'This is a decision aid only and requires human approval.',
            $result['total'], $best['name'], $best['normalised'], $worst['name'], $worst['normalised']
        );
    }

    private static function lowerIsBetter(float $value, float $min, float $max, float $ceiling): float
    {
        $upper = $max > $min ? $max : ($value > 0 ? $value * 1.2 : $ceiling);
        if ($upper <= 0) {
            return 100.0;
        }
        $score = ($upper - $value) / $upper * 100.0;
        return max(0.0, min(100.0, $score));
    }

    private static function onTimeRate(int $supplierId): float
    {
        $db = App::db();
        $stmt = $db->prepare(
            'SELECT COUNT(*) AS total, SUM(CASE WHEN d.status = \'complete\' AND d.received_at <= DATE_ADD(po.issued_at, INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS ontime
             FROM deliveries d JOIN purchase_orders po ON po.id = d.po_id WHERE po.supplier_id = :s'
        );
        $stmt->execute([':s' => $supplierId]);
        $row = $stmt->fetch();
        if (!$row || (int)$row['total'] === 0) {
            return 80.0; // neutral prior for suppliers with no delivery history
        }
        return (float)$row['ontime'] / (float)$row['total'] * 100.0;
    }

    private static function budgetFor(int $budgetId): float
    {
        $stmt = App::db()->prepare('SELECT total_amount FROM budgets WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $budgetId]);
        return (float)$stmt->fetchColumn();
    }
}
