<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Success - Gym Attendance</title>
    <link rel="stylesheet" href="assets/scan.css">
</head>
<body class="scan-body">
    <div class="scan-container">
        <div class="scan-card">
            <h2 class="scan-heading">Success</h2>

            <div class="scan-message success" style="margin-bottom: 32px;">
                <p><?php 
                    if (isset($_GET['name'])) {
                        echo "Welcome, " . htmlspecialchars(urldecode($_GET['name'])) . "! Check-in successful.";
                    } else {
                        echo "Check-in successful!";
                    }
                ?></p>
            </div>

            <a href="scan.php" style="display: block; text-align: center; color: #00ffc8; text-decoration: none; font-weight: 600; padding: 12px; margin-top: 24px; border-top: 1px solid rgba(148, 163, 184, 0.15);">
                ← Back to Check-In
            </a>
        </div>
    </div>
</body>
</html>