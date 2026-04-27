<?php
include('../header.php');

$alert_message = '';
$alert_type = 'success';
$allowed_books = 3;
$allowed_days = 7;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrow_book_id'])) {
    $book_id = (int) $_POST['borrow_book_id'];

    // Check active borrowed books count (borrowed + pending)
    $active_statement = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM borrow_records WHERE user_id = ? AND status IN ('borrowed', 'pending')");
    mysqli_stmt_bind_param($active_statement, "i", $id_session);
    mysqli_stmt_execute($active_statement);
    $active_result = mysqli_stmt_get_result($active_statement);
    $active_total = (int) (mysqli_fetch_assoc($active_result)['total'] ?? 0);
    mysqli_stmt_close($active_statement);

    // Check duplicate borrow (already borrowed or pending for this book)
    $duplicate_statement = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM borrow_records WHERE user_id = ? AND book_id = ? AND status IN ('borrowed', 'pending')");
    mysqli_stmt_bind_param($duplicate_statement, "ii", $id_session, $book_id);
    mysqli_stmt_execute($duplicate_statement);
    $duplicate_result = mysqli_stmt_get_result($duplicate_statement);
    $duplicate_total = (int) (mysqli_fetch_assoc($duplicate_result)['total'] ?? 0);
    mysqli_stmt_close($duplicate_statement);

    // Fetch book details
    $book_statement = mysqli_prepare($con, "SELECT book_id, book_title, status FROM book WHERE book_id = ? LIMIT 1");
    mysqli_stmt_bind_param($book_statement, "i", $book_id);
    mysqli_stmt_execute($book_statement);
    $book_result = mysqli_stmt_get_result($book_statement);
    $book = mysqli_fetch_assoc($book_result);
    mysqli_stmt_close($book_statement);

    if (!$book) {
        $alert_message = 'Selected book could not be found.';
        $alert_type = 'danger';
    } elseif ($active_total >= $allowed_books) {
        $alert_message = 'You have already reached the maximum number of borrowed books (' . $allowed_books . ' books).';
        $alert_type = 'danger';
    } elseif ($duplicate_total > 0) {
        $alert_message = 'You already have an active or pending request for this book.';
        $alert_type = 'danger';
    } elseif ($book['status'] !== 'Available') {
        $alert_message = 'This book is not available for borrowing.';
        $alert_type = 'danger';
    } else {
        $request_date = date('Y-m-d H:i:s');

        $insert_statement = mysqli_prepare(
            $con,
            "INSERT INTO borrow_records (user_id, book_id, borrow_date, due_date, status)
             VALUES (?, ?, ?, NULL, 'pending')"
        );
        mysqli_stmt_bind_param($insert_statement, "iis", $id_session, $book_id, $request_date);
        mysqli_stmt_execute($insert_statement);
        mysqli_stmt_close($insert_statement);

        $alert_message = 'Borrow request submitted. Please wait for librarian approval.';
        $alert_type = 'success';
    }
}

// Search logic
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search !== '') {
    $search_param = '%' . $search . '%';
    $books_statement = mysqli_prepare(
        $con,
        "SELECT book_id, book_title, author, category, isbn, status
         FROM book
         WHERE (book_title LIKE ? OR author LIKE ? OR category LIKE ?)
         ORDER BY book_title ASC"
    );
    mysqli_stmt_bind_param($books_statement, "sss", $search_param, $search_param, $search_param);
    mysqli_stmt_execute($books_statement);
    $books_result = mysqli_stmt_get_result($books_statement);
} else {
    $books_result = mysqli_query(
        $con,
        "SELECT book_id, book_title, author, category, isbn, status
         FROM book
         ORDER BY book_title ASC"
    );
}
?>

<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>Books <small>Loan period: <?php echo $allowed_days; ?> days</small></h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content">

                <?php if ($alert_message !== ''): ?>
                    <div class="alert alert-<?php echo $alert_type; ?>">
                        <?php echo htmlspecialchars($alert_message); ?>
                    </div>
                <?php endif; ?>

                <div class="alert alert-info">
                    You can borrow up to <strong><?php echo $allowed_books; ?></strong> book(s) at a time.
                </div>

                <!-- Search Bar -->
                <form method="GET" action="" style="margin-bottom: 15px;">
                    <div class="input-group">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search by title, author, or category..."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                        <span class="input-group-btn">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> Search
                            </button>
                            <?php if ($search !== ''): ?>
                                <a href="?" class="btn btn-default">
                                    <i class="fa fa-times"></i> Clear
                                </a>
                            <?php endif; ?>
                        </span>
                    </div>
                </form>

                <?php if ($search !== ''): ?>
                    <p class="text-muted">Showing results for: <strong><?php echo htmlspecialchars($search); ?></strong></p>
                <?php endif; ?>

                <!-- Books Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>ISBN</th>
                                <th>Availability</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($books_result && mysqli_num_rows($books_result) > 0): ?>
                                <?php while ($book = mysqli_fetch_assoc($books_result)): ?>
                                    <?php $is_available = $book['status'] === 'Available'; ?>
                                    <tr>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($book['book_title']); ?></td>
                                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($book['author']); ?></td>
                                        <td><?php echo htmlspecialchars($book['category']); ?></td>
                                        <td><?php echo htmlspecialchars($book['isbn']); ?></td>
                                        <td>
                                            <?php if ($is_available): ?>
                                                <span class="label label-success">Available</span>
                                            <?php else: ?>
                                                <span class="label label-default">Not Available</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($is_available): ?>
                                                <button
                                                    type="button"
                                                    class="btn btn-primary btn-sm"
                                                    onclick="confirmBorrow(<?php echo (int) $book['book_id']; ?>, '<?php echo addslashes(htmlspecialchars($book['book_title'])); ?>')">
                                                    <i class="fa fa-book"></i> Borrow
                                                </button>
                                            <?php else: ?>
                                                <span style="padding: 5px 10px; background-color: #e0e0e0; color: #999; border-radius: 4px; font-size: 12px; cursor: not-allowed;">
                                                    <i class="fa fa-ban"></i> Not Available
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <?php echo $search !== '' ? 'No books matched your search.' : 'No books were found.'; ?>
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

<!-- Hidden borrow form -->
<form method="post" id="borrowConfirmForm" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
    <input type="hidden" name="borrow_book_id" id="borrowBookIdInput" value="">
    <?php if ($search !== ''): ?>
        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
    <?php endif; ?>
</form>

<!-- Overlay backdrop -->
<div id="borrowOverlay" onclick="closeBorrowModal()" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9998;"></div>

<!-- Confirmation Modal (pure HTML/CSS/JS — no Bootstrap dependency) -->
<div id="borrowModal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; border-radius:8px; width:340px; z-index:9999; box-shadow:0 5px 20px rgba(0,0,0,0.3); overflow:hidden;">
    <div style="background:#337ab7; color:#fff; padding:14px 18px; font-size:15px; font-weight:bold;">
        <i class="fa fa-book"></i> Confirm Borrow
    </div>
    <div style="padding:24px 18px; text-align:center;">
        <p style="font-size:14px; color:#555; margin:0 0 8px;">You are about to borrow:</p>
        <p id="borrowModalBookTitle" style="font-size:17px; font-weight:bold; color:#337ab7; text-transform:capitalize; margin:0 0 8px;"></p>
        <p style="font-size:12px; color:#999; margin:0;">Loan period: <?php echo $allowed_days; ?> days</p>
    </div>
    <div style="padding:12px 18px; border-top:1px solid #eee; text-align:right;">
        <button
            type="button"
            onclick="closeBorrowModal()"
            style="padding:7px 16px; border-radius:4px; border:1px solid #ccc; background:#fff; cursor:pointer; font-size:13px; margin-right:6px;">
            <i class="fa fa-times"></i> Cancel
        </button>
        <button
            type="button"
            onclick="submitBorrow()"
            style="padding:7px 16px; border-radius:4px; border:none; background:#337ab7; color:#fff; cursor:pointer; font-size:13px;">
            <i class="fa fa-check"></i> Yes, Borrow
        </button>
    </div>
</div>

<script>
function confirmBorrow(bookId, bookTitle) {
    document.getElementById('borrowBookIdInput').value = bookId;
    document.getElementById('borrowModalBookTitle').textContent = bookTitle;
    document.getElementById('borrowOverlay').style.display = 'block';
    document.getElementById('borrowModal').style.display = 'block';
}

function closeBorrowModal() {
    document.getElementById('borrowOverlay').style.display = 'none';
    document.getElementById('borrowModal').style.display = 'none';
}

function submitBorrow() {
    closeBorrowModal();
    document.getElementById('borrowConfirmForm').submit();
}
</script>

<?php include('footer.php'); ?>