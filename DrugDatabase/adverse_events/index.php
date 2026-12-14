
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/disclaimers.php";
require_once "../includes/user_profile.php";

$search = trim($_GET["search"] ?? "");
$match_profile = isset($_GET["match_profile"]);
$profile = get_user_profile($conn, (int)$_SESSION["user_id"]);
$reports = [];

$where = [];
$types = "";
$params = [];

if ($search !== "") {
    $t = "%" . $search . "%";
    $where[] = "(aer.report_id LIKE ?
        OR aer.country_code LIKE ?
        OR EXISTS (
            SELECT 1 FROM report_reaction AS rr
            WHERE rr.report_id = aer.report_id
              AND rr.reaction_term LIKE ?)
        OR EXISTS (
            SELECT 1 FROM report_brand AS rb
            INNER JOIN brand AS b ON rb.brand_id = b.brand_id
            WHERE rb.report_id = aer.report_id
              AND b.brand_name LIKE ?))";
    $types .= "ssss";
    array_push($params, $t, $t, $t, $t);
}

$profile_used = [];

if ($match_profile) {
    if ($profile["age"] !== null) {
        $where[] = "aer.patient_age_years BETWEEN ? AND ?";
        $types .= "ii";
        array_push($params, max(0, $profile["age"] - 10), $profile["age"] + 10);
        $profile_used[] = "age " . $profile["age"] . " (±10 years)";
    }
    if (count($profile["sex_values"]) > 0) {
        $marks = implode(",", array_fill(0, count($profile["sex_values"]), "?"));
        $where[] = "aer.patient_sex IN ($marks)";
        $types .= str_repeat("s", count($profile["sex_values"]));
        foreach ($profile["sex_values"] as $v) { $params[] = $v; }
        $profile_used[] = "sex: " . $profile["sex"];
    }
    if ($profile["weight"] !== null) {
        $where[] = "aer.patient_weight_kg BETWEEN ? AND ?";
        $types .= "dd";
        array_push($params, $profile["weight"] - 15, $profile["weight"] + 15);
        $profile_used[] = "weight " . $profile["weight"] . " kg (±15 kg)";
    }
}

if (count($where) > 0) {

    $stmt = $conn->prepare(
        "SELECT
            aer.report_id, aer.receive_date, aer.country_code,
            aer.is_serious, aer.is_death, aer.is_life_threatening,
            aer.is_hospitalization, aer.is_disabling,
            aer.patient_age_years, aer.patient_sex, aer.patient_weight_kg,
            (SELECT GROUP_CONCAT(DISTINCT rr.reaction_term
                    ORDER BY rr.reaction_term SEPARATOR ', ')
             FROM report_reaction AS rr
             WHERE rr.report_id = aer.report_id) AS reactions,
            (SELECT GROUP_CONCAT(DISTINCT b.brand_name
                    ORDER BY b.brand_name SEPARATOR ', ')
             FROM report_brand AS rb
             INNER JOIN brand AS b ON rb.brand_id = b.brand_id
             WHERE rb.report_id = aer.report_id) AS brands,
            (SELECT GROUP_CONCAT(DISTINCT d.generic_name
                    ORDER BY d.generic_name SEPARATOR ', ')
             FROM report_brand AS rb
             INNER JOIN brand AS b ON rb.brand_id = b.brand_id
             INNER JOIN drug AS d ON b.drug_id = d.drug_id
             WHERE rb.report_id = aer.report_id) AS associated_drugs
         FROM adverse_event_report AS aer
         WHERE " . implode(" AND ", $where) . "
         ORDER BY aer.receive_date DESC
         LIMIT 100"
    );

    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
    $stmt->close();
}
$has_query = count($where) > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adverse Event Reports - Drug Database</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<header>
    <h1>Drug Database</h1>
    <p>Adverse Event Reports</p>

    <a href="../index.php">Home</a> |
    <a href="../drugs/search.php">Search Drugs</a> |
    <a href="../drugs/saved_drugs.php">Saved Drugs</a> |
    <a href="../clinical_trials/index.php">Clinical Trials</a> |
    <a href="../logout.php">Log Out</a>
</header>

<main>

    <?php render_medical_disclaimer(); ?>
    <?php render_adverse_event_disclaimer(); ?>


    <h2>Search Adverse Event Reports</h2>

    <form method="GET" action="index.php">

        <label for="search">
            Search by report ID, reaction, brand, or country:
        </label>

        <br><br>

        <input
            type="text"
            id="search"
            name="search"
            value="<?= htmlspecialchars($search) ?>"
            placeholder="Enter a search term..."
        >

        <br><br>

        <label>
            <input type="checkbox" name="match_profile" value="1"
                   <?= $match_profile ? "checked" : "" ?>>
            Only show reports similar to my profile
            (age, sex, and weight from my account)
        </label>

        <br><br>

        <button type="submit">Search</button>

    </form>

    <?php if ($match_profile): ?>
        <p>
            <?php if (count($profile_used) > 0): ?>
                <em>Profile filters applied: <?= htmlspecialchars(implode("; ", $profile_used)) ?></em>
            <?php else: ?>
                <em>Your account has no age, sex, or weight saved, so no profile filters were applied.</em>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <?php if ($has_query): ?>

        <h3>Adverse Event Results</h3>

        <?php if (count($reports) > 0): ?>

            <p>
                Found <?= count($reports) ?> matching report(s).
            </p>

            <?php foreach ($reports as $report): ?>

                <section>

                    <h3>
                        Report ID:
                        <?= htmlspecialchars($report["report_id"]) ?>
                    </h3>

                    <p>
                        <strong>Receive Date:</strong>
                        <?= htmlspecialchars($report["receive_date"] ?? "Not available") ?>
                    </p>

                    <p>
                        <strong>Country Code:</strong>
                        <?= htmlspecialchars($report["country_code"] ?? "Not available") ?>
                    </p>

                    <h4>Seriousness Information</h4>

                    <p>
                        <strong>Serious:</strong>
                        <?= $report["is_serious"] ? "Yes" : "No" ?>
                    </p>

                    <p>
                        <strong>Death:</strong>
                        <?= $report["is_death"] ? "Yes" : "No" ?>
                    </p>

                    <p>
                        <strong>Life Threatening:</strong>
                        <?= $report["is_life_threatening"] ? "Yes" : "No" ?>
                    </p>

                    <p>
                        <strong>Hospitalization:</strong>
                        <?= $report["is_hospitalization"] ? "Yes" : "No" ?>
                    </p>

                    <p>
                        <strong>Disabling:</strong>
                        <?= $report["is_disabling"] ? "Yes" : "No" ?>
                    </p>

                    <h4>Patient Information</h4>

                    <p>
                        <strong>Age:</strong>
                        <?= htmlspecialchars(
                            $report["patient_age_years"] !== null
                                ? $report["patient_age_years"]
                                : "Not available"
                        ) ?>
                    </p>

                    <p>
                        <strong>Sex:</strong>
                        <?= htmlspecialchars($report["patient_sex"] ?? "Not available") ?>
                    </p>

                    <p>
                        <strong>Weight (kg):</strong>
                        <?= htmlspecialchars(
                            $report["patient_weight_kg"] !== null
                                ? $report["patient_weight_kg"]
                                : "Not available"
                        ) ?>
                    </p>

                    <h4>Reported Reactions</h4>

                    <p>
                        <?= htmlspecialchars(
                            $report["reactions"] ?? "No reactions recorded"
                        ) ?>
                    </p>

                    <h4>Associated Brands</h4>

                    <p>
                        <?= htmlspecialchars(
                            $report["brands"] ?? "No associated brands"
                        ) ?>
                    </p>

                    <h4>Associated Drugs</h4>

                    <p>
                        <?= htmlspecialchars(
                            $report["associated_drugs"] ?? "No associated drugs"
                        ) ?>
                    </p>

                </section>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No matching adverse event reports were found.</p>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
