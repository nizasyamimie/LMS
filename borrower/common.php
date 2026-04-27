<?php

require_once(__DIR__ . '/../include/dbcon.php');
require_once(__DIR__ . '/../session.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'borrower') {
    header('location: ../index.php');
    exit();
}

// ── Constants ─────────────────────────────────────────────────────────────────
define('ALLOWED_BOOKS', 3);
define('ALLOWED_DAYS',  7);
define('PENALTY_RATE',  2.00); // RM per day

// ── Auto-update overdue status + penalty ──────────────────────────────────────
function update_overdue_status(mysqli $con): void
{
    // Step 1 — flip approved → overdue where due_date has passed
    mysqli_query($con,
        "UPDATE borrow_records
         SET status = 'overdue'
         WHERE status = 'approved' AND due_date < NOW()"
    );

    // Step 2 — insert penalty row for overdue loans that don't have one yet
    mysqli_query($con,
        "INSERT INTO penalty (borrow_records_id, user_id, penalty_amount, status, created_at)
         SELECT br.borrow_records_id,
                br.user_id,
                DATEDIFF(NOW(), br.due_date) * " . PENALTY_RATE . ",
                'unpaid',
                NOW()
         FROM borrow_records br
         LEFT JOIN penalty p ON p.borrow_records_id = br.borrow_records_id
         WHERE br.status = 'overdue'
         AND p.penalty_id IS NULL"
    );

    // Step 3 — update penalty_amount daily for unpaid penalties (grows each day)
    mysqli_query($con,
        "UPDATE penalty p
         JOIN borrow_records br ON br.borrow_records_id = p.borrow_records_id
         SET p.penalty_amount = DATEDIFF(NOW(), br.due_date) * " . PENALTY_RATE . "
         WHERE br.status = 'overdue'
         AND p.status = 'unpaid'"
    );
}

// ── Fetch borrower account ────────────────────────────────────────────────────
function borrower_get_account(mysqli $con, int $userId): array
{
    $statement = mysqli_prepare($con, "SELECT * FROM users WHERE user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($statement, "i", $userId);
    mysqli_stmt_execute($statement);
    $result  = mysqli_stmt_get_result($statement);
    $account = mysqli_fetch_assoc($result) ?: [];
    mysqli_stmt_close($statement);

    return $account;
}

// ── Get borrower full name ────────────────────────────────────────────────────
function borrower_full_name(array $borrower): string
{
    return trim(($borrower['firstname'] ?? '') . ' ' . ($borrower['lastname'] ?? ''));
}

// ── Get total unpaid penalties for a user ─────────────────────────────────────
function borrower_get_unpaid_penalty_total(mysqli $con, int $userId): float
{
    $statement = mysqli_prepare($con,
        "SELECT COALESCE(SUM(p.penalty_amount), 0) AS total
         FROM penalty p
         WHERE p.user_id = ? AND p.status = 'unpaid'"
    );
    mysqli_stmt_bind_param($statement, "i", $userId);
    mysqli_stmt_execute($statement);
    $result = mysqli_stmt_get_result($statement);
    $row    = mysqli_fetch_assoc($result) ?: ['total' => 0];
    mysqli_stmt_close($statement);

    return (float) $row['total'];
}

// ── Calculate penalty amount ──────────────────────────────────────────────────
function borrower_calculate_penalty(string $dueDate, ?int $referenceTimestamp = null): float
{
    if (trim($dueDate) === '') {
        return 0.0;
    }

    $dueTimestamp = strtotime($dueDate);
    $nowTimestamp = $referenceTimestamp ?: time();

    if (!$dueTimestamp || $nowTimestamp <= $dueTimestamp) {
        return 0.0;
    }

    $daysLate = (int) floor(($nowTimestamp - $dueTimestamp) / 86400);

    if ($daysLate < 1) {
        return 0.0;
    }

    return round($daysLate * PENALTY_RATE, 2);
}