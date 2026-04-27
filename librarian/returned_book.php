<?php
include('../header.php');

$alert_message = '';
$alert_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $record_id = (int) ($_POST['record_id'] ?? 0);
    $action    = $_POST['action'] ?? '';

    if ($record_id > 0 && in_array($action, ['approve', 'reject'])) {

        // Fetch the pending record
        $record_stmt = mysqli_prepare($con,
            "SELECT borrow_records.borrow_records_id, borrow_records.book_id, borrow_records.user_id,
                    borrow_records.status, book.status AS book_status
             FROM borrow_records
             JOIN book ON book.book_id = borrow_records.book_id
             WHERE borrow_records.borrow_records_id = ? AND borrow_records.status = 'return_pending'
             LIMIT 1"
        );
        mysqli_stmt_bind_param($record_stmt, "i", $record_id);
        mysqli_stmt_execute($record_stmt);
        $record = mysqli_fetch_assoc(mysqli_stmt_get_result($record_stmt));
        mysqli_stmt_close($record_stmt);

        // Approve = mark returned + set book back to Available
        if ($action === 'approve') {
            $approve_stmt = mysqli_prepare($con,
                "UPDATE borrow_records SET status = 'returned' WHERE borrow_records_id = ?"
            );
            mysqli_stmt_bind_param($approve_stmt, "i", $record_id);
            mysqli_stmt_execute($approve_stmt);
            mysqli_stmt_close($approve_stmt);

            $book_stmt = mysqli_prepare($con,
                "UPDATE book SET status = 'Available' WHERE book_id = ?"
            );
            mysqli_stmt_bind_param($book_stmt, "i", $record['book_id']);
            mysqli_stmt_execute($book_stmt);
            mysqli_stmt_close($book_stmt);

            $alert_message = 'Return approved. Book is now available.';
            $alert_type    = 'success';

        // Reject = keep book as Not Available, maybe revert to 'approved' status
        } elseif ($action === 'reject') {
            $reject_stmt = mysqli_prepare($con,
                "UPDATE borrow_records SET status = 'approved' WHERE borrow_records_id = ?"
            );
            mysqli_stmt_bind_param($reject_stmt, "i", $record_id);
            mysqli_stmt_execute($reject_stmt);
            mysqli_stmt_close($reject_stmt);

            $alert_message = 'Return request rejected.';
            $alert_type    = 'warning';
        }
    }
}

// Fetch all pending requests with book and user details
$pending_result = mysqli_query($con,
    "SELECT borrow_records.borrow_records_id, borrow_records.borrow_date,
            book.book_id, book.book_title, book.author, book.isbn,
            users.user_id AS user_id,
            CONCAT(users.firstname, ' ', users.lastname) AS full_name,
            users.email
     FROM borrow_records
     JOIN book ON book.book_id = borrow_records.book_id
     JOIN users ON users.user_id = borrow_records.user_id
     WHERE borrow_records.status = 'return_pending'
     ORDER BY borrow_records.borrow_date ASC"
);
?>

<div class="page-title">
    <div class="title_left">
        <h3><small>Librarian /</small> Return Requests</h3>
    </div>
</div>
<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>Pending Return Requests</h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content">

                <?php if ($alert_message !== ''): ?>
                    <div class="alert alert-<?php echo $alert_type; ?>">
                        <?php echo htmlspecialchars($alert_message); ?>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Borrower</th>
                                <th>Email</th>
                                <th>Book Title</th>
                                <th>Author</th>
                                <th>ISBN</th>
                                <th>Requested On</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($pending_result && mysqli_num_rows($pending_result) > 0): ?>
                                <?php $i = 1; while ($row = mysqli_fetch_assoc($pending_result)): ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($row['book_title']); ?></td>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($row['author']); ?></td>
                                        <td><?php echo htmlspecialchars($row['isbn']); ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($row['borrow_date'])); ?></td>
                                        <td>
                                            <!-- Approve -->
                                            <form method="post" style="display: inline-block;">
                                                <input type="hidden" name="record_id" value="<?php echo (int) $row['borrow_records_id']; ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-success btn-sm"
                                                    onclick="return confirm('Approve return request for \'<?php echo htmlspecialchars(addslashes($row['book_title'])); ?>\'?')">
                                                    <i class="fa fa-check"></i> Approve
                                                </button>
                                            </form>

                                            <!-- Reject -->
                                            <form method="post" style="display: inline-block; margin-left: 4px;">
                                                <input type="hidden" name="record_id" value="<?php echo (int) $row['borrow_records_id']; ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Reject this return request?')">
                                                    <i class="fa fa-times"></i> Reject
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No pending borrow requests.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include('../footer.php'); ?>