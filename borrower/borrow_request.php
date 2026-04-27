<?php
include('../header.php');

// Fetch all approved/borrowed books for the current user where return_date is NULL
$borrowed_result = mysqli_query($con,
    "SELECT borrow_records.borrow_records_id, borrow_records.borrow_date,
            borrow_records.due_date, borrow_records.status,
            book.book_id, book.book_title, book.author, book.category, book.isbn
     FROM borrow_records
     JOIN book ON book.book_id = borrow_records.book_id
     WHERE borrow_records.user_id = $id_session
     AND borrow_records.status IN ('pending', 'rejected') 
     AND borrow_records.return_date IS NULL
     ORDER BY borrow_records.due_date ASC"
);
?>

<div class="page-title">
    <div class="title_left">
        <h2>Borrow Request</h2>
    </div>
</div>
<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
            <div class="x_content">

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Book Title</th>
                                <th>Author</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($borrowed_result && mysqli_num_rows($borrowed_result) > 0): ?>
                                <?php $i = 1; while ($row = mysqli_fetch_assoc($borrowed_result)): ?>
                                    <?php
                                        $today    = new DateTime();
                                        $due_date = new DateTime($row['due_date']);
                                        $is_overdue = $today > $due_date;
                                        $days_diff = (int) $today->diff($due_date)->days;
                                    ?>
                                    <tr class="<?php echo $is_overdue ? 'danger' : ''; ?>">
                                        <td><?php echo $i++; ?></td>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($row['book_title']); ?></td>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($row['author']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row['borrow_date'])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row['due_date'])); ?></td>
                                        <td><?php echo ucfirst($row['status']); ?></td>
                        
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">You have no currently borrowed books.</td>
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