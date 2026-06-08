<?php
// ============================================================
// MyFinance API — Investments
//
// Record types:
//   entry     — raw capital put in
//   valuation — total current portfolio value (capital + gains)
//
// Revenue = latest valuation − total capital entries
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../config.php';
require_once __DIR__ . '/validation.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Helper: compute summary fields from raw DB row
function buildSummary(array $row): array
{
    $capital  = (float) ($row['total_capital']  ?? 0);
    $valuation = isset($row['current_value']) && $row['current_value'] !== null
        ? (float) $row['current_value']
        : null;

    $revenue     = $valuation !== null ? $valuation - $capital : null;
    $revenue_pct = ($capital > 0 && $revenue !== null)
        ? round(($revenue / $capital) * 100, 2)
        : null;

    return array_merge($row, [
        'total_capital'  => round($capital, 2),
        'current_value'  => $valuation !== null ? round($valuation, 2) : null,
        'revenue'        => $revenue !== null ? round($revenue, 2) : null,
        'revenue_pct'    => $revenue_pct,
    ]);
}

try {
    $db = getDB();

    // --------------------------------------------------------
    // GET handlers
    // --------------------------------------------------------
    if ($method === 'GET') {

        // --- list: summary per investment ---
        if ($action === 'list') {
            $stmt = $db->query(
                'SELECT
                    i.name,
                    COALESCE(SUM(CASE WHEN i.type = "entry" THEN i.amount ELSE 0 END), 0) AS total_capital,
                    (SELECT i2.amount FROM investments i2
                     WHERE i2.name = i.name AND i2.type = "valuation"
                     ORDER BY i2.investment_date DESC, i2.id DESC LIMIT 1) AS current_value,
                    COUNT(CASE WHEN i.type = "entry"     THEN 1 END) AS entry_count,
                    COUNT(CASE WHEN i.type = "valuation" THEN 1 END) AS valuation_count
                 FROM investments i
                 GROUP BY i.name
                 ORDER BY i.name'
            );
            $rows = array_map('buildSummary', $stmt->fetchAll());
            echo json_encode($rows);
            exit;
        }

        // --- transactions: all rows for one investment, newest first ---
        if ($action === 'transactions') {
            $name = $_GET['name'] ?? '';
            if (!in_array($name, ['stocks','delfi_stellar'], true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid investment name']);
                exit;
            }

            $stmt = $db->prepare(
                'SELECT * FROM investments WHERE name = ?
                 ORDER BY investment_date DESC, id DESC'
            );
            $stmt->execute([$name]);
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // --- chart_data: valuation points + cumulative capital at each point ---
        if ($action === 'chart_data') {
            $name = $_GET['name'] ?? '';
            if (!in_array($name, ['stocks','delfi_stellar'], true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid investment name']);
                exit;
            }

            // For each valuation, calculate how much capital had been entered
            // up to (and including) that point in time.
            $stmt = $db->prepare(
                'SELECT
                    v.investment_date,
                    v.amount AS portfolio_value,
                    (SELECT COALESCE(SUM(e.amount), 0)
                     FROM investments e
                     WHERE e.name = v.name
                       AND e.type = "entry"
                       AND (e.investment_date < v.investment_date
                            OR (e.investment_date = v.investment_date AND e.id <= v.id))
                    ) AS capital_at_point
                 FROM investments v
                 WHERE v.name = ? AND v.type = "valuation"
                 ORDER BY v.investment_date ASC, v.id ASC'
            );
            $stmt->execute([$name]);
            $rows = $stmt->fetchAll();

            $labels    = [];
            $values    = [];
            $capitals  = [];

            foreach ($rows as $r) {
                $labels[]   = $r['investment_date'];
                $values[]   = (float) $r['portfolio_value'];
                $capitals[] = (float) $r['capital_at_point'];
            }

            echo json_encode([
                'labels'   => $labels,
                'values'   => $values,    // portfolio value line
                'capitals' => $capitals,  // capital invested line
            ]);
            exit;
        }

        // --- dashboard: summary of every investment ---
        if ($action === 'dashboard') {
            $stmt = $db->query(
                'SELECT
                    i.name,
                    COALESCE(SUM(CASE WHEN i.type = "entry" THEN i.amount ELSE 0 END), 0) AS total_capital,
                    (SELECT i2.amount FROM investments i2
                     WHERE i2.name = i.name AND i2.type = "valuation"
                     ORDER BY i2.investment_date DESC, i2.id DESC LIMIT 1) AS current_value
                 FROM investments i
                 GROUP BY i.name'
            );
            $rows = array_map('buildSummary', $stmt->fetchAll());
            echo json_encode($rows);
            exit;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
        exit;
    }

    // --------------------------------------------------------
    // POST handlers
    // --------------------------------------------------------
    if ($method === 'POST') {
        $data   = json_decode(file_get_contents('php://input'), true) ?? [];
        $action = $data['action'] ?? $action;

        // --- add record ---
        if ($action === 'add') {
            $name   = $data['name'] ?? '';
            $type   = $data['type'] ?? '';
            $date   = $data['investment_date'] ?? '';
            $notes  = trim($data['notes'] ?? '');

            if (!in_array($name, ['stocks','delfi_stellar'], true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid investment name']);
                exit;
            }
            if (!in_array($type, ['entry','valuation'], true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Type must be "entry" or "valuation"']);
                exit;
            }
            // entry may be negative (a capital withdrawal); valuation must be > 0
            $amountResult = validateInvestmentAmount($data['amount'] ?? '', $type);
            if (isset($amountResult['error'])) {
                http_response_code(422);
                echo json_encode(['error' => $amountResult['error']]);
                exit;
            }
            $amount = $amountResult['amount'];

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid date']);
                exit;
            }

            $stmt = $db->prepare(
                'INSERT INTO investments (name, type, amount, investment_date, notes)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $type, $amount, $date, $notes]);

            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            exit;
        }

        // --- delete ---
        if ($action === 'delete') {
            $id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid ID']);
                exit;
            }

            $stmt = $db->prepare('DELETE FROM investments WHERE id = ?');
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
