<?php
include 'connection.php';
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['trainee_id']) || empty($_POST['trainee_id'])) {
        echo json_encode(["success" => false, "message" => "Trainee ID is required."]);
        exit;
    }

    $trainee_id = $_POST['trainee_id'];

    // Get profile path
    $stmt_select = $con->prepare("SELECT profile FROM trainee WHERE trainee_id = ?");
    $stmt_select->bind_param("s", $trainee_id);
    $stmt_select->execute();
    $stmt_select->bind_result($profile);
    $stmt_select->fetch();
    $stmt_select->close();

    if (!empty($profile)) {
        $profile_path = '../' . $profile;
        if (file_exists($profile_path)) {
            unlink($profile_path);
        }
    }

    // Delete related time_monitoring records
    $stmt_delete_time = $con->prepare("DELETE FROM time_monitoring WHERE trainee_id = ?");
    $stmt_delete_time->bind_param("s", $trainee_id);
    $stmt_delete_time->execute();
    $stmt_delete_time->close();

    // Delete trainee
    $stmt = $con->prepare("DELETE FROM trainee WHERE trainee_id = ?");
    $stmt->bind_param("s", $trainee_id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Trainee and all related records deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete trainee."]);
    }

    $stmt->close();
    $con->close();
}
?>
