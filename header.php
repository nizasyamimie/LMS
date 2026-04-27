<?php
require('include/dbcon.php');
require('session.php');

// ── Load borrower functions + account, then run full overdue update ────────────
if (isset($_SESSION['role']) && $_SESSION['role'] === 'borrower') {
    require_once(__DIR__ . '/borrower/common.php');
    $borrower_account = borrower_get_account($con, (int) $_SESSION['user_id']);
    if (!$borrower_account) {
        session_unset();
        session_destroy();
        header('location: index.php');
        exit();
    }
    $borrower_name = borrower_full_name($borrower_account);
    update_overdue_status($con); // flips status + inserts/updates penalty rows
} else {
    // For librarian and other roles — only flip overdue status, no penalty logic
    mysqli_query($con,
        "UPDATE borrow_records
         SET status = 'overdue'
         WHERE status = 'approved' AND due_date < NOW()"
    );
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Library Management System</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        :root {
            --sidebar-width: 250px;
            --sidebar-bg: #1a2a3a;
            --sidebar-hover: rgba(255,255,255,0.07);
            --accent: #2f7f84;
            --topnav-height: 60px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f0f4f8;
            margin: 0;
        }

        /* ── SIDEBAR ─────────────────────────────────── */
        #sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        /* Logo / Brand */
        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 22px 20px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            text-decoration: none;
        }
        .sidebar-brand .brand-icon {
            width: 36px;
            height: 36px;
            background: var(--accent);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 15px;
            flex-shrink: 0;
        }
        .sidebar-brand span {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.3px;
        }

        /* Profile */
        .sidebar-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }
        .sidebar-profile img {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,0.15);
        }
        .sidebar-profile .profile-text small {
            display: block;
            color: rgba(255,255,255,0.45);
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .sidebar-profile .profile-text strong {
            color: #fff;
            font-size: 13px;
            font-weight: 600;
        }

        /* Nav sections */
        .sidebar-nav {
            flex: 1;
            padding: 14px 12px;
        }
        .nav-section-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: rgba(255,255,255,0.28);
            padding: 14px 8px 6px;
        }
        .nav-section-label:first-child {
            padding-top: 4px;
        }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 12px;
            border-radius: 8px;
            color: rgba(255,255,255,0.65);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 2px;
            transition: background 0.15s, color 0.15s;
        }
        .sidebar-nav a:hover {
            background: var(--sidebar-hover);
            color: #fff;
        }
        .sidebar-nav a.active {
            background: var(--accent);
            color: #fff;
        }
        .sidebar-nav a i {
            width: 18px;
            text-align: center;
            font-size: 13px;
            opacity: 0.85;
        }

        /* Logout at bottom */
        .sidebar-footer {
            padding: 14px 12px;
            border-top: 1px solid rgba(255,255,255,0.07);
        }
        .sidebar-footer a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 12px;
            border-radius: 8px;
            color: rgba(255,255,255,0.5);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            transition: background 0.15s, color 0.15s;
        }
        .sidebar-footer a:hover {
            background: rgba(255,80,80,0.12);
            color: #ff6b6b;
        }
        .sidebar-footer a i { width: 18px; text-align: center; font-size: 13px; }

        /* ── TOP NAV ─────────────────────────────────── */
        #top-nav {
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: var(--topnav-height);
            background: #fff;
            border-bottom: 1px solid #e3eaf0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            z-index: 999;
        }
        .top-nav-left { display: flex; align-items: center; gap: 14px; }
        .top-nav-right { display: flex; align-items: center; gap: 10px; }
        .top-nav-right .nav-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: #f0f4f8;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #5a7184;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.15s;
            text-decoration: none;
        }
        .top-nav-right .nav-icon-btn:hover { background: #e3eaf0; color: #183b56; }

        /* ── MAIN CONTENT ────────────────────────────── */
        #main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--topnav-height);
            padding: 24px;
            min-height: calc(100vh - var(--topnav-height));
        }

        /* ── PAGE TITLE (breadcrumb) ─────────────────── */
        .page-title { margin-bottom: 18px; }
        .page-title h3 {
            font-size: 20px;
            font-weight: 700;
            color: #183b56;
            margin: 0;
        }
        .page-title h3 small {
            font-size: 13px;
            font-weight: 400;
            color: #8b9dae;
            margin-right: 4px;
        }

        /* ── MOBILE TOGGLE ───────────────────────────── */
        #sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 20px;
            color: #183b56;
            cursor: pointer;
            padding: 0;
        }
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.4);
            z-index: 999;
        }

        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
            #sidebar.open ~ .sidebar-overlay { display: block; }
            #top-nav { left: 0; }
            #main-content { margin-left: 0; }
            #sidebar-toggle { display: block; }
        }
    </style>
</head>
<body>

<!-- ════════ SIDEBAR ════════ -->
<nav id="sidebar">
    <?php
        $role = $_SESSION['role'];

        if ($role === 'librarian') {
            include('librarian/sidebar_menu.php');
        } elseif ($role === 'borrower') {
            include('borrower/sidebar_menu.php');
        } else {
            include('sidebar_menu.php'); // fallback
        }
    ?>
</nav>
<div class="sidebar-overlay" onclick="document.getElementById('sidebar').classList.remove('open')"></div>

<!-- ════════ TOP NAV ════════ -->
<header id="top-nav">
    <div class="top-nav-left">
        <button id="sidebar-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">
            <i class="fa fa-bars"></i>
        </button>
        <span style="font-size:15px; font-weight:600; color:#183b56;">Library Management System</span>
    </div>
    <div class="top-nav-right">
        <?php if (file_exists(__DIR__ . '/top_nav.php')) include('top_nav.php'); ?>
        <a href="logout.php" class="nav-icon-btn" title="Logout"><i class="fa fa-sign-out-alt"></i></a>
    </div>
</header>

<!-- ════════ MAIN CONTENT ════════ -->
<main id="main-content">