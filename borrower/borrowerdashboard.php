<?php
if ($_SESSION['role'] !== 'borrower') { header("Location: ../index.php"); exit; }
require '../dbcon.php';

$uid = $_SESSION['user_id'];

// Auto-mark overdue
mysqli_query($conn, "UPDATE borrow_book SET status='overdue' WHERE status='borrowed' AND due_date < NOW() AND date_returned IS NULL");

$active       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM borrow_book WHERE user_id=$uid AND status IN ('borrowed','overdue') AND date_returned IS NULL AND date_borrowed != due_date"))['c'];
$pending      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM borrow_book WHERE user_id=$uid AND status='borrowed' AND date_borrowed=due_date"))['c'];
$total_return = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM borrow_book WHERE user_id=$uid AND status='returned'"))['c'];
$overdue      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM borrow_book WHERE user_id=$uid AND status='overdue'"))['c'];

// Allowed limits
$allowed_books = mysqli_fetch_assoc(mysqli_query($conn, "SELECT qntty_books FROM allowed_book LIMIT 1"))['qntty_books'];
$allowed_days  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT no_of_days FROM allowed_days LIMIT 1"))['no_of_days'];

// Current active borrows
$borrows = mysqli_query($conn, "
    SELECT bb.*, b.book_title, b.book_image
    FROM borrow_book bb
    JOIN book b ON bb.book_id = b.book_id
    WHERE bb.user_id = $uid AND bb.status IN ('borrowed','overdue') AND bb.date_borrowed != bb.due_date AND bb.date_returned IS NULL
    ORDER BY bb.due_date ASC LIMIT 5
");

$penalty_rate = mysqli_fetch_assoc(mysqli_query($conn, "SELECT penalty_amount FROM penalty LIMIT 1"))['penalty_amount'];
?>
<?php require '../header.php'; ?>
<div class="d-flex">
<?php require 'sidebar.php'; ?>
<div class="main-content flex-grow-1">
    <h4 class="fw-bold mb-1">Welcome, <?= htmlspecialchars($_SESSION['firstname']) ?>!</h4>
    <p class="text-muted mb-4">You can borrow up to <strong><?= $allowed_books ?> books</strong> for <strong><?= $allowed_days ?> days</strong>.</p>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card p-3 text-center">
                <div style="font-size:1.8rem; color:#ffc107;"><i class="bi bi-hourglass-split"></i></div>
                <div class="fs-3 fw-bold"><?= $pending ?></div>
                <div class="text-muted small">Pending Approval</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 text-center">
                <div style="font-size:1.8rem; color:#0d6efd;"><i class="bi bi-book-fill"></i></div>
                <div class="fs-3 fw-bold text-primary"><?= $active ?></div>
                <div class="text-muted small">Active Borrows</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 text-center">
                <div style="font-size:1.8rem; color:#198754;"><i class="bi bi-check2-circle"></i></div>
                <div class="fs-3 fw-bold text-success"><?= $total_return ?></div>
                <div class="text-muted small">Books Returned</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 text-center">
                <div style="font-size:1.8rem; color:#dc3545;"><i class="bi bi-exclamation-triangle"></i></div>
                <div class="fs-3 fw-bold text-danger"><?= $overdue ?></div>
                <div class="text-muted small">Overdue</div>
            </div>
        </div>
    </div>

    <!-- Active borrows -->
    <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Current Borrows</h6>
            <a href="my_borrows.php" class="btn btn-sm btn-outline-dark">View All</a>
        </div>
        <?php if (mysqli_num_rows($borrows) > 0): ?>
        <div class="table-responsive">
            <table class="table align-middle small">
                <thead>
                    <tr><th>Book</th><th>Due Date</th><th>Days Left</th><th>Penalty</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php while ($b = mysqli_fetch_assoc($borrows)):
                    $days_left = floor((strtotime($b['due_date']) - time()) / 86400);
                    $days_late = $days_left < 0 ? abs($days_left) : 0;
                    $penalty   = $days_late * $penalty_rate;
                ?>
                    <tr class="<?= $b['status']==='overdue'?'table-danger':($days_left<=2?'table-warning':'') ?>">
                        <td><strong><?= htmlspecialchars($b['book_title']) ?></strong></td>
                        <td><?= date('d M Y', strtotime($b['due_date'])) ?></td>
                        <td>
                            <?php if ($days_left >= 0): ?>
                                <span class="badge bg-<?= $days_left<=2?'warning text-dark':'success' ?>"><?= $days_left ?>d</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><?= abs($days_left) ?>d late</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $penalty > 0 ? 'RM '.number_format($penalty,2) : '-' ?></td>
                        <td><span class="badge bg-<?= $b['status']==='overdue'?'danger':'primary' ?>"><?= ucfirst($b['status']) ?></span></td>
                        <td>
                            <?php if ($b['date_returned'] === null): ?>
                                <a href="request_return.php?id=<?= $b['borrow_book_id'] ?>" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Request return for this book?')">Return</a>
                            <?php else: ?>
                                <span class="text-muted small">Pending return</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <p class="text-muted mb-0">You have no active borrows. <a href="browse_books.php">Browse books</a> to borrow one.</p>
        <?php endif; ?>
    </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>