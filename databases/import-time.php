<?php
require '../vendor/autoload.php'; // PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['import_file'])) {
    date_default_timezone_set('Asia/Manila');
    $file = $_FILES['import_file']['tmp_name'];
    $fileType = pathinfo($_FILES['import_file']['name'], PATHINFO_EXTENSION);

    include "connection.php";

    if (!$con) {
        echo json_encode([
            "success" => false,
            "message" => "Connection failed: " . mysqli_connect_error()
        ]);
        exit();
    }

    try {
        if (in_array($fileType, ['xlsx', 'xls'])) {
            $spreadsheet = IOFactory::load($file);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            if (count($rows) < 2) {
                echo json_encode([
                    "success" => false,
                    "message" => "No data found in the file."
                ]);
                exit();
            }

            $errors = [];
            $successfulInserts = 0;

            foreach ($rows as $index => $row) {
                if ($index === 0) continue; // Skip header

                if (count($row) >= 5) {
                    $student_id = trim($row[0]);
                    $lastname = ucfirst(mb_strtolower(trim($row[1])));
                    $firstname = ucfirst(mb_strtolower(trim($row[2])));
                    $section = trim($row[3]);
                    $year_level = (int) filter_var($row[4], FILTER_SANITIZE_NUMBER_INT);
                    $created_at = date('Y-m-d');
                    $profile_path = 'images/profile/noImage.jpg';

                    // Skip if student_id already exists
                    $check_stmt = $con->prepare("SELECT student_id FROM students WHERE student_id = ?");
                    $check_stmt->bind_param("s", $student_id);
                    $check_stmt->execute();
                    $check_stmt->store_result();

                    if ($check_stmt->num_rows > 0) {
                        $errors[] = "Row " . ($index + 1) . ": Student ID {$student_id} already exists.";
                        $check_stmt->close();
                        continue;
                    }
                    $check_stmt->close();

                    // Insert into students table
                    $stmt = $con->prepare("
                        INSERT INTO students 
                        (student_id, lastname, firstname, section, year_level, updtime, profile)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("ssssiis", $student_id, $lastname, $firstname, $section, $year_level, $created_at, $profile_path);

                    if ($stmt->execute()) {
                        $successfulInserts++;
                    } else {
                        $errors[] = "Row " . ($index + 1) . ": DB insert error - " . $stmt->error;
                    }

                    $stmt->close();
                } else {
                    $errors[] = "Row " . ($index + 1) . ": Incorrect number of columns.";
                }
            }

            echo json_encode([
                "success" => true,
                "message" => "{$successfulInserts} students imported successfully.",
                "errors" => $errors
            ]);
            exit();
        } else {
            echo json_encode([
                "success" => false,
                "message" => "Invalid file type. Only XLSX or XLS files are allowed."
            ]);
            exit();
        }
    } catch (Exception $e) {
        echo json_encode([
            "success" => false,
            "message" => "Error: " . $e->getMessage()
        ]);
        exit();
    }

    $con->close();
} else {
    echo json_encode([
        "success" => false,
        "message" => "No file uploaded or invalid request."
    ]);
}
?>
