<?php
include 'connection.php';
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['trainee_id']) || empty($_POST['trainee_id'])) {
        echo json_encode(["status" => "error", "message" => "Trainee ID is required."]);
        exit;
    }

    $trainee_ids = json_decode($_POST['trainee_id']);

    if (!is_array($trainee_ids) || empty($trainee_ids)) {
        echo json_encode(["status" => "error", "message" => "Invalid trainee IDs provided."]);
        exit;
    }

    $successCount = 0;
    $errors = [];

    foreach ($trainee_ids as $trainee_id) {
        // 1. Fetch the profile path for the trainee
        $stmt_select = $con->prepare("SELECT profile FROM trainee WHERE trainee_id = ?");
        $stmt_select->bind_param("s", $trainee_id);
        $stmt_select->execute();
        $stmt_select->bind_result($profile);
        $stmt_select->fetch();
        $stmt_select->close();

        // 2. Delete the profile file if it exists
        if (!empty($profile)) {
            $profile_path = '../' . $profile;
            if (file_exists($profile_path)) {
                unlink($profile_path);
            }
        }

        // 3. Delete related time_monitoring entries
        $stmt_delete_time = $con->prepare("DELETE FROM time_monitoring WHERE trainee_id = ?");
        $stmt_delete_time->bind_param("s", $trainee_id);
        $stmt_delete_time->execute();
        $stmt_delete_time->close();

        // 4. Delete the trainee record from the database
        $stmt = $con->prepare("DELETE FROM trainee WHERE trainee_id = ?");
        $stmt->bind_param("s", $trainee_id);

        if ($stmt->execute()) {
            $successCount++;
        } else {
            $errors[] = "Failed to delete trainee ID: $trainee_id";
        }

        $stmt->close();
    }

    if ($successCount > 0 && empty($errors)) {
        echo json_encode(["status" => "success", "message" => "Successfully deleted $successCount trainee(s) and related records."]);
    } else if (!empty($errors)) {
        echo json_encode(["status" => "partial", "message" => implode("\n", $errors), "successCount" => $successCount]);
    } else {
        echo json_encode(["status" => "error", "message" => "No trainees were deleted."]);
    }

    $con->close();
}
?>
