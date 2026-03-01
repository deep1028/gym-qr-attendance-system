<?php
session_start();
require "includes/db.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username =?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin) {
        if (password_verify($password, $admin["password_hash"])) {
            $_SESSION['admin_id'] = $admin["id"];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid password";
        }
    } else {
        $error = "User not found";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="assets/admin_login.css">
</head>
<body class="admin-body">
    <div class="admin-container">
        <div class="admin-card">
            <h2 class="admin-heading">Admin Login</h2>
            <p class="admin-subtitle">Admin Access Only</p>

            <?php if ($error): ?>
                <div class="admin-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form class="admin-form" method="POST" action="">
                <div class="admin-form-group">
                    <label for="username" class="admin-label">Username</label>
                    <input class="admin-input" type="text" id="username" name="username" placeholder="Enter admin username" required>
                </div>

                <div class="admin-form-group">
                    <label for="password" class="admin-label">Password</label>
                    <input class="admin-input" type="password" id="password" name="password" placeholder="Enter password" required>
                </div>

                <button type="submit" class="admin-button">Login</button>
            </form>
        </div>
    </div>
</body>
</html>