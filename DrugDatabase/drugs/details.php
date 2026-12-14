
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/disclaimers.php";

$drug = null;
$brands = [];
$conditions = [];
$clinical_trials = [];
$error = "";
$message = "";

$drug_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$drug_id || $drug_id <= 0) {
    $error = "Invalid drug selection.";
} else {

    // Retrieve the selected drug.
    $stmt = $conn->prepare(
        "SELECT drug_id, generic_name, drug_class,
                fda_first_approval_date, wiki_title,
                wiki_summary, image_url
         FROM drug
         WHERE drug_id = ?"
    );

    $stmt->bind_param("i", $drug_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $drug = $result->fetch_assoc();
    } else {
        $error = "The requested drug could not be found.";
    }

    $stmt->close();
}

// Process the Save Drug form.
if ($drug && $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["save_drug"])) {

    $note = trim($_POST["note"] ?? "");
    $user_id = $_SESSION["user_id"];

    $stmt = $conn->prepare(
        "INSERT INTO user_saved_drug
         (user_id, drug_id, saved_at, note)
         VALUES (?, ?, CURRENT_TIMESTAMP, ?)
         ON DUPLICATE KEY UPDATE note = VALUES(note)"
    );

    $stmt->bind_param("iis", $user_id, $drug_id, $note);

    if ($stmt->execute()) {
        header("Location: details.php?id=" . $drug_id . "&saved=1");
        exit();
    } else {
        $error = "Unable to save this drug. Please try again.";
    }

    $stmt->close();
}

// Display a confirmation after saving.
if (isset($_GET["saved"])) {
    $message = "Drug successfully saved to your list.";
}

// Check whether the current user has already saved this drug.
$is_saved = false;
$saved_note = "";

if ($drug) {
    $user_id = $_SESSION["user_id"];

    $stmt = $conn->prepare(
        "SELECT note
         FROM user_saved_drug
         WHERE user_id = ? AND drug_id = ?"
    );

    $stmt->bind_param("ii", $user_id, $drug_id);
    $stmt->execute();

    $saved_result = $stmt->get_result();

    if ($saved_result->num_rows === 1) {
        $is_saved = true;
        $saved_record = $saved_result->fetch_assoc();
        $saved_note = $saved_record["note"] ?? "";
    }

    $stmt->close();

    // Retrieve brands associated with this drug.
    $stmt = $conn->prepare(
        "SELECT brand_name, manufacturer_name
         FROM brand
         WHERE drug_id = ?
         ORDER BY brand_name"
    );

    $stmt->bind_param("i", $drug_id);
    $stmt->execute();

    $brand_result = $stmt->get_result();

    while ($row = $brand_result->fetch_assoc()) {
        $brands[] = $row;
    }

    $stmt->close();


    // Retrieve conditions associated with this drug.
    $stmt = $conn->prepare(
        "SELECT c.condition_id, c.condition_name
        FROM drug_indication AS di
        INNER JOIN `condition` AS c
            ON di.condition_id = c.condition_id
        WHERE di.drug_id = ?
        ORDER BY c.condition_name"
    );


    $stmt->bind_param("i", $drug_id);
    $stmt->execute();

    $condition_result = $stmt->get_result();

    while ($row = $condition_result->fetch_assoc()) {
        $conditions[] = $row;
    }

    $stmt->close();


    // Retrieve clinical trials associated with this drug.
    $stmt = $conn->prepare(
        "SELECT ct.nct_id, ct.brief_title, ct.overall_status,
                ct.phase, ct.study_type, ct.start_date,
                ct.completion_date, ct.enrollment, ct.lead_sponsor,
                (
                    SELECT GROUP_CONCAT(DISTINCT c2.condition_name
                           ORDER BY c2.condition_name SEPARATOR ', ')
                    FROM trial_condition AS tc
                    INNER JOIN `condition` AS c2
                        ON tc.condition_id = c2.condition_id
                    WHERE tc.nct_id = ct.nct_id
                ) AS trial_conditions
        FROM trial_drug AS td
        INNER JOIN clinical_trial AS ct
            ON td.nct_id = ct.nct_id
        WHERE td.drug_id = ?
        ORDER BY ct.start_date DESC"
    );

    $stmt->bind_param("i", $drug_id);
    $stmt->execute();

    $trial_result = $stmt->get_result();

    while ($row = $trial_result->fetch_assoc()) {
        $clinical_trials[] = $row;
    }

    $stmt->close();


}

// Validate the image URL.
$image_url = "";

if (!empty($drug["image_url"])) {
    $candidate_url = filter_var(
        $drug["image_url"],
        FILTER_VALIDATE_URL
    );

    if ($candidate_url) {
        $scheme = strtolower(
            parse_url($candidate_url, PHP_URL_SCHEME) ?? ""
        );

        if (in_array($scheme, ["http", "https"], true)) {
            $image_url = $candidate_url;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drug Details - Drug Database</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <h1>Drug Database</h1>
    <p>Drug Information</p>
    <a href="../index.php">Home</a> |
    <a href="search.php">Search Drugs</a> |
    <a href="saved_drugs.php">Saved Drugs</a> |
    <a href="../logout.php">Log Out</a>
</header>

<main>
    <?php render_medical_disclaimer(); ?>


    <a href="search.php">← Back to Drug Search</a>

    <?php if ($error !== ""): ?>

        <h2>Drug Information</h2>
        <p><?= htmlspecialchars($error) ?></p>

    <?php elseif ($drug): ?>

        <h2>
            <?= htmlspecialchars($drug["generic_name"]) ?>
        </h2>

        <?php if ($message !== ""): ?>
            <p style="color:green;">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <section>

            <?php if ($image_url !== ""): ?>
                <img
                    src="<?= htmlspecialchars($image_url) ?>"
                    alt="<?= htmlspecialchars($drug["generic_name"]) ?>"
                    style="max-width:250px; height:auto;"
                >
            <?php endif; ?>

            <p>
                <strong>Drug ID:</strong>
                <?= (int)$drug["drug_id"] ?>
            </p>

            <p>
                <strong>Generic Name:</strong>
                <?= htmlspecialchars($drug["generic_name"]) ?>
            </p>

            <p>
                <strong>Drug Class:</strong>
                <?= htmlspecialchars($drug["drug_class"] ?? "Not available") ?>
            </p>

            <p>
                <strong>FDA First Approval Date:</strong>
                <?= htmlspecialchars($drug["fda_first_approval_date"] ?? "Not available") ?>
            </p>

            <h3>Additional Information</h3>

            <p>
                <strong>Wikipedia Title:</strong>
                <?= htmlspecialchars($drug["wiki_title"] ?? "Not available") ?>
            </p>

            <p><strong>Summary:</strong></p>

            <p>
                <?= nl2br(htmlspecialchars(
                    $drug["wiki_summary"] ?? "No summary available."
                )) ?>
            </p>

        </section>

        <section>
            <h3>Brand Information</h3>

            <?php if (count($brands) > 0): ?>

                <?php foreach ($brands as $brand): ?>
                    <p>
                        <strong>Brand Name:</strong>
                        <?= htmlspecialchars($brand["brand_name"]) ?>
                        <br>

                        <strong>Manufacturer:</strong>
                        <?= htmlspecialchars(
                            $brand["manufacturer_name"] ?? "Not available"
                        ) ?>
                    </p>
                <?php endforeach; ?>

            <?php else: ?>

                <p>No associated brands were found.</p>

            <?php endif; ?>
        </section>


        <section>
            <h3>Drug Indications</h3>

            <?php if (count($conditions) > 0): ?>

                <ul>
                    <?php foreach ($conditions as $condition): ?>
                        <li>
                            <?= htmlspecialchars($condition["condition_name"]) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

            <?php else: ?>

                <p>No associated conditions were found.</p>

            <?php endif; ?>
        </section>

        
        <section>        

            <?php
            // Count clinical trials associated with this drug.
            $stmt = $conn->prepare(
                "SELECT COUNT(DISTINCT nct_id) AS trial_count
                FROM TRIAL_DRUG
                WHERE drug_id = ?"
            );

            $stmt->bind_param("i", $drug_id);
            $stmt->execute();

            $trial_result = $stmt->get_result();
            $trial_count = $trial_result->fetch_assoc()['trial_count'];

            $stmt->close();
            ?>

            
                <h3>Associated Clinical Trials</h3>

                <p>
                    This drug is associated with
                    <strong><?= (int)$trial_count ?></strong>
                    clinical trials.
                </p>

                <a
                    class="button"
                    href="../clinical_trials/index.php?drug_id=<?= urlencode((string)$drug_id) ?>&drug_name=<?= urlencode($drug['generic_name']) ?>"
                >
                    View Clinical Trials
                </a>


        </section>


        <section>
            <h3>Save This Drug</h3>

            <?php if ($is_saved): ?>

                <p>This drug is already in your saved drugs list.</p>

                <p>
                    <strong>Saved Note:</strong>
                    <?= htmlspecialchars(
                        $saved_note !== "" ? $saved_note : "No note added."
                    ) ?>
                </p>

                <p>
                    <a href="saved_drugs.php">View Saved Drugs</a>
                </p>

            <?php else: ?>

                <form method="POST"
                      action="details.php?id=<?= (int)$drug["drug_id"] ?>">

                    <label for="note">Optional Note:</label>
                    <br><br>

                    <textarea
                        id="note"
                        name="note"
                        rows="4"
                        placeholder="Add a personal note about this drug..."
                    ></textarea>

                    <br><br>

                    <button type="submit" name="save_drug">
                        Save Drug
                    </button>

                </form>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
