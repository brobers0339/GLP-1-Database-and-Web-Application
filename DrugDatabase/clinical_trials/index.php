
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/disclaimers.php";

$search = trim($_GET['search'] ?? $_POST['search'] ?? '');
$drug_id = isset($_GET['drug_id']) ? (int)$_GET['drug_id'] : 0;
$drug_name = trim($_GET['drug_name'] ?? '');

$trials = [];

// Pagination settings
$trialsPerPage = 100;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$offset = ($currentPage - 1) * $trialsPerPage;

$totalTrials = 0;
$totalPages = 0;

// Run the query if there is a search term OR a selected drug.
if ($search !== "" || $drug_id > 0) {

    $searchTerm = "%" . $search . "%";

    // First, count all trials matching the search and drug filter.
    $countStmt = $conn->prepare(
        "SELECT COUNT(*) AS total
        FROM clinical_trial AS ct
        WHERE
            (
                ct.brief_title LIKE ?
                OR ct.lead_sponsor LIKE ?
                OR ct.overall_status LIKE ?
                OR ct.phase LIKE ?
                OR EXISTS (
                    SELECT 1
                    FROM trial_condition AS tc
                    INNER JOIN `condition` AS c
                        ON tc.condition_id = c.condition_id
                    WHERE tc.nct_id = ct.nct_id
                    AND c.condition_name LIKE ?
                )
            )
            AND (
                ? = 0
                OR EXISTS (
                    SELECT 1
                    FROM trial_drug AS td
                    WHERE td.nct_id = ct.nct_id
                    AND td.drug_id = ?
                )
            )"
    );

    $countStmt->bind_param(
        "sssssii",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $drug_id,
        $drug_id
    );

    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $countRow = $countResult->fetch_assoc();

    $totalTrials = (int)$countRow['total'];
    $countStmt->close();

    // Calculate the number of pages.
    $totalPages = (int)ceil($totalTrials / $trialsPerPage);

    // Keep the requested page within the available range.
    if ($totalPages > 0) {
        $currentPage = min($currentPage, $totalPages);
    } else {
        $currentPage = 1;
    }

    $offset = ($currentPage - 1) * $trialsPerPage;

    // Retrieve only the trials for the current page.
    $stmt = $conn->prepare(
        "SELECT
            ct.nct_id,
            ct.brief_title,
            ct.overall_status,
            ct.phase,
            ct.study_type,
            ct.start_date,
            ct.completion_date,
            ct.enrollment,
            ct.lead_sponsor,

            (
                SELECT GROUP_CONCAT(
                    DISTINCT d.generic_name
                    ORDER BY d.generic_name
                    SEPARATOR ', '
                )
                FROM trial_drug AS td
                INNER JOIN drug AS d
                    ON td.drug_id = d.drug_id
                WHERE td.nct_id = ct.nct_id
            ) AS associated_drugs,

            (
                SELECT GROUP_CONCAT(
                    DISTINCT c.condition_name
                    ORDER BY c.condition_name
                    SEPARATOR ', '
                )
                FROM trial_condition AS tc
                INNER JOIN `condition` AS c
                    ON tc.condition_id = c.condition_id
                WHERE tc.nct_id = ct.nct_id
            ) AS trial_conditions

        FROM clinical_trial AS ct

        WHERE
            (
                ct.brief_title LIKE ?
                OR ct.lead_sponsor LIKE ?
                OR ct.overall_status LIKE ?
                OR ct.phase LIKE ?
                OR EXISTS (
                    SELECT 1
                    FROM trial_condition AS tc
                    INNER JOIN `condition` AS c
                        ON tc.condition_id = c.condition_id
                    WHERE tc.nct_id = ct.nct_id
                    AND c.condition_name LIKE ?
                )
            )
            AND (
                ? = 0
                OR EXISTS (
                    SELECT 1
                    FROM trial_drug AS td
                    WHERE td.nct_id = ct.nct_id
                    AND td.drug_id = ?
                )
            )

        ORDER BY ct.start_date DESC
        LIMIT ? OFFSET ?"
    );

    $stmt->bind_param(
        "sssssiiii",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $drug_id,
        $drug_id,
        $trialsPerPage,
        $offset
    );

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $trials[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinical Trials - Drug Database</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <h1>Drug Database</h1>
    <p>Clinical Trials</p>

    <a href="../index.php">Home</a> |
    <a href="../drugs/search.php">Search Drugs</a> |
    <a href="../drugs/saved_drugs.php">Saved Drugs</a> |
    <a href="../adverse_events/index.php">Adverse Events</a> |
    <a href="../logout.php">Log Out</a>
</header>

<main>

    <?php render_medical_disclaimer(); ?>

    <h2>Search Clinical Trials</h2>

    <?php if ($drug_id > 0 && $drug_name !== ""): ?>
        <p>
            <strong>Selected Drug:</strong>
            <?= htmlspecialchars($drug_name) ?>
        </p>
    <?php endif; ?>

    <form method="GET" action="index.php">

        <?php if ($drug_id > 0): ?>
            <input
                type="hidden"
                name="drug_id"
                value="<?= (int)$drug_id ?>"
            >

            <input
                type="hidden"
                name="drug_name"
                value="<?= htmlspecialchars($drug_name) ?>"
            >
        <?php endif; ?>

        <label for="search">
            Search by trial title, sponsor, status, phase, or condition:
        </label>

        <br><br>

        <input
            type="text"
            id="search"
            name="search"
            value="<?= htmlspecialchars($search) ?>"
            placeholder="Enter a search term..."
        >

        <button type="submit">Search</button>

        <?php if ($drug_id > 0): ?>
            <a href="index.php">
                <button type="button">Clear Drug Filter</button>
            </a>
        <?php endif; ?>

    </form>

    <?php if ($search !== "" || $drug_id > 0): ?>

        <h3>Clinical Trial Results</h3>

        <?php if (count($trials) > 0): ?>

            <p>
                Found <?= $totalTrials ?> matching trial(s).
            </p>

            <?php foreach ($trials as $trial): ?>

                <section>

                    <h3>
                        <?= htmlspecialchars($trial["brief_title"]) ?>
                    </h3>

                    <p>
                        <strong>Clinical Trial ID:</strong>
                        <?= htmlspecialchars($trial["nct_id"]) ?>
                    </p>

                    <p>
                        <strong>Overall Status:</strong>
                        <?= htmlspecialchars($trial["overall_status"] ?? "Not available") ?>
                    </p>

                    <p>
                        <strong>Phase:</strong>
                        <?= htmlspecialchars($trial["phase"] ?? "Not available") ?>
                    </p>

                    <p>
                        <strong>Study Type:</strong>
                        <?= htmlspecialchars($trial["study_type"] ?? "Not available") ?>
                    </p>

                    <p>
                        <strong>Start Date:</strong>
                        <?= htmlspecialchars($trial["start_date"] ?? "Not available") ?>
                    </p>

                    <p>
                        <strong>Completion Date:</strong>
                        <?= htmlspecialchars($trial["completion_date"] ?? "Not available") ?>
                    </p>

                    <p>
                        <strong>Enrollment:</strong>
                        <?= htmlspecialchars(
                            $trial["enrollment"] !== null
                                ? $trial["enrollment"]
                                : "Not available"
                        ) ?>
                    </p>

                    <p>
                        <strong>Lead Sponsor:</strong>
                        <?= htmlspecialchars($trial["lead_sponsor"] ?? "Not available") ?>
                    </p>

                    <p>
                        <strong>Conditions Studied:</strong>
                        <?= htmlspecialchars(
                            $trial["trial_conditions"] ?? "Not available"
                        ) ?>
                    </p>

                    <p>
                        <strong>Associated Drugs:</strong>
                        <?= htmlspecialchars(
                            $trial["associated_drugs"] ?? "No associated drugs"
                        ) ?>
                    </p>

                    <p>
                        <a
                            href="../drugs/search.php?search=<?= urlencode(
                                $trial["associated_drugs"] ?? ""
                            ) ?>"
                        >
                            Search Associated Drugs
                        </a>
                    </p>

                </section>

            <?php endforeach; ?>

            <?php if ($totalPages > 1): ?>

            <?php
            // Preserve the current search and selected drug when changing pages.
            $paginationParams = [];

            if ($search !== "") {
                $paginationParams['search'] = $search;
            }

            if ($drug_id > 0) {
                $paginationParams['drug_id'] = $drug_id;
                $paginationParams['drug_name'] = $drug_name;
            }
            ?>

            <div class="pagination">

                <?php if ($currentPage > 1): ?>
                    <a class="button"
                    href="?<?= htmlspecialchars(http_build_query(array_merge($paginationParams, ['page' => $currentPage - 1]))) ?>">
                        Previous
                    </a>
                <?php endif; ?>

                <span>
                    Page <?= $currentPage ?> of <?= $totalPages ?>
                </span>

                <?php if ($currentPage < $totalPages): ?>
                    <a class="button"
                    href="?<?= htmlspecialchars(http_build_query(array_merge($paginationParams, ['page' => $currentPage + 1]))) ?>">
                        Next
                    </a>
                <?php endif; ?>

            </div>

        <?php endif; ?>

        <?php else: ?>

            <p>No matching clinical trials were found.</p>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
