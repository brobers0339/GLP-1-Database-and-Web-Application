
<?php
require_once "includes/auth.php";
require_once "includes/disclaimers.php";

$display_name = !empty($_SESSION["display_name"])
    ? $_SESSION["display_name"]
    : "User";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drug Database - Home</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <h1>Drug Database</h1>
    <p>Welcome, <?= htmlspecialchars($display_name) ?>!</p>
    <a href="account.php">My Account</a>
    <a href="logout.php">Log Out</a>
</header>

<main>
    <?php render_medical_disclaimer(); ?>

    <h2>Application Dashboard</h2>
    <p>Select an option below to explore the drug database.</p>

    <section>
        <h3>Drug Information</h3>
        <p>Search for drugs and view their details.</p>
        <a href="drugs/search.php">Search Drugs</a>
    </section>

    <section>
        <h3>Saved Drugs</h3>
        <p>View drugs saved to your account.</p>
        <a href="drugs/saved_drugs.php">View Saved Drugs</a>
    </section>

    <section>
        <h3>Clinical Trials</h3>
        <p>Explore clinical trial information.</p>
        <a href="clinical_trials/index.php">View Clinical Trials</a>
    </section>

    <section>
        <h3>Adverse Events</h3>
        <p>Explore adverse event reports and reactions.</p>
        <a href="adverse_events/index.php">View Adverse Events</a>
    </section>
</main>

</body>
</html>

