
<?php
session_start();

require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {
        $error = "Please enter both your email and password.";
    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, email, password_hash, display_name
             FROM app_user
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password_hash"])) {

                // Create a new session ID after successful login.
                session_regenerate_id(true);

                // Store the logged-in user's information.
                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["display_name"] = $user["display_name"];

                // Send the user to the application home page.
                header("Location: index.php");
                exit();

            } else {
                $error = "Invalid email or password.";
            }

        } else {
            $error = "Invalid email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Drug Database</title>
</head>
<body>

<h1>Drug Database Login</h1>

<?php if (isset($_GET["registered"])): ?>
    <p style="color:green;">
        Account created successfully. Please log in.
    </p>
<?php endif; ?>

<?php if ($error): ?>
    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="POST" action="login.php">

    <label>Email Address:</label><br>
    <input type="email" name="email" required>
    <br><br>

    <label>Password:</label><br>
    <input type="password" name="password" required>
    <br><br>

    <button type="submit">Log In</button>

</form>

<p>
    Don't have an account?
    <a href="register.php">Create an Account</a>
</p>


</body>
</html>

