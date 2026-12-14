<?php
// Loads the logged-in user's saved profile (birth date, sex, weight).
function get_user_profile(mysqli $conn, int $user_id): array
{
    $profile = ["age" => null, "sex" => null, "sex_values" => [], "weight" => null];

    $stmt = $conn->prepare(
        "SELECT birth_date, sex, weight_kg FROM app_user WHERE user_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return $profile;
    }

    if (!empty($row["birth_date"])) {
        $profile["age"] = (new DateTime($row["birth_date"]))
            ->diff(new DateTime("today"))->y;
    }

    // Adverse event data may store sex as text or as FAERS codes (1/2).
    $map = [
        "male"   => ["Male", "M", "1"],
        "female" => ["Female", "F", "2"],
    ];
    $key = strtolower(trim($row["sex"] ?? ""));
    if (isset($map[$key])) {
        $profile["sex"] = ucfirst($key);
        $profile["sex_values"] = $map[$key];
    }

    if ($row["weight_kg"] !== null && (float)$row["weight_kg"] > 0) {
        $profile["weight"] = (float)$row["weight_kg"];
    }

    return $profile;
}
