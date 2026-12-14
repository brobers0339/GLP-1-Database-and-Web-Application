
<?php
session_start();

require_once "config/database.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $display_name = trim($_POST["display_name"] ?? "");

    $birth_date = !empty($_POST["birth_date"])
        ? $_POST["birth_date"] : null;

    $sex = in_array($_POST["sex"] ?? "", ["Male", "Female", "Other"], true)
        ? $_POST["sex"] : null;

    $weight_kg = !empty($_POST["weight_kg"])
        ? $_POST["weight_kg"] : null;

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    }

    // Validate password
    elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    }

    elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }

    elseif ($weight_kg !== null &&
            (!is_numeric($weight_kg) || $weight_kg <= 0)) {
        $error = "Please enter a valid weight.";
    }

    else {

        // Check for an existing account
        $check = $conn->prepare(
            "SELECT user_id FROM app_user WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = "An account with this email already exists.";
        } else {

            // Securely hash the password
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert the new user
            $stmt = $conn->prepare(
                "INSERT INTO app_user
                (email, password_hash, display_name,
                 birth_date, sex, weight_kg)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $weight_value = $weight_kg !== null
                ? (string)$weight_kg : null;

            $stmt->bind_param(
                "ssssss",
                $email,
                $password_hash,
                $display_name,
                $birth_date,
                $sex,
                $weight_value
            );

            if ($stmt->execute()) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Account - Drug Database</title>
</head>

<body>

<h1>Create an Account</h1>

<?php if ($error): ?>
    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="POST" action="register.php">

    <label>Email Address:</label><br>
    <input type="email" name="email" required><br><br>

    <label>Password:</label><br>
    <input type="password" name="password"
           minlength="8" required><br><br>

    <label>Confirm Password:</label><br>
    <input type="password" name="confirm_password"
           minlength="8" required><br><br>

    <label>Display Name:</label><br>
    <input type="text" name="display_name"
           maxlength="100"><br><br>

    <label>Birth Date:</label><br>
    <input type="date" name="birth_date"><br><br>

    <label>Sex:</label><br>
    <select name="sex">
        <option value="">Prefer not to say</option>
        <option value="Male">Male</option>
        <option value="Female">Female</option>
        <option value="Other">Other</option>
    </select><br><br>

    <label>Weight (kg):</label><br>
    <input type="number" name="weight_kg"
           step="0.01" min="0.01"><br><br>

    <button type="submit">Create Account</button>

</form>

<p>
    Already have an account?
    <a href="login.php">Log In</a>
</p>

</body>
</html>
