<?php include ('../include/dbcon.php');
$ID = $_GET['book_id'] ?? null;
if (!$ID) {
    die("Error: No book ID provided.");
}
?>
<?php include ('../header.php'); ?>

<div class="page-title">
    <div class="title_left">
        <h3>
            <small>Home / Books /</small> Edit Book Information
        </h3>
    </div>
</div>
<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
            <div class="x_title">
                <h2><i class="fa fa-pencil"></i> Edit Book</h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content">

<?php
$query = mysqli_query($con, "SELECT * FROM book WHERE book_id='$ID'")
    or die(mysqli_error($con));
$row = mysqli_fetch_array($query);
if (!$row) {
    die("Error: Book not found.");
}

if (isset($_POST['update11'])) {
    $id = $_GET['book_id'];
    $book_title = $_POST['book_title'];
    $category = $_POST['category'];
    $author = $_POST['author'];
    $publisher_name = $_POST['publisher_name'];
    $isbn = $_POST['isbn'];
    $copyright_year = $_POST['copyright_year'];
    $status = $_POST['status'];

    $remark = ($status == 'Lost' || $status == 'Damaged') ? 'Not Available' : 'Available';

    // Check if new image is uploaded
    if (empty($_FILES['image']['name'])) {
        // No new image — keep old one
        $profile = $row['book_image'];
    } else {
        $size = $_FILES["image"]["size"];
        if ($size > 10000000) {
            die("File too large!");
        }
        $profile = $_FILES["image"]["name"];
        move_uploaded_file($_FILES["image"]["tmp_name"], "../uploads/" . $profile);
    }

    $stmt = mysqli_prepare($con, "UPDATE book SET 
        book_title=?, category=?, author=?, publisher_name=?, isbn=?,
        copyright_year=?, status=?, book_image=?, remarks=?
        WHERE book_id=?");
    mysqli_stmt_bind_param($stmt, "sssssssssi", 
        $book_title, $category, $author, $publisher_name, $isbn,
        $copyright_year, $status, $profile, $remark, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo "<script>alert('Successfully Updated Book Info!'); window.location='newbookmanagement.php'</script>";
}
?>

                <form method="post" enctype="multipart/form-data" class="form-horizontal form-label-left">

                    <div class="form-group">
                        <label class="control-label col-md-4">Book Image</label>
                        <div class="col-md-4">
                            <?php if (!empty($row['book_image'])): ?>
                                <img src="../uploads/<?php echo htmlspecialchars($row['book_image']); ?>"
                                     width="100px" height="100px"
                                     style="border:1px solid black; border-radius:5px;">
                            <?php else: ?>
                                <span class="text-muted">No Image</span>
                            <?php endif; ?>
                            <input type="file" style="height:44px; margin-top:10px;" name="image" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-md-4">Title <span class="required" style="color:red;">*</span></label>
                        <div class="col-md-4">
                            <input type="text" name="book_title" value="<?php echo htmlspecialchars($row['book_title']); ?>" required="required" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-md-4">Author <span class="required" style="color:red;">*</span></label>
                        <div class="col-md-4">
                            <input type="text" name="author" value="<?php echo htmlspecialchars($row['author']); ?>" required="required" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-md-4">Publisher</label>
                        <div class="col-md-4">
                            <input type="text" name="publisher_name" value="<?php echo htmlspecialchars($row['publisher_name']); ?>" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-md-4">ISBN <span class="required" style="color:red;">*</span></label>
                        <div class="col-md-4">
                            <input type="text" name="isbn" value="<?php echo htmlspecialchars($row['isbn']); ?>" required="required" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-md-4">Copyright &copy; year</label>
                        <div class="col-md-3">
                            <input type="text" name="copyright_year" value="<?php echo htmlspecialchars($row['copyright_year']); ?>" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-md-4">Status <span class="required" style="color:red;">*</span></label>
                        <div class="col-md-3">
                            <select name="status" class="select2_single form-control">
                                <option value="Available" <?php echo $row['status'] == 'Available' ? 'selected' : ''; ?>>Available</option>
                                <option value="Damaged" <?php echo $row['status'] == 'Damaged' ? 'selected' : ''; ?>>Damaged</option>
                                <option value="Lost" <?php echo $row['status'] == 'Lost' ? 'selected' : ''; ?>>Lost</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-md-4">Category <span class="required" style="color:red;">*</span></label>
                        <div class="col-md-3">
                            <select name="category" class="select2_single form-control" required="required">
                                <option value="CSE" <?php echo $row['category'] == 'CSE' ? 'selected' : ''; ?>>CSE</option>
                                <option value="ME" <?php echo $row['category'] == 'ME' ? 'selected' : ''; ?>>ME</option>
                                <option value="EC" <?php echo $row['category'] == 'EC' ? 'selected' : ''; ?>>EC</option>
                                <option value="EN" <?php echo $row['category'] == 'EN' ? 'selected' : ''; ?>>EN</option>
                                <option value="Civil" <?php echo $row['category'] == 'Civil' ? 'selected' : ''; ?>>Civil</option>
                                <option value="BBA" <?php echo $row['category'] == 'BBA' ? 'selected' : ''; ?>>BBA</option>
                                <option value="MBA" <?php echo $row['category'] == 'MBA' ? 'selected' : ''; ?>>MBA</option>
                                <option value="B-Pharma" <?php echo $row['category'] == 'B-Pharma' ? 'selected' : ''; ?>>B-Pharma</option>
                            </select>
                        </div>
                    </div>

                    <div class="ln_solid"></div>
                    <div class="form-group">
                        <div class="col-md-9 col-sm-9 col-xs-12 col-md-offset-3">
                            <a href="newbookmanagement.php" class="btn btn-primary"><i class="fa fa-times-circle-o"></i> Cancel</a>
                            <button type="submit" name="update11" class="btn btn-success"><i class="glyphicon glyphicon-save"></i> Update</button>
                        </div>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php include ('../footer.php'); ?>