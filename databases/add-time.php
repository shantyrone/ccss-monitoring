<?php
include 'connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$trainee_id = $_POST['trainee_id'] ?? '';
$time_in = $_POST['time_in'] ?? '';
$time_out = $_POST['time_out'] ?? '0000-00-00 00:00:00';

if (empty($trainee_id) || empty($time_in)) {
    echo json_encode(['status' => 'error', 'message' => 'Trainee ID and Time In are required']);
    exit;
}

// Get trainee's schedule
$schedule_sql = "SELECT time_in, time_out, lunch_start, lunch_end, allow_overtime 
                 FROM trainee WHERE trainee_id = ?";
$schedule_stmt = $con->prepare($schedule_sql);
$schedule_stmt->bind_param("s", $trainee_id);
$schedule_stmt->execute();
$schedule_result = $schedule_stmt->get_result();
$trainee_schedule = $schedule_result->fetch_assoc();
$schedule_stmt->close();

// Default values if schedule not set
$schedule_time_in = $trainee_schedule['time_in'] ?? '07:30:00';
$schedule_time_out = $trainee_schedule['time_out'] ?? '17:00:00';
$lunch_start = $trainee_schedule['lunch_start'] ?? '12:00:00';
$lunch_end = $trainee_schedule['lunch_end'] ?? '13:00:00';
$allow_overtime = $trainee_schedule['allow_overtime'] ?? 0;

// Calculate hours
$hours = 0.00;
if ($time_out && $time_out !== '0000-00-00 00:00:00') {
    $start = strtotime($time_in);
    $end = strtotime($time_out);
    if ($end > $start) {
        $diffInSeconds = $end - $start;
        $hours = number_format($diffInSeconds / 3600, 2, '.', '');
    }
}

// Initialize stats
$is_ontime = 0;
$is_late = 0;
$late_minutes = 0;
$overtime_minutes = 0;
$lunch_minutes = 60; // Default
$lunch_duration_minutes = 0;
$lunch_exceeded = 0;
$lunch_exceeded_minutes = 0;
$status_at_time_in = '';
$status_at_time_out = '';

// Calculate late minutes based on schedule
if ($time_in) {
    $actual_time_in = new DateTime($time_in);
    $expected_time_in = new DateTime($time_in);
    $expected_time_parts = explode(':', $schedule_time_in);
    $expected_time_in->setTime($expected_time_parts[0], $expected_time_parts[1], $expected_time_parts[2] ?? 0);
    
    $grace_minutes = 15;
    
    if ($actual_time_in > $expected_time_in) {
        $interval = $expected_time_in->diff($actual_time_in);
        $late_mins = ($interval->h * 60) + $interval->i;
        
        if ($late_mins > $grace_minutes) {
            $is_late = 1;
            $late_minutes = $late_mins;
            $status_at_time_in = 'Late';
        } else {
            $is_ontime = 1;
            $status_at_time_in = 'On Time (within grace period)';
        }
    } else {
        $is_ontime = 1;
        $status_at_time_in = 'On Time';
    }
}

// Calculate lunch minutes based on schedule
if ($lunch_start && $lunch_end) {
    $lunch_start_dt = new DateTime($lunch_start);
    $lunch_end_dt = new DateTime($lunch_end);
    $lunch_interval = $lunch_start_dt->diff($lunch_end_dt);
    $lunch_minutes = ($lunch_interval->h * 60) + $lunch_interval->i;
}

// Calculate overtime minutes based on schedule and allow_overtime setting
if ($time_out && $time_out !== '0000-00-00 00:00:00' && $allow_overtime == 1) {
    $actual_time_out = new DateTime($time_out);
    $expected_time_out = new DateTime($time_out);
    $expected_time_parts = explode(':', $schedule_time_out);
    $expected_time_out->setTime($expected_time_parts[0], $expected_time_parts[1], $expected_time_parts[2] ?? 0);
    
    if ($actual_time_out > $expected_time_out) {
        $interval = $expected_time_out->diff($actual_time_out);
        $overtime_minutes = ($interval->h * 60) + $interval->i;
        $status_at_time_out = 'Overtime';
    } else {
        $status_at_time_out = 'Timed Out';
    }
}

// Insert into database
$sql = "INSERT INTO time_monitoring (
    trainee_id, time_in, time_out, hours, 
    is_ontime, is_late, late_minutes, overtime_minutes, lunch_minutes,
    lunch_duration_minutes, lunch_exceeded, lunch_exceeded_minutes,
    status_at_time_in, status_at_time_out
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $con->prepare($sql);
$stmt->bind_param("sssddiiiiiiiss", 
    $trainee_id, $time_in, $time_out, $hours,
    $is_ontime, $is_late, $late_minutes, $overtime_minutes,
    $lunch_minutes,
    $lunch_duration_minutes, 
    $lunch_exceeded, 
    $lunch_exceeded_minutes,
    $status_at_time_in,
    $status_at_time_out
);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Time record added successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to add time record: ' . $con->error]);
}

$stmt->close();
$con->close();
?>