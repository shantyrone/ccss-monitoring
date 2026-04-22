<?php
include 'connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$trainee_id = $_POST['trainee_id'] ?? '';
$student_number = $_POST['student_number'] ?? '';

function formatName($name)
{
    return mb_convert_case(mb_strtolower(trim($name), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}

$lastname  = formatName($_POST['lastname'] ?? '');
$firstname = formatName($_POST['firstname'] ?? '');
$batch = strtoupper($_POST['batch'] ?? '');
$time_in = $_POST['time_in'] ?? '07:30:00';
$time_out = $_POST['time_out'] ?? '17:00:00';
$lunch_start = $_POST['lunch_start'] ?? '12:00:00';
$lunch_end = $_POST['lunch_end'] ?? '13:00:00';
$allow_overtime = isset($_POST['allow_overtime']) ? 1 : 0;

if (empty($trainee_id) || empty($student_number) || empty($lastname) || empty($firstname)) {
    echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
    exit;
}

$upload_dir = '../images/profile/';
$allowed_types = ['jpg', 'jpeg', 'png'];
$profile_path = '';

// Get existing profile path
$stmt = $con->prepare("SELECT profile FROM trainee WHERE trainee_id = ?");
$stmt->bind_param("s", $trainee_id);
$stmt->execute();
$stmt->bind_result($existing_profile);
$stmt->fetch();
$stmt->close();

// Check if user wants to remove profile picture
if (isset($_POST['remove_profile']) && $_POST['remove_profile'] == '1') {
    // Delete the current profile picture if it exists
    if (!empty($existing_profile)) {
        $old_file_path = '../' . $existing_profile;
        if (file_exists($old_file_path)) {
            unlink($old_file_path);
        }
    }
    $profile_path = 'images/default-profile.jpg'; // Set to default image
} 
// Handle cropped image upload
elseif (isset($_POST['cropped_image']) && !empty($_POST['cropped_image'])) {
    $cropped_image_data = $_POST['cropped_image'];
    
    // Validate base64 image
    if (strpos($cropped_image_data, 'data:image/') === 0) {
        // Delete old image if exists
        if (!empty($existing_profile) && $existing_profile !== 'images/default-profile.jpg') {
            $old_file_path = '../' . $existing_profile;
            if (file_exists($old_file_path)) {
                unlink($old_file_path);
            }
        }
        
        // Extract image data
        list($type, $data) = explode(';', $cropped_image_data);
        list(, $data) = explode(',', $data);
        $data = base64_decode($data);
        
        // Determine file extension
        $extension = 'jpg';
        if (strpos($type, 'image/png') !== false) {
            $extension = 'png';
        } elseif (strpos($type, 'image/jpeg') !== false) {
            $extension = 'jpg';
        }
        
        // Generate unique filename
        $new_file_name = 'cropped_' . time() . '_' . $trainee_id . '.' . $extension;
        $destination = $upload_dir . $new_file_name;
        
        // Save the cropped image
        if (file_put_contents($destination, $data)) {
            $profile_path = 'images/profile/' . $new_file_name;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save cropped image']);
            exit;
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid cropped image data']);
        exit;
    }
} 
// Handle regular file upload
elseif (isset($_FILES['profile']) && $_FILES['profile']['error'] === 0) {
    $file_tmp = $_FILES['profile']['tmp_name'];
    $file_name = basename($_FILES['profile']['name']);
    $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if (in_array($file_type, $allowed_types)) {
        // Delete old image if exists
        if (!empty($existing_profile) && $existing_profile !== 'images/default-profile.jpg') {
            $old_file_path = '../' . $existing_profile;
            if (file_exists($old_file_path)) {
                unlink($old_file_path);
            }
        }

        $new_file_name = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $file_name);
        $destination = $upload_dir . $new_file_name;

        if (move_uploaded_file($file_tmp, $destination)) {
            $profile_path = 'images/profile/' . $new_file_name;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to upload profile picture']);
            exit;
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid file type. Only JPG, JPEG, and PNG allowed.']);
        exit;
    }
} else {
    // No new image and no removal: keep the old one
    $profile_path = $existing_profile;
}

// Update trainee data in the database
$stmt = $con->prepare("UPDATE trainee SET 
    student_number = ?, 
    lastname = ?, 
    firstname = ?, 
    batch = ?, 
    profile = ?,
    time_in = ?,
    time_out = ?,
    lunch_start = ?,
    lunch_end = ?,
    allow_overtime = ?
    WHERE trainee_id = ?");
$stmt->bind_param("sssssssssis", 
    $student_number, $lastname, $firstname, $batch, $profile_path,
    $time_in, $time_out, $lunch_start, $lunch_end, $allow_overtime, $trainee_id);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Trainee updated successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to update trainee: ' . $con->error]);
}

$stmt->close();
$con->close();