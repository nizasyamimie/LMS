<?php
// --- PHP REGISTER LOGIC ---
include('include/dbcon.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {

    $firstname    = trim($_POST['firstname']);
    $lastname     = trim($_POST['lastname']);
    $email        = trim($_POST['email']);
    $phone        = trim($_POST['phone']);
    $password     = $_POST['password'];
    $confirm_pw   = $_POST['confirm_password'];

    // Basic validation
    if (empty($firstname) || empty($lastname) || empty($password)) {
        $error_message = "Please fill in all required fields.";
    } elseif ($password !== $confirm_pw) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // Check if email already exists
        $check_stmt = mysqli_prepare($con, "SELECT user_id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error_message = "That email is already registered. Please use another.";
        } else {
            // Insert new borrower account
            // NOTE: This project uses plaintext passwords. In production, use password_hash().
            $insert_stmt = mysqli_prepare($con,
                "INSERT INTO users (firstname, lastname, email, phone, password, role)
                 VALUES (?, ?, ?, ?, ?, 'borrower')"
            );
            mysqli_stmt_bind_param($insert_stmt, "sssss",
                $firstname, $lastname, $email, $phone, $password
            );

            if (mysqli_stmt_execute($insert_stmt)) {
                $success_message = "Account created successfully! You can now sign in.";
            } else {
                $error_message = "Registration failed. Please try again.";
            }
            mysqli_stmt_close($insert_stmt);
        }
        mysqli_stmt_close($check_stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System - Register</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="fonts/css/font-awesome.min.css" rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Lato:wght@400;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --dark-wood: #4A3728;
            --classic-green: #5A8B5A;
            --parchment-text: #F0EAD6;
            --cream-bg: #FDFBF5;
            --dark-text: #4B4B4B;
        }

        html, body {
            height: 100%;
            margin: 0;
            font-family: 'Lato', sans-serif;
        }

        body {
            background-image: url('images/background.jpg');
            background-position: center center;
            background-repeat: no-repeat;
            background-size: cover;
            background-color: var(--cream-bg);
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: 1;
        }

        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 2;
            padding: 30px 50px;
        }

        .register-card {
            width: 100%;
            max-width: 500px;
            background-color: rgba(255, 255, 255, 0.95);
            padding: 40px 20px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .register-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .register-header .icon {
            font-size: 48px;
            color: var(--classic-green);
        }

        .register-header h2 {
            font-family: 'Merriweather', serif;
            color: var(--dark-text);
            margin-top: 12px;
            font-weight: 700;
            font-size: 22px;
        }

        .register-header p {
            color: #888;
            font-size: 14px;
            margin-bottom: 0;
        }

        .section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #aaa;
            margin: 18px 0 10px;
        }

        .form-control {
            height: 44px;
            border-radius: 25px !important;
            padding-left: 48px;
            border: 1px solid #ddd;
            font-size: 13px;
        }

        .form-control:focus {
            border-color: var(--classic-green);
            box-shadow: 0 0 0 3px rgba(90, 139, 90, 0.15);
        }

        .input-group-addon {
            position: absolute;
            left: 1px;
            top: 1px;
            bottom: 1px;
            width: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            color: #bbb;
            font-size: 15px;
            z-index: 10;
        }

        .input-group {
            position: relative;
        }

        /* Remove default Bootstrap row gutters slightly for tighter pairing */
        .form-row-pair {
            margin-left: -6px;
            margin-right: -6px;
        }

        .form-row-pair > [class*="col-"] {
            padding-left: 6px;
            padding-right: 6px;
        }
        .row .col-6 .form-control {
            border: 1px solid #ddd;
        }

        .row .col-6:last-child .form-control {
        border-right: 1px solid #ddd;
        border-left: 1px solid #ddd;    
    }

        /* Password strength bar */
        #strength-bar-wrap {
            height: 4px;
            background: #eee;
            border-radius: 2px;
            margin-top: 6px;
            overflow: hidden;
            display: none;
        }

        #strength-bar {
            height: 100%;
            width: 0;
            border-radius: 2px;
            transition: width 0.3s, background-color 0.3s;
        }

        #strength-label {
            font-size: 11px;
            margin-top: 3px;
            display: none;
        }

        #match-label {
            font-size: 11px;
            margin-top: 3px;
            display: none;
        }

        .btn-register {
            background-color: var(--classic-green);
            border-color: var(--classic-green);
            color: white;
            padding: 10px;
            border-radius: 25px;
            font-weight: bold;
            letter-spacing: 0.5px;
            transition: background-color 0.3s ease;
            width: 100%;
            margin-top: 5px;
        }

        .btn-register:hover {
            background-color: #4e7a4e;
            border-color: #4e7a4e;
            color: white;
        }

        .register-footer {
            text-align: center;
            margin-top: 18px;
        }

        .register-footer a {
            color: var(--dark-text);
            font-weight: bold;
            font-size: 14px;
        }

        .register-footer a:hover {
            color: var(--classic-green);
        }

        .alert {
            border-radius: 8px;
            font-size: 14px;
        }

        .login-footer-text {
            position: fixed;
            bottom: 10px;
            width: 100%;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-family: 'Georgia', serif;
            z-index: 2;
            font-size: 13px;
        }
    </style>
</head>
<body>

<div class="register-container">
    <div class="register-card">

        <div class="register-header">
            <i class="fa fa-user-plus icon"></i>
            <h2>Create Account</h2>
            <p>Register to access the Library Portal</p>
        </div>

        <!-- Alerts -->
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fa fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <i class="fa fa-check-circle"></i>
                <?php echo htmlspecialchars($success_message); ?>
                <br><a href="index.php" class="alert-link">Click here to Sign In</a>
            </div>
        <?php endif; ?>

        <?php if (empty($success_message)): ?>
        <form method="post" action="register.php">

            <p class="section-label">Personal Information</p>

            <!-- Row 1: First Name & Last Name -->
            <div class="row form-row-pair" style="margin-bottom: 10px;">
                <div class="col-6">
                    <div class="form-group input-group" style="margin-bottom:0;">
                        <span class="input-group-addon"><i class="fa fa-user"></i></span>
                        <input type="text" class="form-control" name="firstname"
                               placeholder="First Name *" required
                               value="<?php echo htmlspecialchars($_POST['firstname'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group input-group" style="margin-bottom:0 ">
                        <span class="input-group-addon"><i class="fa fa-user"></i></span>
                        <input type="text" class="form-control" name="lastname"
                               placeholder="Last Name *" required
                               value="<?php echo htmlspecialchars($_POST['lastname'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Row 2: Email & Phone -->
            <div class="row form-row-pair" style="margin-bottom: 10px;">
                <div class="col-6">
                    <div class="form-group input-group" style="margin-bottom: 0;">
                        <span class="input-group-addon"><i class="fa fa-envelope"></i></span>
                        <input type="email" class="form-control" name="email"
                               placeholder="Email Address"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group input-group" style="margin-bottom: 0;">
                        <span class="input-group-addon"><i class="fa fa-phone"></i></span>
                        <input type="tel" class="form-control" name="phone"
                               placeholder="Phone Number"
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Row 3: Password & Confirm Password -->
            <div class="row form-row-pair" style="margin-bottom: 4px;">
                <div class="col-6">
                    <div class="form-group input-group" style="margin-bottom: 0;">
                        <span class="input-group-addon"><i class="fa fa-lock"></i></span>
                        <input type="password" class="form-control" name="password"
                               id="password" placeholder="Password *" required>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group input-group" style="margin-bottom: 0;">
                        <span class="input-group-addon"><i class="fa fa-lock"></i></span>
                        <input type="password" class="form-control" name="confirm_password"
                               id="confirm_password" placeholder="Confirm Password *" required>
                    </div>
                </div>
            </div>

            <!-- Strength & Match indicators -->
            <div class="row form-row-pair" style="margin-bottom: 10px;">
                <div class="col-xs-6">
                    <div id="strength-bar-wrap"><div id="strength-bar"></div></div>
                    <small id="strength-label" class="text-muted"></small>
                </div>
                <div class="col-xs-6">
                    <small id="match-label"></small>
                </div>
            </div>

            <!-- Submit -->
            <div class="form-group" style="margin-top: 10px;">
                <button class="btn btn-register" type="submit" name="register">
                    <i class="fa fa-check"></i> CREATE ACCOUNT
                </button>
            </div>

        </form>
        <?php endif; ?>

        <div class="register-footer">
            <a href="index.php"><i class="fa fa-arrow-left"></i> Back to Sign In</a>
        </div>

    </div>
</div>

<div class="login-footer-text">
    <p>© <?php echo date('Y'); ?> Library Management System</p>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script>
    // --- Password strength indicator ---
    const pwField    = document.getElementById('password');
    const bar        = document.getElementById('strength-bar');
    const barWrap    = document.getElementById('strength-bar-wrap');
    const label      = document.getElementById('strength-label');
    const cfmField   = document.getElementById('confirm_password');
    const matchLabel = document.getElementById('match-label');

    pwField.addEventListener('input', function () {
        const val = this.value;
        barWrap.style.display = val.length ? 'block' : 'none';
        label.style.display   = val.length ? 'block' : 'none';

        let strength = 0;
        if (val.length >= 6)                         strength++;
        if (val.length >= 10)                        strength++;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) strength++;
        if (/[0-9]/.test(val))                       strength++;
        if (/[^A-Za-z0-9]/.test(val))               strength++;

        const colors = ['#e74c3c','#e67e22','#f1c40f','#2ecc71','#27ae60'];
        const labels = ['Very Weak','Weak','Fair','Strong','Very Strong'];
        const pct    = (strength / 5) * 100;

        bar.style.width           = pct + '%';
        bar.style.backgroundColor = colors[strength - 1] || '#eee';
        label.textContent         = strength ? 'Strength: ' + labels[strength - 1] : '';
        label.style.color         = colors[strength - 1] || '#aaa';

        checkMatch();
    });

    // --- Confirm password match check ---
    function checkMatch() {
        if (!cfmField.value) { matchLabel.style.display = 'none'; return; }
        matchLabel.style.display = 'block';
        if (pwField.value === cfmField.value) {
            matchLabel.textContent = '✓ Passwords match';
            matchLabel.style.color = '#27ae60';
        } else {
            matchLabel.textContent = '✗ Passwords do not match';
            matchLabel.style.color = '#e74c3c';
        }
    }

    cfmField.addEventListener('input', checkMatch);
    pwField.addEventListener('input', checkMatch);
</script>
</body>
</html>
