<?php
if ($_SERVER['REQUEST_METHOD'] === "POST") {
    include "connection.php";
    date_default_timezone_set('Asia/Manila');

    function formatName($name)
    {
        return mb_convert_case(mb_strtolower(trim($name), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    $lastname  = formatName($_POST['lastname'] ?? '');
    $firstname = formatName($_POST['firstname'] ?? '');
    $batch = strtoupper($_POST['batch'] ?? '');
    $trainee_id = $_POST['trainee_id'];
    $student_number = $_POST['student_number'];
    $created_at = date('Y-m-d H:i:s');
    $time_in = $_POST['time_in'] ?? '07:30:00';
    $time_out = $_POST['time_out'] ?? '17:00:00';
    $lunch_start = $_POST['lunch_start'] ?? '12:00:00';
    $lunch_end = $_POST['lunch_end'] ?? '13:00:00';
    $allow_overtime = isset($_POST['allow_overtime']) ? 1 : 0;

    $set_hours = $_POST['set_hours'] ?? 0;
    $set_hours = number_format($set_hours, 2, '.', '');

    $upload_dir = '../images/profile/';
    $allowed_types = ['jpg', 'jpeg', 'png'];
    $profile_path = '';

    // Check if directory exists, create if not
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Priority: 1. Use cropped image, 2. Use uploaded file
    if (!empty($_POST['cropped_image'])) {
        // Handle cropped image (base64)
        $croppedImage = $_POST['cropped_image'];
        
        // Extract base64 data
        $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $croppedImage));
        
        if ($imageData !== false) {
            // Generate unique filename
            $new_file_name = time() . '_' . uniqid() . '_cropped.jpg';
            $destination = $upload_dir . $new_file_name;
            
            // Save the cropped image
            if (file_put_contents($destination, $imageData)) {
                $profile_path = 'images/profile/' . $new_file_name;
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to save cropped image']);
                exit;
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid cropped image data']);
            exit;
        }
    } elseif (isset($_FILES['profile']) && $_FILES['profile']['error'] === 0) {
        // Handle regular file upload (fallback)
        $file_tmp = $_FILES['profile']['tmp_name'];
        $file_name = basename($_FILES['profile']['name']);
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($file_type, $allowed_types)) {
            // Validate file size (max 5MB)
            if ($_FILES['profile']['size'] > 5 * 1024 * 1024) {
                echo json_encode(['status' => 'error', 'message' => 'File size exceeds 5MB limit']);
                exit;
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
        // No image provided - use default or leave empty
        $profile_path = ''; // Or set a default image path
    }

    // Validate required fields
    if (empty($trainee_id) || empty($student_number) || empty($lastname) || empty($firstname)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields']);
        exit;
    }

    // Check for duplicate trainee_id or student_number
    $check_sql = "SELECT trainee_id, student_number FROM trainee WHERE trainee_id = ? OR student_number = ?";
    $check_stmt = mysqli_prepare($con, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "ss", $trainee_id, $student_number);
    mysqli_stmt_execute($check_stmt);
    $result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        if ($row['trainee_id'] == $trainee_id) {
            echo json_encode(['status' => 'error', 'message' => 'Trainee ID already exists']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Student number already exists']);
        }
        mysqli_stmt_close($check_stmt);
        mysqli_close($con);
        exit;
    }
    mysqli_stmt_close($check_stmt);

    // Insert into database
    $sql = "INSERT INTO trainee (trainee_id, student_number, lastname, firstname, batch, profile, set_hours, 
                            time_in, time_out, lunch_start, lunch_end, allow_overtime, created_at, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Evaluating')";

    $stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "ssssssdssssis", 
    $trainee_id, $student_number, $lastname, $firstname, $batch, $profile_path, $set_hours,
    $time_in, $time_out, $lunch_start, $lunch_end, $allow_overtime, $created_at);

    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['status' => 'success', 'message' => 'Trainee added successfully']);
    } else {
        $error_message = mysqli_error($con);
        // Check for duplicate entry error
        if (strpos($error_message, 'Duplicate entry') !== false) {
            echo json_encode(['status' => 'error', 'message' => 'Duplicate entry. Trainee ID or Student Number already exists.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $error_message]);
        }
    }

    mysqli_stmt_close($stmt);
    mysqli_close($con);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}