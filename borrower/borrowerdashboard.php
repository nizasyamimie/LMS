<?php
include('../header.php');

// ── Auto-update overdue status ────────────────────────────────────────────────
mysqli_query($con,
    "UPDATE borrow_records
     SET status = 'overdue'
     WHERE status = 'approved' AND due_date < NOW()"
);

// ── 1. Books Available ────────────────────────────────────────────────────────
$available_result = mysqli_query($con,
    "SELECT COUNT(*) AS total
     FROM book
     WHERE status = 'Available'"
);
$available_books = (int) (mysqli_fetch_assoc($available_result)['total'] ?? 0);

// ── 2. Overdue Books ──────────────────────────────────────────────────────────
$overdue_stmt = mysqli_prepare($con,
    "SELECT COUNT(*) AS total
     FROM borrow_records
     WHERE user_id = ? AND status = 'overdue'"
);
mysqli_stmt_bind_param($overdue_stmt, "i", $id_session);
mysqli_stmt_execute($overdue_stmt);
$overdue_result = mysqli_stmt_get_result($overdue_stmt);
$overdue_books  = (int) (mysqli_fetch_assoc($overdue_result)['total'] ?? 0);
mysqli_stmt_close($overdue_stmt);

// ── 3. Unpaid Fine ────────────────────────────────────────────────────────────
$unpaid_stmt = mysqli_prepare($con,
    "SELECT COALESCE(SUM(penalty_amount), 0) AS total
     FROM penalty
     WHERE user_id = ? AND status = 'unpaid'"
);
mysqli_stmt_bind_param($unpaid_stmt, "i", $id_session);
mysqli_stmt_execute($unpaid_stmt);
$unpaid_result = mysqli_stmt_get_result($unpaid_stmt);
$unpaid_fine   = (float) (mysqli_fetch_assoc($unpaid_result)['total'] ?? 0);
mysqli_stmt_close($unpaid_stmt);

// ── 4. Next Due Date (only from approved status) ──────────────────────────────
$next_due_stmt = mysqli_prepare($con,
    "SELECT br.due_date, b.book_title
     FROM borrow_records br
     JOIN book b ON b.book_id = br.book_id
     WHERE br.user_id = ? AND br.status = 'approved'
     ORDER BY br.due_date ASC
     LIMIT 1"
);
mysqli_stmt_bind_param($next_due_stmt, "i", $id_session);
mysqli_stmt_execute($next_due_stmt);
$next_due_result = mysqli_stmt_get_result($next_due_stmt);
$next_due_row    = mysqli_fetch_assoc($next_due_result);
mysqli_stmt_close($next_due_stmt);

$next_due_label = 'No active loans';
$next_due_sub   = '&mdash;';
if ($next_due_row) {
    $diff = (int) ceil((strtotime($next_due_row['due_date']) - time()) / 86400);
    if ($diff <= 0) {
        $next_due_label = 'Due today';
    } elseif ($diff === 1) {
        $next_due_label = 'Due tomorrow';
    } else {
        $next_due_label = 'In ' . $diff . ' days';
    }
    $next_due_sub = htmlspecialchars($next_due_row['book_title']);
}

// ── Recent Activity ───────────────────────────────────────────────────────────
$activity_stmt = mysqli_prepare($con,
    "SELECT br.borrow_records_id, br.borrow_date, br.due_date,
            br.return_date, br.status, b.book_title
     FROM borrow_records br
     JOIN book b ON b.book_id = br.book_id
     WHERE br.user_id = ?
     ORDER BY br.borrow_records_id DESC
     LIMIT 6"
);
mysqli_stmt_bind_param($activity_stmt, "i", $id_session);
mysqli_stmt_execute($activity_stmt);
$activity_result = mysqli_stmt_get_result($activity_stmt);
?>

<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">

<style>
.bd-wrap * { box-sizing: border-box; }
.bd-wrap {
    font-family: 'DM Sans', sans-serif;
    color: #1a2b3c;
    padding: 24px 0 40px;
}

/* ── Page header ────────────────────────────────────────────────────── */
.bd-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 28px;
}
.bd-header-left small {
    font-family: 'Sora', sans-serif;
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: #7a8fa6;
    display: block;
    margin-bottom: 4px;
}
.bd-header-left h2 {
    font-family: 'Sora', sans-serif;
    font-size: 26px;
    font-weight: 700;
    margin: 0;
    color: #0f1f30;
}
.bd-meta { display: flex; gap: 8px; flex-wrap: wrap; }
.bd-badge {
    background: #eef4fa;
    border: 1px solid #d4e3f0;
    border-radius: 999px;
    padding: 6px 14px;
    font-size: 12px;
    color: #3a6080;
    font-weight: 500;
}
.bd-badge strong { color: #0f1f30; }

/* ── Stat cards ─────────────────────────────────────────────────────── */
.bd-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 28px;
}
@media (max-width: 992px) { .bd-cards { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 560px)  { .bd-cards { grid-template-columns: 1fr; } }

.bd-card {
    background: #fff;
    border: 1px solid #e2ecf5;
    border-radius: 16px;
    padding: 22px 20px 18px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(15,31,48,0.05);
    transition: transform .18s ease, box-shadow .18s ease;
}
.bd-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 28px rgba(15,31,48,0.10);
}
.bd-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    border-radius: 16px 16px 0 0;
}
.bd-card.c1::before { background: #2a9d8f; }
.bd-card.c2::before { background: #e76f51; }
.bd-card.c3::before { background: #e9c46a; }
.bd-card.c4::before { background: #457b9d; }

.bd-card-icon {
    width: 40px; height: 40px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    color: #fff;
    margin-bottom: 18px;
}
.c1 .bd-card-icon { background: #2a9d8f; }
.c2 .bd-card-icon { background: #e76f51; }
.c3 .bd-card-icon { background: #e9c46a; color: #7a5c00; }
.c4 .bd-card-icon { background: #457b9d; }

.bd-card label {
    display: block;
    font-size: 10.5px;
    letter-spacing: 1.4px;
    text-transform: uppercase;
    color: #8099b0;
    font-weight: 600;
    margin-bottom: 6px;
}
.bd-card .bd-val {
    font-family: 'Sora', sans-serif;
    font-size: 30px;
    font-weight: 700;
    color: #0f1f30;
    line-height: 1;
    margin-bottom: 8px;
    display: block;
}
.bd-card .bd-val.warn { color: #e76f51; }
.bd-card .bd-val.ok   { color: #2a9d8f; }
.bd-card .bd-sub {
    font-size: 12.5px;
    color: #7a8fa6;
    line-height: 1.5;
    display: block;
}

/* ── Bottom grid ────────────────────────────────────────────────────── */
.bd-bottom {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 16px;
}
@media (max-width: 768px) { .bd-bottom { grid-template-columns: 1fr; } }

.bd-panel {
    background: #fff;
    border: 1px solid #e2ecf5;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 16px rgba(15,31,48,0.04);
}
.bd-panel h3 {
    font-family: 'Sora', sans-serif;
    font-size: 15px;
    font-weight: 700;
    color: #0f1f30;
    margin: 0 0 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid #edf2f7;
}

/* ── Quick actions ──────────────────────────────────────────────────── */
.bd-action {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 13px 14px;
    border-radius: 12px;
    border: 1px solid #e8f0f7;
    background: #f8fbfd;
    text-decoration: none;
    margin-bottom: 10px;
    transition: background .15s, border-color .15s;
}
.bd-action:last-child { margin-bottom: 0; }
.bd-action:hover { background: #edf5fb; border-color: #c5daf0; text-decoration: none; }
.bd-action-icon {
    width: 36px; height: 36px;
    border-radius: 10px;
    background: #e8f3fb;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px;
    color: #457b9d;
    flex-shrink: 0;
}
.bd-action strong { display: block; color: #0f1f30; font-size: 13.5px; margin-bottom: 2px; }
.bd-action small  { color: #8099b0; font-size: 12px; }
.bd-action .bd-arrow { margin-left: auto; color: #b0c4d8; font-size: 13px; }

/* ── Activity list ──────────────────────────────────────────────────── */
.bd-activity { list-style: none; padding: 0; margin: 0; }
.bd-activity li {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 13px 0;
    border-bottom: 1px solid #edf2f7;
}
.bd-activity li:last-child { border-bottom: none; padding-bottom: 0; }
.bd-activity-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    margin-top: 6px;
    flex-shrink: 0;
}
.dot-approved       { background: #2a9d8f; }
.dot-returned       { background: #457b9d; }
.dot-overdue        { background: #e76f51; }
.dot-return_pending { background: #e9c46a; }
.dot-pending        { background: #b0c4d8; }
.dot-rejected       { background: #c0392b; }

.bd-activity strong { display: block; font-size: 13.5px; color: #0f1f30; margin-bottom: 3px; }
.bd-activity p      { margin: 0 0 3px; font-size: 12.5px; color: #5a7a95; }
.bd-activity span   { font-size: 11.5px; color: #9fb3c4; }

.bd-status-pill {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
}
.pill-approved       { background: #e6f7f5; color: #2a9d8f; }
.pill-returned       { background: #e8f0f7; color: #457b9d; }
.pill-overdue        { background: #fdecea; color: #e76f51; }
.pill-return_pending { background: #fef9e7; color: #b7860a; }
.pill-pending        { background: #f0f4f8; color: #7a8fa6; }
.pill-rejected       { background: #fdecea; color: #c0392b; }

.bd-empty {
    text-align: center;
    padding: 28px 0;
    color: #9fb3c4;
    font-size: 13px;
}
.bd-empty i { font-size: 28px; display: block; margin-bottom: 8px; opacity: .5; }
</style>

<div class="bd-wrap">

    <!-- Page Header -->
    <div class="bd-header">
        <div class="bd-header-left">
            <small>Home / Dashboard</small>
            <h2>Borrower Dashboard</h2>
        </div>
        <div class="bd-meta">
            <span class="bd-badge">Borrow limit: <strong><?php echo ALLOWED_BOOKS; ?> books</strong></span>
            <span class="bd-badge">Loan period: <strong><?php echo ALLOWED_DAYS; ?> days</strong></span>
            <span class="bd-badge">Penalty rate: <strong>RM <?php echo number_format(PENALTY_RATE, 2); ?>/day</strong></span>
        </div>
    </div>

    <!-- 4 Stat Cards -->
    <div class="bd-cards">

        <!-- Books Available -->
        <div class="bd-card c1">
            <div class="bd-card-icon"><i class="fa fa-book"></i></div>
            <label>Books Available</label>
            <span class="bd-val"><?php echo $available_books; ?></span>
            <span class="bd-sub">Ready to borrow from the catalog.</span>
        </div>

        <!-- Overdue Books -->
        <div class="bd-card c2">
            <div class="bd-card-icon"><i class="fa fa-exclamation-triangle"></i></div>
            <label>Overdue Books</label>
            <span class="bd-val <?php echo $overdue_books > 0 ? 'warn' : ''; ?>">
                <?php echo $overdue_books; ?>
            </span>
            <span class="bd-sub">
                <?php echo $overdue_books > 0
                    ? $overdue_books . ' book' . ($overdue_books > 1 ? 's' : '') . ' past due date.'
                    : 'No overdue books — great job!'; ?>
            </span>
        </div>

        <!-- Unpaid Fine -->
        <div class="bd-card c3">
            <div class="bd-card-icon"><i class="fa fa-credit-card"></i></div>
            <label>Unpaid Fine</label>
            <span class="bd-val <?php echo $unpaid_fine > 0 ? 'warn' : 'ok'; ?>">
                RM <?php echo number_format($unpaid_fine, 2); ?>
            </span>
            <span class="bd-sub">
                <?php echo $unpaid_fine > 0
                    ? 'Outstanding balance to settle.'
                    : 'No outstanding balance.'; ?>
            </span>
        </div>

        <!-- Next Due Date -->
        <div class="bd-card c4">
            <div class="bd-card-icon"><i class="fa fa-calendar"></i></div>
            <label>Next Due Date</label>
            <span class="bd-val" style="font-size: 20px; padding-top: 5px;">
                <?php echo $next_due_label; ?>
            </span>
            <span class="bd-sub"><?php echo $next_due_sub; ?></span>
        </div>

    </div>

    <!-- Bottom: Quick Actions + Recent Activity -->
    <div class="bd-bottom">

        <!-- Quick Actions -->
        <div class="bd-panel">
            <h3>Quick Actions</h3>

            <a class="bd-action" href="borrow_book.php">
                <div class="bd-action-icon"><i class="fa fa-plus"></i></div>
                <div>
                    <strong>Borrow a Book</strong>
                    <small>Browse and request available books.</small>
                </div>
                <i class="fa fa-chevron-right bd-arrow"></i>
            </a>

            <a class="bd-action" href="return_request.php">
                <div class="bd-action-icon"><i class="fa fa-undo"></i></div>
                <div>
                    <strong>Return a Book</strong>
                    <small>Submit a return for an active loan.</small>
                </div>
                <i class="fa fa-chevron-right bd-arrow"></i>
            </a>

            <a class="bd-action" href="pay_penalty.php">
                <div class="bd-action-icon"><i class="fa fa-money"></i></div>
                <div>
                    <strong>Pay Penalty</strong>
                    <small>Clear any outstanding fines.</small>
                </div>
                <i class="fa fa-chevron-right bd-arrow"></i>
            </a>

            <a class="bd-action" href="history.php">
                <div class="bd-action-icon"><i class="fa fa-history"></i></div>
                <div>
                    <strong>Borrow History</strong>
                    <small>View all your past loans.</small>
                </div>
                <i class="fa fa-chevron-right bd-arrow"></i>
            </a>
        </div>

        <!-- Recent Activity -->
        <div class="bd-panel">
            <h3>Recent Activity</h3>

            <?php if (mysqli_num_rows($activity_result) > 0): ?>
                <ul class="bd-activity">
                    <?php while ($row = mysqli_fetch_assoc($activity_result)): ?>
                        <?php
                            $status = $row['status'];
                            $status_labels = [
                                'pending'        => 'Pending approval',
                                'approved'       => 'Active loan',
                                'overdue'        => 'Overdue',
                                'return_pending' => 'Return pending',
                                'returned'       => 'Returned',
                                'rejected'       => 'Rejected',
                            ];
                            $status_label = $status_labels[$status] ?? ucfirst($status);
                        ?>
                        <li>
                            <div class="bd-activity-dot dot-<?php echo $status; ?>"></div>
                            <div style="flex: 1;">
                                <strong><?php echo htmlspecialchars($row['book_title']); ?></strong>
                                <p>
                                    <span class="bd-status-pill pill-<?php echo $status; ?>">
                                        <?php echo $status_label; ?>
                                    </span>
                                </p>
                                <span>
                                    Borrowed: <?php echo date('M d, Y', strtotime($row['borrow_date'])); ?>
                                    &nbsp;·&nbsp;
                                    <?php if (!empty($row['return_date'])): ?>
                                        Returned: <?php echo date('M d, Y', strtotime($row['return_date'])); ?>
                                    <?php else: ?>
                                        Due: <?php echo date('M d, Y', strtotime($row['due_date'])); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <div class="bd-empty">
                    <i class="fa fa-inbox"></i>
                    No activity yet. Start by borrowing a book!
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include('footer.php'); ?>