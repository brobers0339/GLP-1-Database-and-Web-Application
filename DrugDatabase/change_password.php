
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

$user_id = $_SESSION['user_id'];
$success_message = "";
$error_message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error_message = "Invalid form submission. Please try again.";

    } else {

        $current_password = $_POST['current_password'] ?? "";
        $new_password = $_POST['new_password'] ?? "";
        $confirm_password = $_POST['confirm_password'] ?? "";

        if (
            $current_password === "" ||
            $new_password === "" ||
            $confirm_password === ""
        ) {
            $error_message = "All password fields are required.";

        } elseif (strlen($new_password) < 8) {
            $error_message = "The new password must contain at least 8 characters.";

        } elseif ($new_password !== $confirm_password) {
            $error_message = "The new passwords do not match.";

        } else {

            $stmt = $conn->prepare(
                "SELECT password_hash
                 FROM APP_USER
                 WHERE user_id = ?"
            );

            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();

            if (!$user || !password_verify(
                $current_password,
                $user['password_hash']
            )) {
                $error_message = "The current password is incorrect.";

            } else {

                $new_password_hash = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "UPDATE APP_USER
                     SET password_hash = ?
                     WHERE user_id = ?"
                );

                $stmt->bind_param(
                    "si",
                    $new_password_hash,
                    $user_id
                );

                if ($stmt->execute()) {
                    $success_message = "Your password was changed successfully.";
                } else {
                    $error_message = "Unable to change your password.";
                }

                $stmt->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        .password-container {
            max-width: 500px;
            margin: 40px auto;
            padding: 25px;
        }

        .password-field {
            display: flex;
            flex-direction: column;
            margin-bottom: 20px;
        }

        .password-field label {
            margin-bottom: 7px;
            font-weight: bold;
        }

        .password-field input {
            width: 100%;
            box-sizing: border-box;
            padding: 11px;
        }

        .password-container button {
            padding: 11px 18px;
            border: none;
            border-radius: 5px;
            background-color: #287a48;
            color: white;
            cursor: pointer;
        }

        .password-message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .success-message {
            background: #e6f4ea;
            color: #176b35;
        }

        .error-message {
            background: #fde8e7;
            color: #a32118;
        }
    </style>
</head>

<body>

<div class="password-container">

    <h1>Change Password</h1>

    <p>Enter your current password and choose a new password.</p>

    <?php if ($success_message): ?>
        <div class="password-message success-message">
            <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="password-message error-message">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="change_password.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <div class="password-field">
            <label for="current_password">Current Password</label>
            <input
                type="password"
                id="current_password"
                name="current_password"
                autocomplete="current-password"
                required
            >
        </div>

        <div class="password-field">
            <label for="new_password">New Password</label>
            <input
                type="password"
                id="new_password"
                name="new_password"
                minlength="8"
                autocomplete="new-password"
                required
            >
        </div>

        <div class="password-field">
            <label for="confirm_password">Confirm New Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit">Update Password</button>

    </form>

    <p>
        <a href="account.php">Return to My Account</a>
    </p>

</div>

</body>
</html>
