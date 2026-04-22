<?php
session_start();
include 'connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$trainee_id = $data['trainee_id'] ?? '';

if (empty($trainee_id)) {
    echo json_encode(['success' => false, 'error' => 'Trainee ID required']);
    exit;
}

// Get trainee's schedule
$schedule_sql = "SELECT time_in, time_out, lunch_start, lunch_end, allow_overtime FROM trainee WHERE student_number = ?";
$schedule_stmt = $con->prepare($schedule_sql);
$schedule_stmt->bind_param("s", $trainee_id);
$schedule_stmt->execute();
$schedule_result = $schedule_stmt->get_result();
$trainee_schedule = $schedule_result->fetch_assoc();
$schedule_stmt->close();

$allow_overtime = $trainee_schedule['allow_overtime'] ?? 0;

if ($action === 'time_in') {
    // Check if there's an active session
    $check_sql = "SELECT * FROM time_monitoring 
                  WHERE trainee_id = ? 
                  AND DATE(time_in) = CURDATE() 
                  AND (time_out = '0000-00-00 00:00:00' OR time_out IS NULL OR time_out = '')";
    $check_stmt = $con->prepare($check_sql);
    $check_stmt->bind_param("s", $trainee_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Already clocked in']);
        exit;
    }
    
    // Calculate late minutes
    $current_time = date('Y-m-d H:i:s');
    $late_minutes = 0;
    $is_late = 0;
    $status_at_time_in = 'On Time';
    
    if ($trainee_schedule && $trainee_schedule['time_in']) {
        $actual_time = new DateTime($current_time);
        $expected_time = new DateTime($current_time);
        $expected_parts = explode(':', $trainee_schedule['time_in']);
        $expected_time->setTime($expected_parts[0], $expected_parts[1] ?? 0, $expected_parts[2] ?? 0);
        
        $grace_minutes = 15;
        if ($actual_time > $expected_time) {
            $interval = $expected_time->diff($actual_time);
            $late_mins = ($interval->h * 60) + $interval->i;
            if ($late_mins > $grace_minutes) {
                $is_late = 1;
                $late_minutes = $late_mins;
                $status_at_time_in = "Late by " . floor($late_minutes/60) . "h " . ($late_minutes%60) . "m";
            }
        }
    }
    
    $insert_sql = "INSERT INTO time_monitoring (trainee_id, time_in, is_late, late_minutes, status_at_time_in) 
                   VALUES (?, ?, ?, ?, ?)";
    $insert_stmt = $con->prepare($insert_sql);
    $insert_stmt->bind_param("ssiis", $trainee_id, $current_time, $is_late, $late_minutes, $status_at_time_in);
    
    if ($insert_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Time in recorded', 'status' => $is_late ? 'Late' : 'On Time']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
    
} elseif ($action === 'time_out') {
    // Get active session
    $active_sql = "SELECT * FROM time_monitoring 
                   WHERE trainee_id = ? 
                   AND DATE(time_in) = CURDATE() 
                   AND (time_out = '0000-00-00 00:00:00' OR time_out IS NULL OR time_out = '')";
    $active_stmt = $con->prepare($active_sql);
    $active_stmt->bind_param("s", $trainee_id);
    $active_stmt->execute();
    $active_result = $active_stmt->get_result();
    
    if ($active_result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'No active session found']);
        exit;
    }
    
    $row = $active_result->fetch_assoc();
    $time_id = $row['time_id'];
    $time_in = $row['time_in'];
    $time_out = date('Y-m-d H:i:s');
    
    // Calculate hours
    $start = strtotime($time_in);
    $end = strtotime($time_out);
    $hours = 0;
    if ($end > $start) {
        $hours = round(($end - $start) / 3600, 2);
    }
    
    // Calculate overtime if allowed
    $overtime_minutes = 0;
    $status_at_time_out = 'Timed Out';
    
    if ($allow_overtime == 1 && $trainee_schedule && $trainee_schedule['time_out']) {
        $actual_time_out = new DateTime($time_out);
        $expected_time_out = new DateTime($time_out);
        $expected_parts = explode(':', $trainee_schedule['time_out']);
        $expected_time_out->setTime($expected_parts[0], $expected_parts[1] ?? 0, $expected_parts[2] ?? 0);
        
        if ($actual_time_out > $expected_time_out) {
            $interval = $expected_time_out->diff($actual_time_out);
            $overtime_minutes = ($interval->h * 60) + $interval->i;
            $ot_hours = floor($overtime_minutes / 60);
            $ot_mins = $overtime_minutes % 60;
            
            if ($ot_hours > 0) {
                $status_at_time_out = "Overtime {$ot_hours}h {$ot_mins}m";
            } else {
                $status_at_time_out = "Overtime {$ot_mins}m";
            }
        }
    }
    
    $update_sql = "UPDATE time_monitoring 
                   SET time_out = ?, hours = ?, overtime_minutes = ?, status_at_time_out = ? 
                   WHERE time_id = ?";
    $update_stmt = $con->prepare($update_sql);
    $update_stmt->bind_param("sdiss", $time_out, $hours, $overtime_minutes, $status_at_time_out, $time_id);
    
    if ($update_stmt->execute()) {
        $response = ['success' => true, 'message' => 'Time out recorded'];
        if ($overtime_minutes > 0) {
            $ot_hours = floor($overtime_minutes / 60);
            $ot_mins = $overtime_minutes % 60;
            $response['overtime'] = $ot_hours > 0 ? "{$ot_hours}h {$ot_mins}m" : "{$ot_mins}m";
        }
        echo json_encode($response);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
}

$con->close();
?>