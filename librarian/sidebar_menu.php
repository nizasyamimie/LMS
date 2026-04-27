<?php
// Fetch user profile for the sidebar
$user_query = mysqli_query($con, "SELECT * FROM users WHERE user_id='$id_session'") or die(mysqli_error($con));
$row = mysqli_fetch_array($user_query);

$profile_image = '';
if (!empty($row['profile_image'])) {
    $profile_image = $row['profile_image'];
} elseif (!empty($row['admin_image'])) {
    $profile_image = $row['admin_image'];
}

// Detect current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Brand -->
<a href="home.php" class="sidebar-brand">
    <div class="brand-icon"><i class="fa fa-university"></i></div>
    <span>Library Pro</span>
</a>

<!-- Profile -->
<div class="sidebar-profile">
    <div class="profile-text">
        <small>Welcome</small>
        <strong><?php echo htmlspecialchars($row['firstname']); ?></strong>
    </div>
</div>

<!-- Navigation Links -->
<div class="sidebar-nav">

    <div class="nav-section-label">File Information</div>

    <a href="home.php" class="<?php echo $current_page === 'home.php' ? 'active' : ''; ?>">
        <i class="fa fa-home"></i> Home
    </a>
    <a href="newbookmanagement.php" class="<?php echo $current_page === 'newbookmanagement.php' ? 'active' : ''; ?>">
        <i class="fa fa-book"></i> Books
    </a>
    <a href="librarian.php" class="<?php echo $current_page === 'librarian.php' ? 'active' : ''; ?>">
        <i class="fa fa-user"></i> Librarians
    </a>
    <a href="member.php" class="<?php echo $current_page === 'member.php' ? 'active' : ''; ?>">
    <i class="fa fa-file-lines"></i> Members
    </a>
    <a href="borrow_book_approval.php" class="<?php echo $current_page === 'borrow_book_approval.php' ? 'active' : ''; ?>">
        <i class="fa fa-book-open"></i> Borrow Request
    </a>
    <a href="returned_book.php" class="<?php echo $current_page === 'returned_book.php' ? 'active' : ''; ?>">
        <i class="fa fa-rotate-left"></i> Return Request 
    </a>
    <a href="managepenalty.php" class="<?php echo $current_page === 'managepenalty.php' ? 'active' : ''; ?>">
        <i class="fa fa-money-bill"></i> Penalty 
    </a>

</div>

<!-- Logout -->
<div class="sidebar-footer">
    <a href="logout.php">
        <i class="fa fa-sign-out-alt"></i> Logout
    </a>
</div>