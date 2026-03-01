<?php
require "includes/db.php";

$phone = $_GET["phone"] ?? "";
$phone_readonly = !empty($phone);

if ($_SERVER["REQUEST_METHOD"] == 'POST') {
    $name = trim($_POST["name"]);
    $phone = trim($_POST["phone"]);

    // Check if phone already exists
    $stmt = $pdo->prepare("SELECT id, name FROM members WHERE phone = ?");
    $stmt->execute([$phone]);
    $existing_member = $stmt->fetch();

    if ($existing_member) {
        // Phone already registered - redirect to already checked
        header("Location: scan.php?already=1&name=".urlencode($existing_member["name"]));
        exit;
    }

    // Phone does not exist - insert new member
    $stmt = $pdo->prepare("INSERT INTO members (name, phone) VALUES (?, ?)");
    $stmt->execute([$name, $phone]);

    $memberId = $pdo->lastInsertId();

    // Insert attendance immediately
    $stmt = $pdo->prepare("INSERT INTO attendance (member_id, created_at) VALUES (?, NOW())");
    $stmt->execute([$memberId]);

    // Redirect to success page
    header("Location: success.php?name=".urlencode($name));
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Member</title>
    <link rel="stylesheet" href="assets/register.css">
</head>
<body class="reg-body">
    <div class="reg-container">
        <div class="reg-card">
            <h2 class="reg-heading">New Member Registration</h2>

            <form class="reg-form" action="" method="post">
                <div class="reg-form-group">
                    <label for="name" class="reg-label">Full Name</label>
                    <input class="reg-input" type="text" name="name" id="name" placeholder="Enter your full name" required>
                </div>

                <div class="reg-form-group">
                    <label for="phone" class="reg-label">Phone Number</label>
                    <input class="reg-input" type="tel" name="phone" id="phone" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="<?= htmlspecialchars($phone) ?>" placeholder="Enter your phone number" <?= $phone_readonly ? 'readonly' : '' ?> required>
                </div>

                <button type="submit" class="reg-button">Register</button>
            </form>

            <div class="reg-footer">
                Already registered? <a href="scan.php" class="reg-footer-link">Check In</a>
            </div>
        </div>
    </div>
</body>
</html>