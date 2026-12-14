
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/disclaimers.php";

$search = trim($_GET["search"] ?? "");
$drugs = [];

if ($search !== "") {

    $searchTerm = "%" . $search . "%";

    $stmt = $conn->prepare(
        "SELECT
            d.drug_id,
            d.generic_name,
            d.drug_class,
            d.fda_first_approval_date,

            (
                SELECT COUNT(DISTINCT td.nct_id)
                FROM TRIAL_DRUG AS td
                WHERE td.drug_id = d.drug_id
            ) AS clinical_trial_count

        FROM DRUG AS d

        WHERE d.generic_name LIKE ?
        OR d.drug_class LIKE ?

        ORDER BY d.generic_name ASC"
    );

    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $drugs[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Drugs - Drug Database</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <h1>Drug Database</h1>
    <p>Search for drug information</p>
    
    <a href="../index.php">Home</a> |
    <a href="../drugs/saved_drugs.php">Saved Drugs</a> |
    <a href="../clinical_trials/index.php">Clinical Trials</a> |
    <a href="../adverse_events/index.php">Adverse Events</a> |
    <a href="../logout.php">Log Out</a>
</header>

<main>
    <?php render_medical_disclaimer(); ?>


    <h2>Search Drugs</h2>

    <form method="GET" action="search.php">
        <label for="search">Enter a drug name or drug class:</label>
        <br><br>

        <input
            type="text"
            id="search"
            name="search"
            value="<?= htmlspecialchars($search) ?>"
            placeholder=""
            required
        >

        <button type="submit">Search</button>
    </form>

    <?php if ($search !== ""): ?>

        <h3>Search Results</h3>

        <?php if (count($drugs) > 0): ?>

            <p>
                Found <?= count($drugs) ?> matching result(s).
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
                    <?= htmlspecialchars($drug["fda_first_approval_date"] ?? "Not available") ?>
                </p>

                <p>
                    <strong>Associated Clinical Trials:</strong>
                    <?= (int)$drug['clinical_trial_count'] ?>
                </p>

                <a href="details.php?id=<?= urlencode((string)$drug['drug_id']) ?>&drug_name=<?= urlencode($drug['generic_name']) ?>">
                    View Details
                </a>
            </section>

        <?php endforeach; ?>


        <?php else: ?>

            <p>No matching drugs were found.</p>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
