
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$success_message = "";
$error_message = "";

// Retrieve registered account information.
$stmt = $conn->prepare(
    "SELECT email, display_name, birth_date, sex, weight_kg
     FROM APP_USER
     WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Account could not be found.");
}

// Process profile updates or account deletion.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error_message = "Invalid form submission. Please try again.";

    } elseif (isset($_POST['delete_account'])) {

        // Delete the user's saved drugs and account in one transaction.
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "DELETE FROM USER_SAVED_DRUG WHERE user_id = ?"
            );
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare(
                "DELETE FROM APP_USER WHERE user_id = ?"
            );
            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("The account could not be deleted.");
            }

            $stmt->close();
            $conn->commit();

            // End the user's session after successful deletion.
            $_SESSION = [];
            session_destroy();

            header("Location: register.php?deleted=1");
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $error_message = "Account deletion failed. Please contact the administrator if the problem continues.";
        }

    } elseif (isset($_POST['save_profile'])) {

        $display_name = trim($_POST['display_name'] ?? "");
        $birth_date = trim($_POST['birth_date'] ?? "");
        $sex = trim($_POST['sex'] ?? "");
        $weight = trim($_POST['weight_kg'] ?? "");

        if (strlen($display_name) > 100) {
            $error_message = "Display name must be 100 characters or fewer.";

        } elseif (!in_array(
            $sex,
            ["", "Male", "Female", "Other", "Prefer not to say"],
            true
        )) {
            $error_message = "Please select a valid option for sex.";

        } elseif (
            $weight !== "" &&
            (!is_numeric($weight) || (float)$weight <= 0)
        ) {
            $error_message = "Please enter a valid weight.";

        } elseif (
            $birth_date !== "" &&
            (
                !DateTime::createFromFormat('Y-m-d', $birth_date) ||
                DateTime::createFromFormat('Y-m-d', $birth_date)->format('Y-m-d') !== $birth_date
            )
        ) {
            $error_message = "Please enter a valid birth date.";

        } else {

            $birth_date_value = $birth_date === "" ? null : $birth_date;
            $sex_value = $sex === "" ? null : $sex;
            $weight_value = $weight === "" ? null : (float)$weight;

            $stmt = $conn->prepare(
                "UPDATE APP_USER
                 SET display_name = ?,
                     birth_date = ?,
                     sex = ?,
                     weight_kg = ?
                 WHERE user_id = ?"
            );

            $stmt->bind_param(
                "sssdi",
                $display_name,
                $birth_date_value,
                $sex_value,
                $weight_value,
                $user_id
            );

            if ($stmt->execute()) {
                $success_message = "Personal information updated successfully.";
                $_SESSION['display_name'] = $display_name;
            } else {
                $error_message = "Unable to update personal information.";
            }

            $stmt->close();
        }

        // Refresh the displayed information.
        $stmt = $conn->prepare(
            "SELECT email, display_name, birth_date, sex, weight_kg
             FROM APP_USER
             WHERE user_id = ?"
        );
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        .account-container {
            max-width: 650px;
            margin: 35px auto;
            padding: 25px;
        }

        .account-field {
            display: flex;
            flex-direction: column;
            margin-bottom: 20px;
        }

        .account-field label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .account-field input,
        .account-field select {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 11px;
        }

        .account-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 25px;
        }

        .account-actions a,
        .account-actions button {
            padding: 11px 18px;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
        }

        .delete-button {
            background-color: #b42318;
            color: white;
        }

        .password-button {
            background-color: #315b85;
            color: white;
        }

        .save-button {
            background-color: #287a48;
            color: white;
        }

        .account-message {
            margin: 15px 0;
            padding: 12px;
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

        .account-section {
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }
    </style>
</head>

<body>

<div class="account-container">

    <h1>My Account</h1>
    <p>View and manage registered account information.</p>

    <?php if ($success_message): ?>
        <div class="account-message success-message">
            <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="account-message error-message">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <p>
        <a href="index.php">Return to Homepage</a>
    </p>

    <form method="POST" action="account.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <h2>Personal Information</h2>

        <div class="account-field">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                value="<?= htmlspecialchars($user['email']) ?>"
                readonly
            >
        </div>

        <div class="account-field">
            <label for="display_name">Display Name</label>
            <input
                type="text"
                id="display_name"
                name="display_name"
                maxlength="100"
                value="<?= htmlspecialchars($user['display_name'] ?? '') ?>"
            >
        </div>

        <div class="account-field">
            <label for="birth_date">Birth Date</label>
            <input
                type="date"
                id="birth_date"
                name="birth_date"
                value="<?= htmlspecialchars($user['birth_date'] ?? '') ?>"
            >
        </div>

        <div class="account-field">
            <label for="sex">Sex</label>
            <select id="sex" name="sex">
                <option value="">Select an option</option>

                <?php
                $sex_options = [
                    "Male",
                    "Female",
                    "Other",
                    "Prefer not to say"
                ];

                foreach ($sex_options as $option):
                ?>
                    <option
                        value="<?= htmlspecialchars($option) ?>"
                        <?= ($user['sex'] === $option) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($option) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="account-field">
            <label for="weight_kg">Weight (kg)</label>
            <input
                type="number"
                id="weight_kg"
                name="weight_kg"
                step="0.1"
                min="0.1"
                value="<?= htmlspecialchars(
                    $user['weight_kg'] === null
                        ? ''
                        : (string)$user['weight_kg']
                ) ?>"
            >
        </div>

        <button
            type="submit"
            name="save_profile"
            class="save-button"
        >
            Save Personal Information
        </button>

    </form>

    <div class="account-section">

        <h2>Account Security</h2>

        <p>Update the password associated with this account.</p>

        <div class="account-actions">

            <a href="change_password.php" class="password-button">
                Change Password
            </a>

        </div>

    </div>

    <div class="account-section">

        <h2>Delete Account</h2>

        <p>
            Permanently delete this account and its saved drug records.
            This action cannot be undone.
        </p>

        <form
            method="POST"
            action="account.php"
            onsubmit="return confirm('Are you sure you want to permanently delete your account? This action cannot be undone.');"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <button
                type="submit"
                name="delete_account"
                value="1"
                class="delete-button"
            >
                Delete Account
            </button>

        </form>

    </div>


</div>

</body>
</html>
