<?php
include('../header.php');

// ── 1. Total Books ────────────────────────────────────────────────────────────
$total_books_result = mysqli_query($con, "SELECT COUNT(*) AS total FROM book");
$total_books = (int) (mysqli_fetch_assoc($total_books_result)['total'] ?? 0);

// ── 2. Pending Borrow Requests ────────────────────────────────────────────────
$pending_borrow_result = mysqli_query($con,
    "SELECT COUNT(*) AS total FROM borrow_records WHERE status = 'pending'"
);
$pending_borrow = (int) (mysqli_fetch_assoc($pending_borrow_result)['total'] ?? 0);

// ── 3. Pending Returns ────────────────────────────────────────────────────────
$pending_return_result = mysqli_query($con,
    "SELECT COUNT(*) AS total FROM borrow_records WHERE status = 'return_pending'"
);
$pending_return = (int) (mysqli_fetch_assoc($pending_return_result)['total'] ?? 0);

// ── 4. Unpaid Penalties ───────────────────────────────────────────────────────
$unpaid_penalty_result = mysqli_query($con,
    "SELECT COUNT(*) AS total FROM penalty WHERE status = 'unpaid'"
);
$unpaid_penalties = (int) (mysqli_fetch_assoc($unpaid_penalty_result)['total'] ?? 0);

// ── Recent Borrow Requests ────────────────────────────────────────────────────
$recent_borrow_result = mysqli_query($con,
    "SELECT br.borrow_records_id, br.borrow_date, br.status,
            b.book_title,
            CONCAT(u.firstname, ' ', u.lastname) AS borrower_name
     FROM borrow_records br
     JOIN book b ON b.book_id = br.book_id
     JOIN users u ON u.user_id = br.user_id
     WHERE br.status = 'pending'
     ORDER BY br.borrow_date DESC
     LIMIT 5"
);

// ── Recent Overdue Loans ──────────────────────────────────────────────────────
$overdue_result = mysqli_query($con,
    "SELECT br.borrow_records_id, br.due_date,
            b.book_title,
            CONCAT(u.firstname, ' ', u.lastname) AS borrower_name,
            p.penalty_amount
     FROM borrow_records br
     JOIN book b ON b.book_id = br.book_id
     JOIN users u ON u.user_id = br.user_id
     LEFT JOIN penalty p ON p.borrow_records_id = br.borrow_records_id
     WHERE br.status = 'overdue'
     ORDER BY br.due_date ASC
     LIMIT 5"
);
?>

<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">

<style>
.ld-wrap * { box-sizing: border-box; }
.ld-wrap {
    font-family: 'DM Sans', sans-serif;
    color: #1a2b3c;
    padding: 24px 0 40px;
}

/* ── Page header ────────────────────────────────────────────────────── */
.ld-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 28px;
}
.ld-header-left small {
    font-family: 'Sora', sans-serif;
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: #7a8fa6;
    display: block;
    margin-bottom: 4px;
}
.ld-header-left h2 {
    font-family: 'Sora', sans-serif;
    font-size: 26px;
    font-weight: 700;
    margin: 0;
    color: #0f1f30;
}
.ld-date {
    font-size: 13px;
    color: #7a8fa6;
    font-weight: 500;
}

/* ── Stat cards ─────────────────────────────────────────────────────── */
.ld-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 28px;
}
@media (max-width: 992px) { .ld-cards { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 560px)  { .ld-cards { grid-template-columns: 1fr; } }

.ld-card {
    background: #fff;
    border: 1px solid #e2ecf5;
    border-radius: 16px;
    padding: 22px 20px 18px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(15,31,48,0.05);
    transition: transform .18s ease, box-shadow .18s ease;
    text-decoration: none;
    display: block;
    color: inherit;
}
.ld-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 28px rgba(15,31,48,0.10);
    text-decoration: none;
    color: inherit;
}
.ld-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    border-radius: 16px 16px 0 0;
}
.ld-card.c1::before { background: #2a9d8f; }
.ld-card.c2::before { background: #e9c46a; }
.ld-card.c3::before { background: #e76f51; }
.ld-card.c4::before { background: #c0392b; }

.ld-card-icon {
    width: 40px; height: 40px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    color: #fff;
    margin-bottom: 18px;
}
.c1 .ld-card-icon { background: #2a9d8f; }
.c2 .ld-card-icon { background: #e9c46a; color: #7a5c00; }
.c3 .ld-card-icon { background: #e76f51; }
.c4 .ld-card-icon { background: #c0392b; }

.ld-card label {
    display: block;
    font-size: 10.5px;
    letter-spacing: 1.4px;
    text-transform: uppercase;
    color: #8099b0;
    font-weight: 600;
    margin-bottom: 6px;
    cursor: pointer;
}
.ld-card .ld-val {
    font-family: 'Sora', sans-serif;
    font-size: 36px;
    font-weight: 700;
    color: #0f1f30;
    line-height: 1;
    margin-bottom: 8px;
    display: block;
}
.ld-card .ld-val.warn { color: #e76f51; }
.ld-card .ld-sub {
    font-size: 12.5px;
    color: #7a8fa6;
    line-height: 1.5;
    display: block;
}

/* ── Quick actions ──────────────────────────────────────────────────── */
.ld-actions {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 28px;
}
@media (max-width: 992px) { .ld-actions { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 560px)  { .ld-actions { grid-template-columns: 1fr; } }

.ld-action {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 12px;
    border: 1px solid #e8f0f7;
    background: #fff;
    text-decoration: none;
    box-shadow: 0 2px 8px rgba(15,31,48,0.04);
    transition: background .15s, border-color .15s, transform .15s;
}
.ld-action:hover {
    background: #edf5fb;
    border-color: #c5daf0;
    text-decoration: none;
    transform: translateY(-2px);
}
.ld-action-icon {
    width: 36px; height: 36px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px;
    color: #fff;
    flex-shrink: 0;
}
.ld-action strong { display: block; color: #0f1f30; font-size: 13px; }
.ld-action small  { color: #8099b0; font-size: 11.5px; }

/* ── Bottom panels ──────────────────────────────────────────────────── */
.ld-bottom {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
@media (max-width: 768px) { .ld-bottom { grid-template-columns: 1fr; } }

.ld-panel {
    background: #fff;
    border: 1px solid #e2ecf5;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 16px rgba(15,31,48,0.04);
}
.ld-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
    padding-bottom: 14px;
    border-bottom: 1px solid #edf2f7;
}
.ld-panel-header h3 {
    font-family: 'Sora', sans-serif;
    font-size: 15px;
    font-weight: 700;
    color: #0f1f30;
    margin: 0;
}
.ld-panel-header a {
    font-size: 12px;
    color: #457b9d;
    text-decoration: none;
}
.ld-panel-header a:hover { text-decoration: underline; }

/* ── Table in panels ────────────────────────────────────────────────── */
.ld-table { width: 100%; border-collapse: collapse; }
.ld-table th {
    font-size: 10.5px;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: #8099b0;
    font-weight: 600;
    padding: 0 0 10px;
    text-align: left;
    border-bottom: 1px solid #edf2f7;
}
.ld-table td {
    padding: 11px 0;
    font-size: 13px;
    color: #1a2b3c;
    border-bottom: 1px solid #f0f4f8;
    vertical-align: middle;
}
.ld-table tr:last-child td { border-bottom: none; }
.ld-table .book-name {
    font-weight: 600;
    color: #0f1f30;
    display: block;
    text-transform: capitalize;
}
.ld-table .borrower-name {
    font-size: 12px;
    color: #7a8fa6;
    text-transform: capitalize;
}

.ld-pill {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
}
.pill-pending  { background: #f0f4f8; color: #7a8fa6; }
.pill-overdue  { background: #fdecea; color: #e76f51; }

.ld-empty {
    text-align: center;
    padding: 24px 0;
    color: #9fb3c4;
    font-size: 13px;
}
.ld-empty i { font-size: 24px; display: block; margin-bottom: 8px; opacity: .4; }
</style>

<div class="ld-wrap">

    <!-- Page Header -->
    <div class="ld-header">
        <div class="ld-header-left">
            <small>Librarian / Dashboard</small>
            <h2>Welcome back, <?php echo htmlspecialchars($row['firstname'] ?? 'Librarian'); ?></h2>
        </div>
        <div class="ld-date">
            <i class="fa fa-calendar-alt" style="margin-right:6px;"></i>
            <?php echo date('l, F d Y'); ?>
        </div>
    </div>

    <!-- 4 Stat Cards -->
    <div class="ld-cards">

        <!-- Total Books -->
        <a class="ld-card c1" href="newbookmanagement.php">
            <div class="ld-card-icon"><i class="fa fa-book"></i></div>
            <label>Total Books</label>
            <span class="ld-val"><?php echo $total_books; ?></span>
            <span class="ld-sub">Books in the library catalog.</span>
        </a>

        <!-- Pending Borrow Requests -->
        <a class="ld-card c2" href="borrow_book_approval.php">
            <div class="ld-card-icon"><i class="fa fa-clock"></i></div>
            <label>Borrow Requests</label>
            <span class="ld-val <?php echo $pending_borrow > 0 ? 'warn' : ''; ?>">
                <?php echo $pending_borrow; ?>
            </span>
            <span class="ld-sub">
                <?php echo $pending_borrow > 0
                    ? 'Awaiting your approval.'
                    : 'No pending requests.'; ?>
            </span>
        </a>

        <!-- Pending Returns -->
        <a class="ld-card c3" href="returned_book.php">
            <div class="ld-card-icon"><i class="fa fa-rotate-left"></i></div>
            <label>Pending Returns</label>
            <span class="ld-val <?php echo $pending_return > 0 ? 'warn' : ''; ?>">
                <?php echo $pending_return; ?>
            </span>
            <span class="ld-sub">
                <?php echo $pending_return > 0
                    ? 'Returns awaiting processing.'
                    : 'No pending returns.'; ?>
            </span>
        </a>

        <!-- Unpaid Penalties -->
        <a class="ld-card c4" href="managepenalty.php">
            <div class="ld-card-icon"><i class="fa fa-money-bill"></i></div>
            <label>Unpaid Penalties</label>
            <span class="ld-val <?php echo $unpaid_penalties > 0 ? 'warn' : ''; ?>">
                <?php echo $unpaid_penalties; ?>
            </span>
            <span class="ld-sub">
                <?php echo $unpaid_penalties > 0
                    ? 'Penalties pending settlement.'
                    : 'All penalties settled.'; ?>
            </span>
        </a>

    </div>

    <!-- Quick Actions -->
    <div class="ld-actions">

        <a class="ld-action" href="newbookmanagement.php">
            <div class="ld-action-icon" style="background:#2a9d8f;">
                <i class="fa fa-book"></i>
            </div>
            <div>
                <strong>Manage Books</strong>
                <small>Add, edit or remove books.</small>
            </div>
        </a>

        <a class="ld-action" href="member.php">
            <div class="ld-action-icon" style="background:#457b9d;">
                <i class="fa fa-users"></i>
            </div>
            <div>
                <strong>Members</strong>
                <small>View and manage borrowers.</small>
            </div>
        </a>

        <a class="ld-action" href="borrow_book_approval.php">
            <div class="ld-action-icon" style="background:#e9c46a; color:#7a5c00;">
                <i class="fa fa-book-open"></i>
            </div>
            <div>
                <strong>Borrow Requests</strong>
                <small>Approve or reject requests.</small>
            </div>
        </a>

        <a class="ld-action" href="returned_book.php">
            <div class="ld-action-icon" style="background:#e76f51;">
                <i class="fa fa-rotate-left"></i>
            </div>
            <div>
                <strong>Return Requests</strong>
                <small>Process book returns.</small>
            </div>
        </a>

    </div>

    <!-- Bottom: Recent Borrow Requests + Overdue Loans -->
    <div class="ld-bottom">

        <!-- Recent Borrow Requests -->
        <div class="ld-panel">
            <div class="ld-panel-header">
                <h3>Pending Borrow Requests</h3>
                <a href="borrow_book_approval.php">View all →</a>
            </div>
            <?php if ($recent_borrow_result && mysqli_num_rows($recent_borrow_result) > 0): ?>
                <table class="ld-table">
                    <thead>
                        <tr>
                            <th>Book / Borrower</th>
                            <th>Requested</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($brow = mysqli_fetch_assoc($recent_borrow_result)): ?>
                            <tr>
                                <td>
                                    <span class="book-name"><?php echo htmlspecialchars($brow['book_title']); ?></span>
                                    <span class="borrower-name"><?php echo htmlspecialchars($brow['borrower_name']); ?></span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($brow['borrow_date'])); ?></td>
                                <td><span class="ld-pill pill-pending">Pending</span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="ld-empty">
                    <i class="fa fa-inbox"></i>
                    No pending borrow requests.
                </div>
            <?php endif; ?>
        </div>

        <!-- Overdue Loans -->
        <div class="ld-panel">
            <div class="ld-panel-header">
                <h3>Overdue Loans</h3>
                <a href="managepenalty.php">View all →</a>
            </div>
            <?php if ($overdue_result && mysqli_num_rows($overdue_result) > 0): ?>
                <table class="ld-table">
                    <thead>
                        <tr>
                            <th>Book / Borrower</th>
                            <th>Due Date</th>
                            <th>Penalty</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($orow = mysqli_fetch_assoc($overdue_result)): ?>
                            <tr>
                                <td>
                                    <span class="book-name"><?php echo htmlspecialchars($orow['book_title']); ?></span>
                                    <span class="borrower-name"><?php echo htmlspecialchars($orow['borrower_name']); ?></span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($orow['due_date'])); ?></td>
                                <td>
                                    <?php if (!empty($orow['penalty_amount'])): ?>
                                        <strong style="color:#e76f51;">
                                            RM <?php echo number_format((float) $orow['penalty_amount'], 2); ?>
                                        </strong>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="ld-empty">
                    <i class="fa fa-check-circle"></i>
                    No overdue loans.
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include('../footer.php'); ?>