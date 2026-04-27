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

    <a href="borrowerdashboard.php" class="<?php echo $current_page === 'borrowerdashboard.php' ? 'active' : ''; ?>">
        <i class="fa fa-dashboard"></i> Dashboard
    </a>

    <!-- Browse Books -->
    <a href="borrow_book.php"
       class="<?= $current_page == 'borrow_book.php' ? 'active' : '' ?>">
        <i class="fa fa-search"></i> Browse Books
    </a>

<div class="menu-item <?= $isMyBooks ? 'active' : '' ?>">
    <a href="#" class="menu-toggle">
        <i class="fa fa-book"></i> My Books
        <i class="fa fa-caret-down" style="float:right;"></i>
    </a>

<div class="submenu" style="<?= $isMyBooks ? 'display:block;' : 'display:none;' ?>">
        <a href="borrow_request.php"
            class="<?= $current_page == 'borrow_request.php' ? 'active' : '' ?>">
            Borrow Request
        </a>
        <a href="return_request.php"
            class="<?= $current_page == 'return_request.php' ? 'active' : '' ?>">
            Return Request
        </a>
        <a href="currently_borrowed.php"
            class="<?= $current_page == 'currently_borrowed.php' ? 'active' : '' ?>">
            Currently Borrowed
        </a>

        <a href="history.php"
            class="<?= $current_page == 'history.php' ? 'active' : '' ?>">
            History
        </a>

        </div>
    </div>
    <a href="pay_penalty.php" class="<?php echo $current_page === 'pay_penalty.php' ? 'active' : ''; ?>">
        <i class="fa fa-credit-card"></i> Pay Penalty
    </a>

</div>

<!-- Logout -->
<div class="sidebar-footer">
    <a href="logout.php">
        <i class="fa fa-sign-out-alt"></i> Logout
    </a>
</div>

<script>
document.querySelectorAll('.menu-toggle').forEach(toggle => {
    toggle.addEventListener('click', function(e) {
        e.preventDefault();

        let submenu = this.nextElementSibling;

        if (submenu.style.display === "block") {
            submenu.style.display = "none";
        } else {
            submenu.style.display = "block";
        }
    });
});
</script>
