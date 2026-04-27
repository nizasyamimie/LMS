<?php
include('../header.php');

$total_books_query = mysqli_query($con, "SELECT COUNT(book_id) AS total FROM book");
$total_books = (int) mysqli_fetch_assoc($total_books_query)['total'];

$total_members_query = mysqli_query($con, "SELECT COUNT(user_id) AS total FROM users");
$total_members = (int) mysqli_fetch_assoc($total_members_query)['total'];

$books_on_loan_query = mysqli_query($con, "SELECT COUNT(borrow_book_id) AS total FROM borrow_book WHERE borrowed_status = 'borrowed'");
$books_on_loan = (int) mysqli_fetch_assoc($books_on_loan_query)['total'];

$overdue_books_query = mysqli_query($con, "SELECT COUNT(borrow_book_id) AS total FROM borrow_book WHERE borrowed_status = 'borrowed' AND due_date < NOW()");
$overdue_books = (int) mysqli_fetch_assoc($overdue_books_query)['total'];

$lost_books_query = mysqli_query($con, "SELECT COUNT(book_id) AS total FROM book WHERE status = 'Lost'");
$lost_books = (int) mysqli_fetch_assoc($lost_books_query)['total'];

$total_fines_query = mysqli_query($con, "SELECT SUM(book_penalty) AS total FROM return_book");
$total_fines = mysqli_fetch_assoc($total_fines_query)['total'];
$total_fines_formatted = number_format((float) $total_fines, 2);

$categories_query = mysqli_query($con, "SELECT category, COUNT(book_id) AS count FROM book GROUP BY category ORDER BY count DESC LIMIT 6");
$category_labels = [];
$category_data = [];
while ($category_row = mysqli_fetch_assoc($categories_query)) {
    $category_labels[] = $category_row['category'];
    $category_data[] = (int) $category_row['count'];
}

$members_type_query = mysqli_query($con, "SELECT type, COUNT(user_id) AS count FROM user GROUP BY type");
$member_type_labels = [];
$member_type_data = [];
while ($member_row = mysqli_fetch_assoc($members_type_query)) {
    $member_type_labels[] = $member_row['type'];
    $member_type_data[] = (int) $member_row['count'];
}

$recent_activity_query = mysqli_query(
    $con,
    "SELECT report.detail_action, report.date_transaction, report.admin_name, book.book_title,
            user.firstname, user.lastname
     FROM report
     LEFT JOIN book ON report.book_id = book.book_id
     LEFT JOIN user ON report.user_id = user.user_id
     ORDER BY report.date_transaction DESC
     LIMIT 5"
);

$availability_rate = $total_books > 0 ? round((($total_books - $books_on_loan) / $total_books) * 100) : 0;
$top_category = !empty($category_labels) ? $category_labels[0] : 'No category';
?>

<style>
    .dash-page {
        margin: 18px 0 0;
    }

    .dash-hero {
        background: linear-gradient(135deg, #163a5f 0%, #1f6f8b 100%);
        border-radius: 18px;
        color: #fff;
        padding: 28px 30px;
        margin-bottom: 22px;
        box-shadow: 0 12px 28px rgba(22, 58, 95, 0.16);
    }

    .dash-hero small {
        display: inline-block;
        font-size: 11px;
        letter-spacing: 1.4px;
        text-transform: uppercase;
        opacity: 0.8;
        margin-bottom: 10px;
    }

    .dash-hero h2 {
        margin: 0 0 8px;
        font-size: 31px;
        font-weight: 700;
    }

    .dash-hero p {
        margin: 0;
        max-width: 700px;
        color: rgba(255, 255, 255, 0.88);
        font-size: 15px;
        line-height: 1.7;
    }

    .dash-insights {
        margin-top: 18px;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .dash-chip {
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 999px;
        padding: 10px 16px;
        font-size: 13px;
    }

    .dash-chip strong {
        color: #fff;
    }

    .dash-stat {
        background: #fff;
        border: 1px solid #e6edf2;
        border-radius: 18px;
        padding: 20px;
        box-shadow: 0 10px 22px rgba(17, 38, 59, 0.06);
        margin-bottom: 18px;
        min-height: 170px;
    }

    .dash-stat-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 18px;
    }

    .dash-stat-head i {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 18px;
    }

    .dash-stat-label {
        color: #748391;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-size: 11px;
        font-weight: 700;
    }

    .dash-stat-value {
        color: #183b56;
        font-size: 34px;
        line-height: 1.1;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .dash-stat-note {
        color: #687785;
        font-size: 14px;
        line-height: 1.6;
    }

    .tone-books i { background: #1f6f8b; }
    .tone-members i { background: #4f8a8b; }
    .tone-loans i { background: #f4a261; }
    .tone-overdue i { background: #e76f51; }
    .tone-lost i { background: #7b6d8d; }
    .tone-fines i { background: #2a9d8f; }

    .dash-panel {
        background: #fff;
        border: 1px solid #e6edf2;
        border-radius: 18px;
        padding: 22px;
        box-shadow: 0 10px 22px rgba(17, 38, 59, 0.06);
        margin-bottom: 20px;
    }

    .dash-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }

    .dash-panel-head h3 {
        margin: 0;
        color: #183b56;
        font-size: 20px;
        font-weight: 700;
    }

    .dash-panel-head span {
        color: #7a8a98;
        font-size: 13px;
    }

    .dash-chart {
        position: relative;
        height: 320px;
    }

    .dash-links {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .dash-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 15px 16px;
        background: #f7fafc;
        border: 1px solid #e7eef5;
        border-radius: 14px;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .dash-link:hover,
    .dash-link:focus {
        background: #edf6fb;
        border-color: #cfe3ee;
        text-decoration: none;
    }

    .dash-link strong {
        display: block;
        color: #183b56;
        font-size: 15px;
        margin-bottom: 3px;
    }

    .dash-link small {
        color: #758494;
        font-size: 12px;
    }

    .dash-link i {
        color: #1f6f8b;
        font-size: 16px;
    }

    .dash-activity {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .dash-activity li {
        border-bottom: 1px solid #edf2f6;
        padding: 14px 0;
    }

    .dash-activity li:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .dash-activity strong {
        display: block;
        color: #183b56;
        font-size: 15px;
        margin-bottom: 4px;
    }

    .dash-activity p {
        margin: 0 0 4px;
        color: #6c7a88;
        font-size: 13px;
    }

    .dash-activity span {
        color: #8a98a8;
        font-size: 12px;
    }

    @media (max-width: 991px) {
        .dash-hero {
            padding: 22px 20px;
        }

        .dash-hero h2 {
            font-size: 26px;
        }

        .dash-chart {
            height: 260px;
        }
    }
</style>

<div class="dash-page">
    <div class="page-title">
        <div class="title_left">
            <h3><small>Home /</small> Dashboard</h3>
        </div>
    </div>
    <div class="clearfix"></div>

    <section class="dash-hero">
        <small>Librarian Workspace</small>
        <h2>Library overview at a glance</h2>
        <p>Monitor collection health, borrower activity, and daily circulation from a cleaner dashboard that stays inside the existing LMS layout.</p>
        <div class="dash-insights">
            <div class="dash-chip">Top category: <strong><?php echo htmlspecialchars($top_category); ?></strong></div>
            <div class="dash-chip">Availability: <strong><?php echo $availability_rate; ?>%</strong></div>
            <div class="dash-chip">Books on loan: <strong><?php echo $books_on_loan; ?></strong></div>
        </div>
    </section>

    <div class="row">
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="dash-stat tone-books">
                <div class="dash-stat-head">
                    <span class="dash-stat-label">Collection</span>
                    <i class="fa fa-book"></i>
                </div>
                <div class="dash-stat-value"><?php echo $total_books; ?></div>
                <div class="dash-stat-note">Books currently available in the catalog.</div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="dash-stat tone-members">
                <div class="dash-stat-head">
                    <span class="dash-stat-label">Members</span>
                    <i class="fa fa-users"></i>
                </div>
                <div class="dash-stat-value"><?php echo $total_members; ?></div>
                <div class="dash-stat-note">Registered borrowers in the library system.</div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="dash-stat tone-loans">
                <div class="dash-stat-head">
                    <span class="dash-stat-label">Active Loans</span>
                    <i class="fa fa-exchange"></i>
                </div>
                <div class="dash-stat-value"><?php echo $books_on_loan; ?></div>
                <div class="dash-stat-note">Books currently borrowed by members.</div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="dash-stat tone-overdue">
                <div class="dash-stat-head">
                    <span class="dash-stat-label">Overdue</span>
                    <i class="fa fa-bell"></i>
                </div>
                <div class="dash-stat-value"><?php echo $overdue_books; ?></div>
                <div class="dash-stat-note">Borrowed books that need follow-up.</div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="dash-stat tone-lost">
                <div class="dash-stat-head">
                    <span class="dash-stat-label">Lost Books</span>
                    <i class="fa fa-times-circle"></i>
                </div>
                <div class="dash-stat-value"><?php echo $lost_books; ?></div>
                <div class="dash-stat-note">Items marked as lost in the collection.</div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="dash-stat tone-fines">
                <div class="dash-stat-head">
                    <span class="dash-stat-label">Collected Fines</span>
                    <i class="fa fa-money"></i>
                </div>
                <div class="dash-stat-value">RM <?php echo $total_fines_formatted; ?></div>
                <div class="dash-stat-note">Penalty amount recorded from returns.</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8 col-sm-12 col-xs-12">
            <div class="dash-panel">
                <div class="dash-panel-head">
                    <h3>Books by Category</h3>
                    <span>Top sections in your collection</span>
                </div>
                <div class="dash-chart">
                    <canvas id="booksByCategoryChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="dash-panel">
                <div class="dash-panel-head">
                    <h3>Quick Actions</h3>
                    <span>Common librarian tasks</span>
                </div>
                <div class="dash-links">
                    <a class="dash-link" href="borrow.php">
                        <div>
                            <strong>Borrow / Return</strong>
                            <small>Process daily circulation.</small>
                        </div>
                        <i class="fa fa-arrow-right"></i>
                    </a>
                    <a class="dash-link" href="book.php">
                        <div>
                            <strong>Books</strong>
                            <small>Browse and manage the catalog.</small>
                        </div>
                        <i class="fa fa-arrow-right"></i>
                    </a>
                    <a class="dash-link" href="member.php">
                        <div>
                            <strong>Members</strong>
                            <small>Review borrower records.</small>
                        </div>
                        <i class="fa fa-arrow-right"></i>
                    </a>
                    <a class="dash-link" href="report.php">
                        <div>
                            <strong>Reports</strong>
                            <small>Open printable transaction reports.</small>
                        </div>
                        <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 col-sm-12 col-xs-12">
            <div class="dash-panel">
                <div class="dash-panel-head">
                    <h3>Member Distribution</h3>
                    <span>Borrower types in the system</span>
                </div>
                <div class="dash-chart">
                    <canvas id="memberTypesChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-sm-12 col-xs-12">
            <div class="dash-panel">
                <div class="dash-panel-head">
                    <h3>Recent Activity</h3>
                    <span>Latest circulation updates</span>
                </div>
                <ul class="dash-activity">
                    <?php if (mysqli_num_rows($recent_activity_query) > 0): ?>
                        <?php while ($activity = mysqli_fetch_assoc($recent_activity_query)): ?>
                            <?php
                            $member_name = trim(($activity['firstname'] ?: '') . ' ' . ($activity['lastname'] ?: ''));
                            $book_title = $activity['book_title'] ? $activity['book_title'] : 'Unknown book';
                            $action_name = $activity['detail_action'] ? $activity['detail_action'] : 'Transaction';
                            ?>
                            <li>
                                <strong><?php echo htmlspecialchars($action_name); ?></strong>
                                <p><?php echo htmlspecialchars($member_name !== '' ? $member_name : 'Unknown member'); ?> with <?php echo htmlspecialchars($book_title); ?></p>
                                <p>Handled by <?php echo htmlspecialchars($activity['admin_name']); ?></p>
                                <span><?php echo date("M d, Y h:i a", strtotime($activity['date_transaction'])); ?></span>
                            </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li>
                            <strong>No recent activity</strong>
                            <p>Transactions will appear here once borrowing or returning starts.</p>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const categoryCanvas = document.getElementById("booksByCategoryChart");
    const memberCanvas = document.getElementById("memberTypesChart");

    if (categoryCanvas) {
        new Chart(categoryCanvas.getContext("2d"), {
            type: "bar",
            data: {
                labels: <?php echo json_encode($category_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($category_data); ?>,
                    backgroundColor: ["#1f6f8b", "#4f8a8b", "#f4a261", "#e76f51", "#7b6d8d", "#2a9d8f"],
                    borderRadius: 10,
                    borderSkipped: false
                }]
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: "#617180" }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            color: "#617180"
                        },
                        grid: {
                            color: "rgba(24, 59, 86, 0.08)"
                        }
                    }
                }
            }
        });
    }

    if (memberCanvas) {
        new Chart(memberCanvas.getContext("2d"), {
            type: "doughnut",
            data: {
                labels: <?php echo json_encode($member_type_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($member_type_data); ?>,
                    backgroundColor: ["#1f6f8b", "#4f8a8b", "#f4a261", "#e76f51", "#7b6d8d"],
                    borderWidth: 0
                }]
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                cutout: "62%",
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: {
                            boxWidth: 12,
                            color: "#617180",
                            padding: 16
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php include('footer.php'); ?>  */
