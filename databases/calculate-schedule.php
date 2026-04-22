<?php
include 'connection.php';
header('Content-Type: application/json');

function calculateScheduleStats($trainee_id, $time_in, $time_out, $con) {
    $result = [
        'is_ontime' => 0,
        'is_late' => 0,
        'late_minutes' => 0,
        'overtime_minutes' => 0,
        'lunch_minutes' => 60
    ];
    
    // Get trainee's schedule
    $stmt = $con->prepare("SELECT time_in, time_out, lunch_start, lunch_end, allow_overtime FROM trainee WHERE trainee_id = ?");
    $stmt->bind_param("s", $trainee_id);
    $stmt->execute();
    $stmt->bind_result($schedule_in, $schedule_out, $lunch_start, $lunch_end, $allow_overtime);
    $stmt->fetch();
    $stmt->close();
    
    if (!$schedule_in || !$schedule_out) {
        return $result; // Return default if no schedule set
    }
    
    // Convert times to DateTime objects
    $schedule_time_in = new DateTime($schedule_in);
    $actual_time_in = new DateTime($time_in);
    
    // Calculate late minutes
    if ($actual_time_in > $schedule_time_in) {
        $interval = $schedule_time_in->diff($actual_time_in);
        $late_minutes = ($interval->h * 60) + $interval->i;
        
        $result['is_late'] = 1;
        $result['late_minutes'] = $late_minutes;
    } else {
        $result['is_ontime'] = 1;
    }
    
    // Calculate overtime if time_out exists
    if ($time_out && $time_out != '0000-00-00 00:00:00') {
        $schedule_time_out = new DateTime($schedule_out);
        $actual_time_out = new DateTime($time_out);
        
        if ($actual_time_out > $schedule_time_out && $allow_overtime == 1) {
            $interval = $schedule_time_out->diff($actual_time_out);
            $overtime_minutes = ($interval->h * 60) + $interval->i;
            
            $result['overtime_minutes'] = $overtime_minutes;
        }
    }
    
    // Calculate lunch minutes
    if ($lunch_start && $lunch_end) {
        $lunch_start_dt = new DateTime($lunch_start);
        $lunch_end_dt = new DateTime($lunch_end);
        $interval = $lunch_start_dt->diff($lunch_end_dt);
        $result['lunch_minutes'] = ($interval->h * 60) + $interval->i;
    }
    
    return $result;
}

// Handle POST request for calculation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (isset($data['trainee_id']) && isset($data['time_in'])) {
        $stats = calculateScheduleStats(
            $data['trainee_id'],
            $data['time_in'],
            $data['time_out'] ?? null,
            $con
        );
        
        echo json_encode(['success' => true, 'stats' => $stats]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    }
}

$con->close();