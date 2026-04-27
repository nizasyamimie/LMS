<?php
include('../header.php');

$alert_message = '';
$alert_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrow_book_id'])) {
    $book_id = (int) $_POST['borrow_book_id'];

    $active_statement = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM borrow_records WHERE user_id = ? AND status IN ('borrowed', 'pending')");
    mysqli_stmt_bind_param($active_statement, "i", $id_session);
    mysqli_stmt_execute($active_statement);
    $active_result = mysqli_stmt_get_result($active_statement);
    $active_total = (int) (mysqli_fetch_assoc($active_result)['total'] ?? 0);
    mysqli_stmt_close($active_statement);

    $duplicate_statement = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM borrow_records WHERE user_id = ? AND book_id = ? AND status IN ('borrowed', 'pending')");
    mysqli_stmt_bind_param($duplicate_statement, "ii", $id_session, $book_id);
    mysqli_stmt_execute($duplicate_statement);
    $duplicate_result = mysqli_stmt_get_result($duplicate_statement);
    $duplicate_total = (int) (mysqli_fetch_assoc($duplicate_result)['total'] ?? 0);
    mysqli_stmt_close($duplicate_statement);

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
            "INSERT INTO borrow_records (user_id, book_id, borrow_date, due_date, status, fine, payment_status)
             VALUES (?, ?, ?, NULL, 'pending', 0, NULL)"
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
        "SELECT book_id, book_title, author, category, isbn, status, book_image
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
        "SELECT book_id, book_title, author, category, isbn, status, book_image
         FROM book
         ORDER BY book_title ASC"
    );
}
?>

<div class="page-title d-flex justify-content-between align-items-center">
    <div class="title_left">
        <h3><small>Book Management</small></h3>
    </div>
    <div class="title_right">
        <a href="add_book.php" class="btn btn-primary">
            <i class="fa fa-plus"></i> Add Book
        </a>
    </div>
</div>

<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">

            <?php if ($alert_message !== ''): ?>
                <div class="alert alert-<?php echo $alert_type; ?>">
                    <?php echo $alert_message; ?>
                </div>
            <?php endif; ?>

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
                            <th>Image</th>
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
                                    <td>
                                        <?php if (!empty($book['book_image'])): ?>
                                            <img src="../uploads/<?php echo htmlspecialchars($book['book_image']); ?>"
                                                 alt="Book Cover"
                                                 style="width: 100px; height: 160px; object-fit: cover; border-radius: 4px;">
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:11px;">No Image</span>
                                        <?php endif; ?>
                                    </td>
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
                                        <a href="edit_book.php?book_id=<?php echo $book['book_id']; ?>"
                                           class="btn btn-warning btn-sm">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                        <a href="delete_book.php?book_id=<?php echo $book['book_id']; ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Are you sure you want to delete this book?');">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">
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

<?php include('../footer.php'); ?>