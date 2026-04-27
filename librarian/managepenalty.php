<?php
include('../header.php');

$alert_message = '';
$alert_type    = 'success';

// ── Handle Confirm Payment ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_penalty_id'])) {
    $penalty_id = (int) $_POST['confirm_penalty_id'];

    // Fetch penalty — must be unpaid
    $penalty_stmt = mysqli_prepare($con,
        "SELECT p.penalty_id, p.penalty_amount, p.borrow_records_id, p.user_id,
                br.book_id, b.book_title
         FROM penalty p
         JOIN borrow_records br ON br.borrow_records_id = p.borrow_records_id
         JOIN book b ON b.book_id = br.book_id
         WHERE p.penalty_id = ? AND p.status = 'unpaid'
         LIMIT 1"
    );
    mysqli_stmt_bind_param($penalty_stmt, "i", $penalty_id);
    mysqli_stmt_execute($penalty_stmt);
    $penalty_row = mysqli_fetch_assoc(mysqli_stmt_get_result($penalty_stmt));
    mysqli_stmt_close($penalty_stmt);

    if (!$penalty_row) {
        $alert_message = 'Penalty record not found or already paid.';
        $alert_type    = 'danger';
    } else {
        $paid_at      = date('Y-m-d H:i:s');
        $amount       = (float) $penalty_row['penalty_amount'];
        $reference    = trim($_POST['reference_note'] ?? '');
        $note         = $reference !== '' ? $reference : 'Paid at counter — confirmed by librarian';

        // 1. Insert penalty_payment record
        $payment_stmt = mysqli_prepare($con,
            "INSERT INTO penalty_payment (penalty_id, borrow_records_id, user_id, amount_paid, reference_note, paid_at)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($payment_stmt, "iiidss",
            $penalty_row['penalty_id'],
            $penalty_row['borrow_records_id'],
            $penalty_row['user_id'],
            $amount,
            $note,
            $paid_at
        );
        mysqli_stmt_execute($payment_stmt);
        mysqli_stmt_close($payment_stmt);

        // 2. Mark penalty as paid
        $update_penalty_stmt = mysqli_prepare($con,
            "UPDATE penalty SET status = 'paid' WHERE penalty_id = ?"
        );
        mysqli_stmt_bind_param($update_penalty_stmt, "i", $penalty_row['penalty_id']);
        mysqli_stmt_execute($update_penalty_stmt);
        mysqli_stmt_close($update_penalty_stmt);

        // 3. Mark borrow_records as returned + set return_date + returned_by
        $update_borrow_stmt = mysqli_prepare($con,
            "UPDATE borrow_records
             SET status = 'returned', return_date = ?, returned_by = ?
             WHERE borrow_records_id = ?"
        );
        mysqli_stmt_bind_param($update_borrow_stmt, "sii",
            $paid_at,
            $id_session,
            $penalty_row['borrow_records_id']
        );
        mysqli_stmt_execute($update_borrow_stmt);
        mysqli_stmt_close($update_borrow_stmt);

        // 4. Mark book as Available
        $update_book_stmt = mysqli_prepare($con,
            "UPDATE book SET status = 'Available' WHERE book_id = ?"
        );
        mysqli_stmt_bind_param($update_book_stmt, "i", $penalty_row['book_id']);
        mysqli_stmt_execute($update_book_stmt);
        mysqli_stmt_close($update_book_stmt);

        $alert_message = 'Payment confirmed for "' . htmlspecialchars($penalty_row['book_title']) . '". Book is now available.';
        $alert_type    = 'success';
    }
}

// ── Fetch all unpaid penalties ────────────────────────────────────────────────
$penalties_stmt = mysqli_query($con,
    "SELECT p.penalty_id, p.penalty_amount, p.created_at,
            br.borrow_records_id, br.borrow_date, br.due_date,
            b.book_title, b.isbn,
            CONCAT(u.firstname, ' ', u.lastname) AS borrower_name,
            u.email
     FROM penalty p
     JOIN borrow_records br ON br.borrow_records_id = p.borrow_records_id
     JOIN book b ON b.book_id = br.book_id
     JOIN users u ON u.user_id = p.user_id
     WHERE p.status = 'unpaid'
     ORDER BY p.created_at ASC"
);

// ── Fetch all paid penalties ──────────────────────────────────────────────────
$paid_stmt = mysqli_query($con,
    "SELECT p.penalty_id, p.penalty_amount,
            br.borrow_records_id, br.return_date,
            b.book_title,
            CONCAT(u.firstname, ' ', u.lastname) AS borrower_name,
            pp.amount_paid, pp.reference_note, pp.paid_at
     FROM penalty p
     JOIN borrow_records br ON br.borrow_records_id = p.borrow_records_id
     JOIN book b ON b.book_id = br.book_id
     JOIN users u ON u.user_id = p.user_id
     JOIN penalty_payment pp ON pp.penalty_id = p.penalty_id
     WHERE p.status = 'paid'
     ORDER BY pp.paid_at DESC"
);
?>

<div class="page-title">
    <div class="title_left">
        <h3><small>Librarian /</small> Penalty Management</h3>
    </div>
</div>
<div class="clearfix"></div>

<?php if ($alert_message !== ''): ?>
    <div class="alert alert-<?php echo $alert_type; ?>">
        <?php echo htmlspecialchars($alert_message); ?>
    </div>
<?php endif; ?>

<!-- ── Unpaid Penalties ───────────────────────────────────────────────────── -->
<div class="row">
    <div class="col-md-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>Unpaid Penalties 
                <div class="clearfix"></div>
            </div>
            <div class="x_content">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Borrower</th>
                                <th>Email</th>
                                <th>Book</th>
                                <th>ISBN</th>
                                <th>Borrowed On</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Penalty Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($penalties_stmt && mysqli_num_rows($penalties_stmt) > 0): ?>
                                <?php $i = 1; while ($row = mysqli_fetch_assoc($penalties_stmt)): ?>
                                    <?php
                                        $days_overdue = (int) ceil((time() - strtotime($row['due_date'])) / 86400);
                                    ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td style="text-transform: capitalize;">
                                            <?php echo htmlspecialchars($row['borrower_name']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td style="text-transform: capitalize;">
                                            <?php echo htmlspecialchars($row['book_title']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['isbn']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row['borrow_date'])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row['due_date'])); ?></td>
                                        <td>
                                            <span class="label label-danger">
                                                <?php echo $days_overdue; ?> day<?php echo $days_overdue !== 1 ? 's' : ''; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong>RM <?php echo number_format((float) $row['penalty_amount'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <!-- Confirm Payment Modal Trigger -->
                                            <button type="button" class="btn btn-primary btn-sm"
                                                data-toggle="modal"
                                                data-target="#confirmModal"
                                                data-penalty-id="<?php echo (int) $row['penalty_id']; ?>"
                                                data-book="<?php echo htmlspecialchars(addslashes($row['book_title'])); ?>"
                                                data-borrower="<?php echo htmlspecialchars(addslashes($row['borrower_name'])); ?>"
                                                data-amount="<?php echo number_format((float) $row['penalty_amount'], 2); ?>">
                                                <i class="fa fa-check"></i> Confirm Payment
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center">No unpaid penalties.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Paid Penalties ─────────────────────────────────────────────────────── -->
<div class="row">
    <div class="col-md-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>Paid Penalties
                <div class="clearfix"></div>
            </div>
            <div class="x_content">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Borrower</th>
                                <th>Book</th>
                                <th>Penalty Amount</th>
                                <th>Amount Paid</th>
                                <th>Reference Note</th>
                                <th>Paid At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($paid_stmt && mysqli_num_rows($paid_stmt) > 0): ?>
                                <?php $i = 1; while ($row = mysqli_fetch_assoc($paid_stmt)): ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td style="text-transform: capitalize;">
                                            <?php echo htmlspecialchars($row['borrower_name']); ?>
                                        </td>
                                        <td style="text-transform: capitalize;">
                                            <?php echo htmlspecialchars($row['book_title']); ?>
                                        </td>
                                        <td>RM <?php echo number_format((float) $row['penalty_amount'], 2); ?></td>
                                        <td>RM <?php echo number_format((float) $row['amount_paid'], 2); ?></td>
                                        <td>
                                            <?php echo !empty($row['reference_note'])
                                                ? htmlspecialchars($row['reference_note'])
                                                : '<span class="text-muted">—</span>'; ?>
                                        </td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($row['paid_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No payment history yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Confirm Payment Modal ──────────────────────────────────────────────── -->
<div class="modal fade" id="confirmModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirm Penalty Payment</h4>
            </div>
            <form method="post">
                <div class="modal-body">
                    <p>
                        Confirming payment for <strong id="modal-borrower"></strong><br>
                        Book: <strong id="modal-book"></strong><br>
                        Amount: <strong>RM <span id="modal-amount"></span></strong>
                    </p>
                    <div class="form-group">
                        <label>Reference Number / Note <small class="text-muted">(optional)</small></label>
                        <input type="text" name="reference_note" class="form-control"
                            placeholder="e.g. transaction ID or cash receipt number">
                    </div>
                    <input type="hidden" name="confirm_penalty_id" id="modal-penalty-id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-check"></i> Confirm Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Populate modal with row data
    $('#confirmModal').on('show.bs.modal', function (e) {
        var btn = $(e.relatedTarget);
        $('#modal-penalty-id').val(btn.data('penalty-id'));
        $('#modal-book').text(btn.data('book'));
        $('#modal-borrower').text(btn.data('borrower'));
        $('#modal-amount').text(btn.data('amount'));
    });
</script>

<?php include('../footer.php'); ?>