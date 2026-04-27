<?php
include('../header.php');
// $borrower_account, $borrower_name, $id_session available from header.php

// ── Fetch all penalties for this user ─────────────────────────────────────────
$penalties_stmt = mysqli_prepare($con,
    "SELECT p.penalty_id, p.penalty_amount, p.status AS penalty_status, p.created_at,
            br.borrow_records_id, br.due_date, br.return_date,
            b.book_title,
            pp.paid_at, pp.amount_paid, pp.reference_note
     FROM penalty p
     JOIN borrow_records br ON br.borrow_records_id = p.borrow_records_id
     JOIN book b ON b.book_id = br.book_id
     LEFT JOIN penalty_payment pp ON pp.penalty_id = p.penalty_id
     WHERE p.user_id = ?
     ORDER BY p.penalty_id DESC"
);
mysqli_stmt_bind_param($penalties_stmt, "i", $id_session);
mysqli_stmt_execute($penalties_stmt);
$penalties_result = mysqli_stmt_get_result($penalties_stmt);

$outstanding_total = borrower_get_unpaid_penalty_total($con, (int) $id_session);
?>

<div class="page-title">
    <div class="title_left">
        <h3><small>Borrower /</small> Penalty Records</h3>
    </div>
</div>
<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>
                    My Penalties
                    <?php if ($outstanding_total > 0): ?>
                        <small>Outstanding total: <strong style="color:#e74c3c;">RM <?php echo number_format($outstanding_total, 2); ?></strong></small>
                    <?php else: ?>
                        <small>No outstanding balance</small>
                    <?php endif; ?>
                </h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content">

                <?php if ($outstanding_total > 0): ?>
                    <div class="alert alert-warning">
                        <i class="fa fa-exclamation-triangle"></i>
                        You have an outstanding penalty of <strong>RM <?php echo number_format($outstanding_total, 2); ?></strong>.
                        Please settle it at the library counter.
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Book</th>
                                <th>Due Date</th>
                                <th>Returned On</th>
                                <th>Penalty Amount</th>
                                <th>Status</th>
                                <th>Paid At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($penalties_result && mysqli_num_rows($penalties_result) > 0): ?>
                                <?php $i = 1; while ($row = mysqli_fetch_assoc($penalties_result)): ?>
                                    <?php $is_paid = $row['penalty_status'] === 'paid'; ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td style="text-transform: capitalize;">
                                            <?php echo htmlspecialchars($row['book_title']); ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($row['due_date'])); ?></td>
                                        <td>
                                            <?php echo !empty($row['return_date'])
                                                ? date('M d, Y h:i A', strtotime($row['return_date']))
                                                : '<span class="text-muted">Not yet returned</span>'; ?>
                                        </td>
                                        <td>
                                            <strong>RM <?php echo number_format((float) $row['penalty_amount'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($is_paid): ?>
                                                <span class="label label-success">Paid</span>
                                            <?php else: ?>
                                                <span class="label label-warning">Unpaid</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($is_paid && !empty($row['paid_at'])): ?>
                                                <?php echo date('M d, Y h:i A', strtotime($row['paid_at'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">You have no penalty records.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include('footer.php'); ?>