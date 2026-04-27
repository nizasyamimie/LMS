<div class="top_nav">
    <div class="nav_menu">
        <nav role="navigation">
            <div class="nav toggle">
                <a id="menu_toggle"><i class="fa fa-bars"></i></a>
            </div>
            <ul class="nav navbar-nav navbar-right">
                <li class="nav navbar-nav navbar-left">
                    <h4 style="font-weight: bold; padding-left: 20px;"><?php echo htmlspecialchars($borrower_account['firstname']); ?> Portal</h4>
                </li>
                <li>
                    <a href="javascript:;" class="user-profile dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                        <img src="../images/user.png" alt="">
                        <?php echo htmlspecialchars($borrower_name !== '' ? $borrower_name : $borrower_account['firstname']); ?>
                        <span class="fa fa-angle-down"></span>
                    </a>
                    <ul class="dropdown-menu dropdown-usermenu pull-right">
                        <li><a href="logout.php"><i class="fa fa-sign-out pull-right"></i> Log Out</a></li>
                    </ul>
                </li>
            </ul>
        </nav>
    </div>
</div>
