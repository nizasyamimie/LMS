<?php
include('../header.php');

// ✅ HANDLE RETURN REQUEST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrow_records_id'])) {
    $borrow_id = (int) $_POST['borrow_records_id'];

    $stmt = mysqli_prepare($con, "
        UPDATE borrow_records 
        SET status = 'return_pending' 
        WHERE borrow_records_id = ? 
        AND user_id = ?
        AND status = 'approved'
    ");
    mysqli_stmt_bind_param($stmt, "ii", $borrow_id, $id_session);
    mysqli_stmt_execute($stmt);
}

// Fetch currently borrowed books
$borrowed_result = mysqli_query($con,
    "SELECT borrow_records.borrow_records_id, borrow_records.borrow_date,
            borrow_records.due_date, borrow_records.status,
            book.book_id, book.book_title, book.author, book.category, book.isbn
     FROM borrow_records
     JOIN book ON book.book_id = borrow_records.book_id
     WHERE borrow_records.user_id = $id_session
     AND borrow_records.status = 'approved'
     AND borrow_records.return_date IS NULL
     ORDER BY borrow_records.due_date ASC"
);
?>

<div class="page-title">
    <div class="title_left">
        <h3><small>Borrower /</small> Currently Borrowed</h3>
    </div>
</div>

<div class="clearfix"></div>

<div class="row">
<div class="col-md-12">
<div class="x_panel">

<div class="x_title">
    <h2>My Borrowed Books</h2>
    <div class="clearfix"></div>
</div>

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
    <th>Action</th>
</tr>
</thead>

<tbody>
<?php if ($borrowed_result && mysqli_num_rows($borrowed_result) > 0): ?>
    <?php $i = 1; while ($row = mysqli_fetch_assoc($borrowed_result)): ?>
        <?php
            $today = new DateTime();
            $due_date = new DateTime($row['due_date']);
            $is_overdue = $today > $due_date;
            $days_diff = (int) $today->diff($due_date)->days;
        ?>

        <tr class="<?php echo $is_overdue ? 'danger' : ''; ?>">
            <td><?php echo $i++; ?></td>

            <td style="text-transform: capitalize;">
                <?php echo htmlspecialchars($row['book_title']); ?>
            </td>

            <td style="text-transform: capitalize;">
                <?php echo htmlspecialchars($row['author']); ?>
            </td>

            <td><?php echo date('M d, Y', strtotime($row['borrow_date'])); ?></td>

            <td><?php echo date('M d, Y', strtotime($row['due_date'])); ?></td>

            <td>
                <?php if ($is_overdue): ?>
                    <span class="label label-danger">
                        Overdue by <?php echo $days_diff; ?> day(s)
                    </span>
                <?php else: ?>
                    <span class="label label-success">
                        <?php echo $days_diff; ?> day(s) left
                    </span>
                <?php endif; ?>
            </td>

            <!-- ✅ FIXED ACTION COLUMN -->
            <td>
                <button
                    type="button"
                    class="btn btn-primary btn-sm"
                    onclick="confirmReturn(<?php echo (int) $row['borrow_records_id']; ?>, '<?php echo addslashes(htmlspecialchars($row['book_title'])); ?>')">
                    <i class="fa fa-undo"></i> Return
                </button>
            </td>

        </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr>
        <td colspan="7" class="text-center">
            You have no currently borrowed books.
        </td>
    </tr>
<?php endif; ?>
</tbody>
</table>

</div>
</div>

</div>
</div>
</div>

<!-- ✅ FIXED FORM -->
<form method="post" id="returnConfirmForm">
    <input type="hidden" name="borrow_records_id" id="returnBookIdInput">
</form>

<!-- Overlay -->
<div id="returnOverlay" onclick="closeReturnModal()"
style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9998;">
</div>

<!-- Modal -->
<div id="returnModal"
style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%);
background:#fff; border-radius:8px; width:340px; z-index:9999; box-shadow:0 5px 20px rgba(0,0,0,0.3);">

<div style="background:#337ab7; color:#fff; padding:14px;">
    Confirm Return
</div>

<div style="padding:20px; text-align:center;">
    <p>You are about to return:</p>
    <strong id="returnModalBookTitle"></strong>
</div>

<div style="padding:10px; text-align:right;">
    <button type="button" onclick="closeReturnModal()">Cancel</button>
    <button type="button" onclick="submitReturn()">Yes, Return</button>
</div>

</div>

<script>
function confirmReturn(id, title) {
    document.getElementById('returnBookIdInput').value = id;
    document.getElementById('returnModalBookTitle').textContent = title;
    document.getElementById('returnOverlay').style.display = 'block';
    document.getElementById('returnModal').style.display = 'block';
}

function closeReturnModal() {
    document.getElementById('returnOverlay').style.display = 'none';
    document.getElementById('returnModal').style.display = 'none';
}

function submitReturn() {
    document.getElementById('returnConfirmForm').submit();
}
</script>

<?php include('footer.php'); ?>