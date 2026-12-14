
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/disclaimers.php";

$user_id = $_SESSION["user_id"];
$message = "";
$drugs = [];

// Remove a drug from the user's saved list.
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["remove_drug"])) {

    $drug_id = filter_input(
        INPUT_POST,
        "drug_id",
        FILTER_VALIDATE_INT
    );

    if ($drug_id && $drug_id > 0) {

        $stmt = $conn->prepare(
            "DELETE FROM user_saved_drug
             WHERE user_id = ? AND drug_id = ?"
        );

        $stmt->bind_param("ii", $user_id, $drug_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $stmt->close();

            header("Location: saved_drugs.php?removed=1");
            exit();
        }

        $stmt->close();
    }

    $message = "Unable to remove the selected drug.";
}

// Display confirmation after removal.
if (isset($_GET["removed"])) {
    $message = "Drug successfully removed from your saved list.";
}

// Retrieve the current user's saved drugs.
$stmt = $conn->prepare(
    "SELECT d.drug_id, d.generic_name, d.drug_class,
            d.fda_first_approval_date,
            usd.saved_at, usd.note
     FROM user_saved_drug AS usd
     INNER JOIN drug AS d
        ON usd.drug_id = d.drug_id
     WHERE usd.user_id = ?
     ORDER BY usd.saved_at DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $drugs[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saved Drugs - Drug Database</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <h1>Drug Database</h1>
    <p>My Saved Drugs</p>

    <a href="../index.php">Home</a> |
    <a href="../drugs/search.php">Search Drugs</a> |
    <a href="../clinical_trials/index.php">Clinical Trials</a> |
    <a href="../adverse_events/index.php">Adverse Events</a> |
    <a href="../logout.php">Log Out</a>
</header>

<main>
    <?php render_medical_disclaimer(); ?>


    <h2>Saved Drugs</h2>

    <?php if ($message !== ""): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if (count($drugs) > 0): ?>

        <p>
            Total saved drugs: <?= count($drugs) ?>
        </p>

        <?php foreach ($drugs as $drug): ?>

            <section>

                <h3>
                    <?= htmlspecialchars($drug["generic_name"]) ?>
                </h3>

                <p>
                    <strong>Drug Class:</strong>
                    <?= htmlspecialchars($drug["drug_class"] ?? "Not available") ?>
                </p>

                <p>
                    <strong>FDA First Approval:</strong>
                    <?= htmlspecialchars(
                        $drug["fda_first_approval_date"] ?? "Not available"
                    ) ?>
                </p>

                <p>
                    <strong>Date Saved:</strong>
                    <?= htmlspecialchars($drug["saved_at"] ?? "Not available") ?>
                </p>

                <p>
                    <strong>Personal Note:</strong>
                    <?= nl2br(htmlspecialchars(
                        $drug["note"] ?? "No note added."
                    )) ?>
                </p>

                <a href="details.php?id=<?= (int)$drug["drug_id"] ?>">
                    View Drug Details
                </a>

                <form method="POST" action="saved_drugs.php">

                    <input
                        type="hidden"
                        name="drug_id"
                        value="<?= (int)$drug["drug_id"] ?>"
                    >

                    <br>

                    <button type="submit" name="remove_drug">
                        Remove from Saved Drugs
                    </button>

                </form>

            </section>

        <?php endforeach; ?>

    <?php else: ?>

        <p>No saved drugs have been added yet.</p>

        <a href="search.php">Search for Drugs</a>

    <?php endif; ?>

</main>

</body>
</html>
