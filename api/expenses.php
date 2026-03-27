<?php
// ============================================================
// MyFinance API — Expenses
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Session guard for API — return 401 JSON instead of redirecting
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    $db = getDB();

    // --------------------------------------------------------
    // GET handlers
    // --------------------------------------------------------
    if ($method === 'GET') {

        // --- list: all expenses, optionally filtered ---
        if ($action === 'list') {
            $month    = filter_input(INPUT_GET, 'month',    FILTER_VALIDATE_INT);
            $year     = filter_input(INPUT_GET, 'year',     FILTER_VALIDATE_INT);
            $category = $_GET['category'] ?? '';

            $where  = [];
            $params = [];

            if ($month) { $where[] = 'month = ?';    $params[] = $month; }
            if ($year)  { $where[] = 'year = ?';     $params[] = $year;  }
            if ($category && $category !== 'all') {
                $where[] = 'category = ?';
                $params[] = $category;
            }

            $sql = 'SELECT * FROM expenses';
            if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' ORDER BY year DESC, month DESC, created_at DESC';

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // --- summary: totals grouped by category for a given month/year ---
        if ($action === 'summary') {
            $month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT);
            $year  = filter_input(INPUT_GET, 'year',  FILTER_VALIDATE_INT);

            $where  = [];
            $params = [];
            if ($month) { $where[] = 'month = ?'; $params[] = $month; }
            if ($year)  { $where[] = 'year = ?';  $params[] = $year;  }

            $sql = 'SELECT category,
                           COUNT(*) AS count,
                           SUM(amount) AS total,
                           SUM(CASE WHEN paid_at IS NOT NULL THEN amount ELSE 0 END) AS paid,
                           SUM(CASE WHEN paid_at IS NULL     THEN amount ELSE 0 END) AS pending
                    FROM expenses';
            if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' GROUP BY category ORDER BY total DESC';

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // --- monthly_chart: totals grouped by month for a date range ---
        if ($action === 'monthly_chart') {
            $from_year  = filter_input(INPUT_GET, 'from_year',  FILTER_VALIDATE_INT);
            $from_month = filter_input(INPUT_GET, 'from_month', FILTER_VALIDATE_INT);
            $to_year    = filter_input(INPUT_GET, 'to_year',    FILTER_VALIDATE_INT);
            $to_month   = filter_input(INPUT_GET, 'to_month',   FILTER_VALIDATE_INT);

            $from_key = ($from_year * 12) + $from_month;
            $to_key   = ($to_year   * 12) + $to_month;

            $stmt = $db->prepare(
                'SELECT year, month,
                        SUM(amount) AS total,
                        SUM(CASE WHEN paid_at IS NOT NULL THEN amount ELSE 0 END) AS paid,
                        SUM(CASE WHEN paid_at IS NULL     THEN amount ELSE 0 END) AS pending
                 FROM expenses
                 WHERE (year * 12 + month) >= ? AND (year * 12 + month) <= ?
                 GROUP BY year, month
                 ORDER BY year ASC, month ASC'
            );
            $stmt->execute([$from_key, $to_key]);
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // --- dashboard: this month's paid vs pending ---
        if ($action === 'dashboard') {
            $month = (int) date('n');
            $year  = (int) date('Y');

            $stmt = $db->prepare(
                'SELECT
                    SUM(CASE WHEN paid_at IS NOT NULL THEN amount ELSE 0 END) AS total_paid,
                    SUM(CASE WHEN paid_at IS NULL     THEN amount ELSE 0 END) AS total_pending,
                    COUNT(CASE WHEN paid_at IS NOT NULL THEN 1 END)           AS count_paid,
                    COUNT(CASE WHEN paid_at IS NULL     THEN 1 END)           AS count_pending,
                    COUNT(*)                                                  AS total_count
                 FROM expenses
                 WHERE month = ? AND year = ?'
            );
            $stmt->execute([$month, $year]);
            $row = $stmt->fetch();
            $row['month'] = $month;
            $row['year']  = $year;
            echo json_encode($row);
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

        // --- add ---
        if ($action === 'add') {
            $allowed_cats = ['rent','electricity','water','internet','gas',
                             'food','medical_insurance','extra'];

            $category = $data['category'] ?? '';
            if (!in_array($category, $allowed_cats, true)) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid category']);
                exit;
            }

            $amount = filter_var($data['amount'] ?? '', FILTER_VALIDATE_FLOAT);
            $month  = filter_var($data['month']  ?? '', FILTER_VALIDATE_INT);
            $year   = filter_var($data['year']   ?? '', FILTER_VALIDATE_INT);

            if ($amount === false || $amount <= 0) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid amount']);
                exit;
            }
            if (!$month || $month < 1 || $month > 12) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid month']);
                exit;
            }
            if (!$year || $year < 2000 || $year > 2100) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid year']);
                exit;
            }

            $description = trim($data['description'] ?? '');
            $currency    = in_array($data['currency'] ?? 'Bs', ['Bs','USD']) ? $data['currency'] : 'Bs';

            $stmt = $db->prepare(
                'INSERT INTO expenses (category, description, amount, currency, month, year)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$category, $description, $amount, $currency, $month, $year]);

            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            exit;
        }

        // --- mark_paid ---
        if ($action === 'mark_paid') {
            $id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid ID']);
                exit;
            }

            $stmt = $db->prepare(
                'UPDATE expenses SET paid_at = CURDATE() WHERE id = ? AND paid_at IS NULL'
            );
            $stmt->execute([$id]);

            echo json_encode(['success' => true, 'affected' => $stmt->rowCount()]);
            exit;
        }

        // --- unmark_paid ---
        if ($action === 'unmark_paid') {
            $id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['error' => 'Invalid ID']);
                exit;
            }

            $stmt = $db->prepare('UPDATE expenses SET paid_at = NULL WHERE id = ?');
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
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

            $stmt = $db->prepare('DELETE FROM expenses WHERE id = ?');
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
