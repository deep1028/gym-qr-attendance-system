<?php
require "includes/db.php";

$message = "";
$message_type = "";

if (isset($_GET['already']) && $_GET['already'] == '1' && isset($_GET['name'])) {
    $message = "You have already checked in today, " . htmlspecialchars(urldecode($_GET['name'])) . "!";
    $message_type = 'error';
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone = trim($_POST["phone"]);

    if (!empty($phone)) {
        //check if the member exists
        $stmt = $pdo->prepare("SELECT * FROM members WHERE phone = ?");
        $stmt->execute([$phone]);
        $member = $stmt->fetch();

        if ($member) {
            //check if the member has already checked in today
            $stmt = $pdo->prepare("
                SELECT id FROM attendance
                WHERE member_id = ?
                AND DATE(created_at) = CURDATE()
            ");
            $stmt->execute([$member["id"]]);

            if ($stmt->rowCount() > 0) {
                header("Location: scan.php?already=1&name=".urlencode($member["name"]));
                exit;
            } else {
                $stmt = $pdo->prepare("INSERT INTO attendance (member_id, created_at) VALUES (?, NOW())");
                $stmt->execute([$member["id"]]);

                header("Location: success.php?name=".urlencode($member["name"]));
                exit;
            }
        } else {
            //redirect to register with phone
            header("Location: register.php?phone=".urlencode($phone));
            exit;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Check-In</title>
    <link rel="stylesheet" href="assets/scan.css">
</head>
<body class="scan-body">
    <div class="scan-container">
        <div class="scan-card">
            <h2 class="scan-heading">Gym Check-In</h2>
            <p class="scan-subtitle">Enter your phone number</p>

            <?php if ($message): ?>
                <div id="messageBox" class="scan-message <?php echo htmlspecialchars($message_type); ?>">
                    <p><?php echo htmlspecialchars($message); ?></p>
                </div>
            <?php endif; ?>

            <form class="scan-form" method="POST" action="">
                <div class="scan-form-group">
                    <label for="phone" class="scan-label">Phone Number</label>
                    <input class="scan-input" type="tel" name="phone" id="phone" inputmode="numeric" placeholder="Enter your phone number" required autofocus>
                </div>

                <button type="submit" class="scan-button">Continue</button>
            </form>

            <div class="scan-footer">
                New member? <a href="register.php" class="scan-footer-link">Register Now</a>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var msg = document.querySelector('.scan-message');
        if (!msg) return;
        
        setTimeout(function () {
            msg.classList.add('fade-out');
            window.history.replaceState(null, '', 'scan.php');
        }, 3000);
    });
    </script>
</body>
</html>