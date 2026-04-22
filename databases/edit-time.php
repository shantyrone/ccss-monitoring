<?php
include 'connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$time_id = $_POST['time_id'] ?? '';
$trainee_id = $_POST['trainee_id'] ?? '';
$time_in = $_POST['time_in'] ?? '';
$time_out = $_POST['time_out'] ?? '0000-00-00 00:00:00';

if (empty($time_id) || empty($trainee_id) || empty($time_in)) {
    echo json_encode(['status' => 'error', 'message' => 'Required fields are missing']);
    exit;
}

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

// Calculate schedule stats (reuse the same function from add-time.php)
function calculateScheduleStats($trainee_id, $time_in, $time_out, $con) {
    $result = [
        'is_ontime' => 0,
        'is_late' => 0,
        'late_minutes' => 0,
        'overtime_minutes' => 0,
        'lunch_minutes' => 60
    ];
    
    $stmt = $con->prepare("SELECT time_in, time_out, lunch_start, lunch_end, allow_overtime FROM trainee WHERE trainee_id = ?");
    $stmt->bind_param("s", $trainee_id);
    $stmt->execute();
    $stmt->bind_result($schedule_in, $schedule_out, $lunch_start, $lunch_end, $allow_overtime);
    $stmt->fetch();
    $stmt->close();
    
    if (!$schedule_in || !$schedule_out) {
        return $result;
    }
    
    $schedule_time_in = new DateTime($schedule_in);
    $actual_time_in = new DateTime($time_in);
    
    if ($actual_time_in > $schedule_time_in) {
        $interval = $schedule_time_in->diff($actual_time_in);
        $late_minutes = ($interval->h * 60) + $interval->i;
        
        $result['is_late'] = 1;
        $result['late_minutes'] = $late_minutes;
    } else {
        $result['is_ontime'] = 1;
    }
    
    if ($time_out && $time_out !== '0000-00-00 00:00:00') {
        $schedule_time_out = new DateTime($schedule_out);
        $actual_time_out = new DateTime($time_out);
        
        if ($actual_time_out > $schedule_time_out && $allow_overtime == 1) {
            $interval = $schedule_time_out->diff($actual_time_out);
            $overtime_minutes = ($interval->h * 60) + $interval->i;
            $result['overtime_minutes'] = $overtime_minutes;
        }
    }
    
    if ($lunch_start && $lunch_end) {
        $lunch_start_dt = new DateTime($lunch_start);
        $lunch_end_dt = new DateTime($lunch_end);
        $interval = $lunch_start_dt->diff($lunch_end_dt);
        $result['lunch_minutes'] = ($interval->h * 60) + $interval->i;
    }
    
    return $result;
}

$schedule_stats = calculateScheduleStats($trainee_id, $time_in, $time_out, $con);

// Update database
$sql = "UPDATE time_monitoring SET 
        trainee_id = ?, 
        time_in = ?, 
        time_out = ?, 
        hours = ?,
        is_ontime = ?, 
        is_late = ?, 
        late_minutes = ?, 
        overtime_minutes = ?, 
        lunch_minutes = ?
        WHERE time_id = ?";

$stmt = $con->prepare($sql);
$stmt->bind_param("sssddiiiii", 
    $trainee_id, $time_in, $time_out, $hours,
    $schedule_stats['is_ontime'], $schedule_stats['is_late'], 
    $schedule_stats['late_minutes'], $schedule_stats['overtime_minutes'],
    $schedule_stats['lunch_minutes'], $time_id
);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Time record updated successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to update time record: ' . $con->error]);
}

$stmt->close();
$con->close();