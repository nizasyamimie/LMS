<?php
include('../header.php');

$alert_message = '';
$alert_type = 'success';
$penalty_rate = borrower_get_penalty_rate($con);
$borrower_name = borrower_full_name($borrower_account);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_borrow_id'])) {
    $borrow_book_id = (int) $_POST['return_borrow_id'];

    $loan_statement = mysqli_prepare(
        $con,
        "SELECT bb.borrow_book_id, bb.book_id, bb.due_date, b.book_title
         FROM borrow_book bb
         INNER JOIN book b ON b.book_id = bb.book_id
         WHERE bb.borrow_book_id = ? AND bb.user_id = ? AND bb.status = 'borrowed'
         LIMIT 1"
    );
    mysqli_stmt_bind_param($loan_statement, "ii", $borrow_book_id, $id_session);
    mysqli_stmt_execute($loan_statement);
    $loan_result = mysqli_stmt_get_result($loan_statement);
    $loan = mysqli_fetch_assoc($loan_result);
    mysqli_stmt_close($loan_statement);

    if (!$loan) {
        $alert_message = 'That borrowed book could not be found under your account.';
        $alert_type = 'danger';
    } else {
        $penalty = borrower_calculate_penalty($loan['due_date'], $penalty_rate);
        $returned_at = date('Y-m-d H:i:s');

        $update_loan_statement = mysqli_prepare(
            $con,
            "UPDATE borrow_book
             SET status = 'returned', date_returned = ?, book_penalty = ?
             WHERE borrow_book_id = ?"
        );
        mysqli_stmt_bind_param($update_loan_statement, "sdi", $returned_at, $penalty, $borrow_book_id);
        mysqli_stmt_execute($update_loan_statement);
        mysqli_stmt_close($update_loan_statement);

        $update_book_statement = mysqli_prepare($con, "UPDATE book SET remarks = 'Available' WHERE book_id = ?");
        mysqli_stmt_bind_param($update_book_statement, "i", $loan['book_id']);
        mysqli_stmt_execute($update_book_statement);
        mysqli_stmt_close($update_book_statement);

        borrower_record_report($con, (int) $loan['book_id'], (int) $id_session, $borrower_name, 'Returned Book via Borrower Portal');

        $alert_message = $penalty > 0
            ? 'Book returned successfully. A penalty of RM ' . number_format($penalty, 2) . ' was recorded.'
            : 'Book returned successfully with no penalty.';
        $alert_type = 'success';
    }
}

$loans_statement = mysqli_prepare(
    $con,
    "SELECT bb.borrow_book_id, bb.date_borrowed, bb.due_date, b.book_title, b.author, b.isbn
     FROM borrow_book bb
     INNER JOIN book b ON b.book_id = bb.book_id
     WHERE bb.user_id = ? AND bb.status = 'borrowed'
     ORDER BY bb.due_date ASC"
);
mysqli_stmt_bind_param($loans_statement, "i", $id_session);
mysqli_stmt_execute($loans_statement);
$loans_result = mysqli_stmt_get_result($loans_statement);
?>

<div class="page-title">
    <div class="title_left">
        <h3><small>Borrower /</small> Return Book</h3>
    </div>
</div>
<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>Current Loans <small>Return books from your account</small></h2>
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
                                <th>Title</th>
                                <th>Author</th>
                                <th>ISBN</th>
                                <th>Date Borrowed</th>
                                <th>Due Date</th>
                                <th>Penalty Today</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($loans_result && mysqli_num_rows($loans_result) > 0): ?>
                                <?php while ($loan = mysqli_fetch_assoc($loans_result)): ?>
                                    <?php $penalty = borrower_calculate_penalty($loan['due_date'], $penalty_rate); ?>
                                    <tr>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($loan['book_title']); ?></td>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($loan['author']); ?></td>
                                        <td><?php echo htmlspecialchars($loan['isbn']); ?></td>
                                        <td><?php echo date('M d, Y h:i a', strtotime($loan['date_borrowed'])); ?></td>
                                        <td><?php echo date('M d, Y h:i a', strtotime($loan['due_date'])); ?></td>
                                        <td><?php echo $penalty > 0 ? 'RM ' . number_format($penalty, 2) : 'No Penalty'; ?></td>
                                        <td>
                                            <form method="post" action="">
                                                <input type="hidden" name="return_borrow_id" value="<?php echo (int) $loan['borrow_book_id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fa fa-undo"></i> Return
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">You do not have any active return books.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
mysqli_stmt_close($loans_statement);
include('footer.php');
?>
