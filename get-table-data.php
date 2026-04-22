<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    date_default_timezone_set('Asia/Manila');
    include 'databases/connection.php';

    if (isset($_GET['get_data']) && $_GET['get_data'] === 'server_time') {
    date_default_timezone_set('Asia/Manila');
    $response = [
        'server_time' => date('Y-m-d H:i:s'),
        'timezone' => date_default_timezone_get(),
        'timestamp' => time()
    ];
    
    header("Content-Type: application/json");
    echo json_encode($response);
    exit();
}

    if (isset($_GET['get_data']) && $_GET['get_data'] === 'trainee') {
        $trainee = [];

        // Add custom ordering using FIELD()
        $sql = "SELECT *, 
        time_in, time_out, lunch_start, lunch_end, allow_overtime 
        FROM trainee 
        ORDER BY FIELD(status,'Evaluating', 'On Going', 'Complete', 'Passed', 'Failed')";

        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $trainee[] = $row;
            }
        }

        header("Content-Type: application/json");
        echo json_encode($trainee);
        exit();
    }
     // Return counts
    if (isset($_GET['get_data']) && $_GET['get_data'] === 'CountAll') {
        $response = [];

        // Trainee count (excluding hidden)
        $traineeSql = "SELECT COUNT(*) AS total_trainees FROM trainee WHERE is_hidden = 0";
        $traineeResult = mysqli_query($con, $traineeSql);
        $response['TraineeCount'] = ($traineeResult && $row = mysqli_fetch_assoc($traineeResult)) ? $row['total_trainees'] : 0;

        // Equipment count (no is_hidden used)
        $equipSql = "SELECT COUNT(*) AS total_equipments FROM equipments";
        $equipResult = mysqli_query($con, $equipSql);
        $response['EquipmentsCount'] = ($equipResult && $row = mysqli_fetch_assoc($equipResult)) ? $row['total_equipments'] : 0;

        // Lost items count (no is_hidden used)
        $lostSql = "SELECT COUNT(*) AS total_lost_items FROM lost_items";
        $lostResult = mysqli_query($con, $lostSql);
        $response['ItemsCount'] = ($lostResult && $row = mysqli_fetch_assoc($lostResult)) ? $row['total_lost_items'] : 0;

        header("Content-Type: application/json");
        echo json_encode($response);
        exit();
    }


    if (isset($_GET['get_data']) && $_GET['get_data'] === 'trainee_id') {
        $traineeList = [];

        $sql = "SELECT t.firstname, t.lastname, t.profile, t.trainee_id, 
                       t.set_hours, t.status, t.is_hidden,
                       IFNULL(SUM(tm.hours), 0) as total_hours 
                FROM trainee t
                
                LEFT JOIN time_monitoring tm ON t.trainee_id = tm.trainee_id
                GROUP BY t.trainee_id, t.set_hours, t.status, t.firstname, t.lastname, t.profile, t.is_hidden
                ORDER BY FIELD(t.status, 'On Going', 'Complete', 'Passed', 'Failed')";

        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $row['remaining_hours'] = max(0, $row['set_hours'] - $row['total_hours']);
                $traineeList[] = $row;
            }
        }

        header("Content-Type: application/json");
        echo json_encode($traineeList);
        exit();
    }
    if (isset($_GET['get_data']) && $_GET['get_data'] === 'trainee_selection') {
        $traineeList = [];

        $sql = "SELECT 
                    t.firstname, 
                    t.lastname, 
                    t.profile, 
                    t.trainee_id, 
                    t.set_hours, 
                    t.status, 
                    t.is_hidden,
                    t.time_in,
                    t.time_out,
                    t.lunch_start,
                    t.lunch_end,
                    t.allow_overtime,
                    t.student_number,
                    IFNULL(SUM(tm.hours), 0) as total_hours 
                FROM trainee t
                LEFT JOIN time_monitoring tm ON t.trainee_id = tm.trainee_id
                WHERE t.is_hidden = 0
                GROUP BY t.trainee_id, t.set_hours, t.status, t.firstname, t.lastname, 
                        t.profile, t.is_hidden, t.time_in, t.time_out, t.lunch_start, 
                        t.lunch_end, t.allow_overtime, t.student_number
                ORDER BY FIELD(t.status, 'On Going', 'Complete', 'Passed', 'Failed')";

        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $row['remaining_hours'] = max(0, $row['set_hours'] - $row['total_hours']);
                $traineeList[] = $row;
            }
        }

        header("Content-Type: application/json");
        echo json_encode($traineeList);
        exit();
    }

    if (isset($_GET['get_data']) && $_GET['get_data'] === 'server_time') {
        date_default_timezone_set('Asia/Manila');
        $response = [
            'server_time' => date('Y-m-d H:i:s'),
            'timezone' => date_default_timezone_get(),
            'timestamp' => time()
        ];
        
        header("Content-Type: application/json");
        echo json_encode($response);
        exit();
    }
// In get-table-data.php, replace the entire trainee_details section with this:
if (isset($_GET['get_data']) && $_GET['get_data'] === 'trainee_details') {
    date_default_timezone_set('Asia/Manila');
    $trainee_id = mysqli_real_escape_string($con, $_GET['trainee_id'] ?? '');
    $response = [];

    // Validate trainee_id
    if (empty($trainee_id)) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid trainee ID']);
        exit();
    }

    // Get trainee details with schedule information
    $sql = "SELECT 
                t.trainee_id,
                t.student_number, 
                t.is_hidden, 
                t.status, 
                t.lastname, 
                t.firstname, 
                t.profile,
                COALESCE(SUM(tm.hours), 0) as total_hours, 
                t.set_hours,
                t.time_in, 
                t.time_out, 
                t.lunch_start, 
                t.lunch_end, 
                t.allow_overtime
            FROM trainee t
            LEFT JOIN time_monitoring tm ON t.trainee_id = tm.trainee_id
            WHERE t.trainee_id = '$trainee_id' 
            GROUP BY t.trainee_id";
    $result = mysqli_query($con, $sql);

    if (!$result) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . mysqli_error($con)]);
        exit();
    }

    if ($result && mysqli_num_rows($result) > 0) {
        $response = mysqli_fetch_assoc($result);
        
        // Set default values for schedule
        $response['time_in'] = $response['time_in'] ?? '07:30:00';
        $response['time_out'] = $response['time_out'] ?? '17:00:00';
        $response['lunch_start'] = $response['lunch_start'] ?? '12:00:00';
        $response['lunch_end'] = $response['lunch_end'] ?? '13:00:00';
        $response['allow_overtime'] = $response['allow_overtime'] ?? 0;
        
        $fullName = trim($response['firstname'] . ' ' . $response['lastname']);

        // Block if hidden or already evaluated
        if ($response['is_hidden'] == '1' || in_array(strtolower($response['status']), ['completed', 'passed', 'failed', 'complete', 'evaluating'])) {
            $response = [
                'error' => "$fullName is already evaluated. STATUS: " . strtoupper($response['status'])
            ];
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
        }

        // Get today's date
        $today = date('Y-m-d');
        
        // Check if there's an active session today (clocked in but not clocked out)
        $activeSql = "SELECT * FROM time_monitoring 
                     WHERE trainee_id = '$trainee_id' 
                     AND DATE(time_in) = '$today'
                     AND (time_out = '0000-00-00 00:00:00' OR time_out IS NULL OR time_out = '')
                     ORDER BY time_id DESC LIMIT 1";
        $activeResult = mysqli_query($con, $activeSql);
        
        if (!$activeResult) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Error checking active session: ' . mysqli_error($con)]);
            exit();
        }
        
        $hasActiveSession = ($activeResult && mysqli_num_rows($activeResult) > 0);
        
        if ($hasActiveSession) {
            // CASE 1: Active session exists - TIME OUT
            $row = mysqli_fetch_assoc($activeResult);
            $time_id = $row['time_id'];
            $time_in = $row['time_in'];
            $time_out = date('Y-m-d H:i:s');

            // Calculate hours worked
            $start = strtotime($time_in);
            $end = strtotime($time_out);
            $hoursDecimal = 0.00;

            if ($start && $end && $end > $start) {
                $diffInSeconds = $end - $start;
                $hoursDecimal = number_format($diffInSeconds / 3600, 2, '.', '');
            }
            
            // Get existing late minutes from the record
            $late_minutes = $row['late_minutes'] ?? 0;
            $is_late = $row['is_late'] ?? 0;
            
            // Calculate overtime if allowed
            $overtime_minutes = 0;
            $status_at_time_out = 'Timed Out';
            
            if ($response['allow_overtime'] == 1 && $response['time_out']) {
                $actual_time_out = new DateTime($time_out);
                $expected_time_out = new DateTime($time_out);
                $expected_parts = explode(':', $response['time_out']);
                $expected_time_out->setTime((int)$expected_parts[0], (int)($expected_parts[1] ?? 0), (int)($expected_parts[2] ?? 0));
                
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

            $updateSql = "UPDATE time_monitoring 
                          SET time_out = '$time_out', 
                              hours = '$hoursDecimal',
                              overtime_minutes = '$overtime_minutes',
                              status_at_time_out = '$status_at_time_out'
                          WHERE time_id = '$time_id'";
            
            $updateResult = mysqli_query($con, $updateSql);
            
            if ($updateResult) {
                $response['success'] = 'Time-out recorded successfully';
                $response['action'] = 'time_out';
                $response['time_record'] = [
                    'time_in' => $time_in,
                    'time_out' => $time_out,
                    'hours' => $hoursDecimal,
                    'overtime_minutes' => $overtime_minutes
                ];
            } else {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Failed to record time-out: ' . mysqli_error($con)]);
                exit();
            }
        } else {
            // CASE 2: No active session - ALWAYS ALLOW TIME IN
            $currentDateTime = date('Y-m-d H:i:s');
            
            // Calculate late minutes for this time-in
            $late_minutes = 0;
            $is_late = 0;
            $status_at_time_in = 'On Time';
            
            if ($response['time_in']) {
                $actual_time_in = new DateTime($currentDateTime);
                $expected_time_in = new DateTime($currentDateTime);
                $expected_parts = explode(':', $response['time_in']);
                $expected_time_in->setTime((int)$expected_parts[0], (int)($expected_parts[1] ?? 0), (int)($expected_parts[2] ?? 0));
                
                $grace_minutes = 15;
                if ($actual_time_in > $expected_time_in) {
                    $interval = $expected_time_in->diff($actual_time_in);
                    $late_mins = ($interval->h * 60) + $interval->i;
                    if ($late_mins > $grace_minutes) {
                        $is_late = 1;
                        $late_minutes = $late_mins;
                        $late_hours = floor($late_minutes / 60);
                        $late_mins_remain = $late_minutes % 60;
                        
                        if ($late_hours > 0) {
                            $status_at_time_in = "Late by {$late_hours}h {$late_mins_remain}m";
                        } else {
                            $status_at_time_in = "Late by {$late_mins_remain} minutes";
                        }
                    }
                }
            }
            
            $insertSql = "INSERT INTO time_monitoring 
                         (trainee_id, time_in, is_late, late_minutes, status_at_time_in, lunch_minutes) 
                         VALUES ('$trainee_id', '$currentDateTime', 
                                 '$is_late', '$late_minutes', 
                                 '$status_at_time_in', 60)";
            
            $insertResult = mysqli_query($con, $insertSql);
            
            if ($insertResult) {
                $response['success'] = 'Time-in recorded successfully';
                $response['action'] = 'time_in';
                $response['time_record'] = [
                    'time_in' => $currentDateTime,
                    'time_out' => null,
                    'hours' => null,
                    'late_minutes' => $late_minutes,
                    'is_late' => $is_late
                ];
            } else {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Failed to record time-in: ' . mysqli_error($con)]);
                exit();
            }
        }
        
        // Get today's summary for display
        $todaySummarySql = "SELECT 
                               MIN(time_in) as first_time_in,
                               MAX(CASE WHEN time_out != '0000-00-00 00:00:00' AND time_out IS NOT NULL AND time_out != '' THEN time_out END) as last_time_out,
                               SUM(hours) as total_hours_today,
                               SUM(late_minutes) as total_late_minutes,
                               SUM(overtime_minutes) as total_overtime_minutes,
                               COUNT(CASE WHEN time_out = '0000-00-00 00:00:00' OR time_out IS NULL OR time_out = '' THEN 1 END) as active_sessions
                           FROM time_monitoring 
                           WHERE trainee_id = '$trainee_id' 
                           AND DATE(time_in) = '$today'";
        $todayResult = mysqli_query($con, $todaySummarySql);
        
        if ($todayResult && $todayRow = mysqli_fetch_assoc($todayResult)) {
            $response['today_summary'] = [
                'time_in' => $todayRow['first_time_in'],
                'time_out' => $todayRow['last_time_out'],
                'hours' => $todayRow['total_hours_today'] ?? 0,
                'late_minutes' => $todayRow['total_late_minutes'] ?? 0,
                'overtime_minutes' => $todayRow['total_overtime_minutes'] ?? 0,
                'has_active_session' => ($todayRow['active_sessions'] ?? 0) > 0
            ];
        } else {
            $response['today_summary'] = [
                'time_in' => null,
                'time_out' => null,
                'hours' => 0,
                'late_minutes' => 0,
                'overtime_minutes' => 0,
                'has_active_session' => false
            ];
        }
        
        // Make sure you're getting the full datetime
$activeDetailsSql = "SELECT 
                        time_id,
                        DATE_FORMAT(time_in, '%Y-%m-%d %H:%i:%s') as time_in,
                        late_minutes,
                        is_late,
                        overtime_minutes
                    FROM time_monitoring 
                    WHERE trainee_id = '$trainee_id' 
                    AND (time_out = '0000-00-00 00:00:00' OR time_out IS NULL OR time_out = '')
                    ORDER BY time_id DESC LIMIT 1";
        $activeDetailsResult = mysqli_query($con, $activeDetailsSql);
        
        if ($activeDetailsResult && $activeRow = mysqli_fetch_assoc($activeDetailsResult)) {
            $response['active_session'] = [
                'time_in' => $activeRow['time_in'],
                'late_minutes' => $activeRow['late_minutes'] ?? 0,
                'is_late' => $activeRow['is_late'] ?? 0,
                'overtime_minutes' => $activeRow['overtime_minutes'] ?? 0
            ];
        } else {
            $response['active_session'] = null;
        }
        
        // Determine current status based on database values only
$response['current_status'] = 'Ready';
$response['status_details'] = '';

if ($hasActiveSession && isset($response['active_session']) && $response['active_session']) {
    // User is currently clocked in
    $activeData = $response['active_session'];
    
    // FIX: Get the actual date from the time_in record, not today's date
    $time_in_datetime = $activeData['time_in']; // This is the full datetime from database
    $time_in_timestamp = strtotime($time_in_datetime);
    $session_date = date('Y-m-d', $time_in_timestamp); // Use the actual session date
    
    // Check if on lunch break using the session date
    $now = time();
    $lunch_start_ts = strtotime($session_date . ' ' . ($response['lunch_start'] ?? '12:00:00'));
    $lunch_end_ts = strtotime($session_date . ' ' . ($response['lunch_end'] ?? '13:00:00'));
    
    // Also check if we should even consider lunch (only if clocked in before lunch start)
    $clocked_in_before_lunch = $time_in_timestamp < $lunch_end_ts;
    
    if ($clocked_in_before_lunch && $now >= $lunch_start_ts && $now < $lunch_end_ts) {
        $response['current_status'] = 'On Break';
        $lunch_duration = round(($now - $lunch_start_ts) / 60);
        $response['status_details'] = 'Lunch break in progress';
        $response['lunch_break_duration'] = $lunch_duration;
    } 
    // Check if late from database
    elseif (isset($activeData['is_late']) && $activeData['is_late'] == 1) {
        $response['current_status'] = 'Late';
        $late_minutes = $activeData['late_minutes'] ?? 0;
        $late_hours = floor($late_minutes / 60);
        $late_mins = $late_minutes % 60;
        
        if ($late_hours > 0) {
            $response['status_details'] = "Late by {$late_hours}h {$late_mins}m";
        } else {
            $response['status_details'] = "Late by {$late_mins} minutes";
        }
    }
    // Check for overtime from database
    elseif (isset($activeData['overtime_minutes']) && $activeData['overtime_minutes'] > 0) {
        $response['current_status'] = 'Overtime';
        $ot_minutes = $activeData['overtime_minutes'];
        $ot_hours = floor($ot_minutes / 60);
        $ot_mins = $ot_minutes % 60;
        
        if ($ot_hours > 0) {
            $response['status_details'] = "Overtime: {$ot_hours}h {$ot_mins}m";
        } else {
            $response['status_details'] = "Overtime: {$ot_mins} minutes";
        }
    }
    else {
        // Default when clocked in but no special status
        $response['current_status'] = 'Timed In';
        
        // Calculate hours worked so far for more accurate status details
        $hours_worked = round(($now - $time_in_timestamp) / 3600, 1);
        $response['status_details'] = "Currently working - {$hours_worked} hours so far";
    }
    
    // Add the actual time_in to the response for display
    $response['active_session']['time_in_display'] = date('h:i A', $time_in_timestamp);
} else {
    // Not clocked in - check if they have a completed session today
    $todayCompletedSql = "SELECT * FROM time_monitoring 
                         WHERE trainee_id = '$trainee_id' 
                         AND DATE(time_in) = '$today' 
                         AND time_out != '0000-00-00 00:00:00' 
                         AND time_out IS NOT NULL 
                         AND time_out != ''
                         ORDER BY time_id DESC LIMIT 1";
    $todayCompletedResult = mysqli_query($con, $todayCompletedSql);
    
    if ($todayCompletedResult && $todayCompletedRow = mysqli_fetch_assoc($todayCompletedResult)) {
        // Has completed session today - show "Timed Out"
        $response['current_status'] = 'Timed Out';
        
        // Show details about the completed session
        if (isset($todayCompletedRow['is_late']) && $todayCompletedRow['is_late'] == 1) {
            $late_minutes = $todayCompletedRow['late_minutes'] ?? 0;
            $late_hours = floor($late_minutes / 60);
            $late_mins = $late_minutes % 60;
            
            if ($late_hours > 0) {
                $response['status_details'] = "Completed: Late by {$late_hours}h {$late_mins}m";
            } else {
                $response['status_details'] = "Completed: Late by {$late_mins} minutes";
            }
        }
        elseif (isset($todayCompletedRow['overtime_minutes']) && $todayCompletedRow['overtime_minutes'] > 0) {
            $ot_minutes = $todayCompletedRow['overtime_minutes'];
            $ot_hours = floor($ot_minutes / 60);
            $ot_mins = $ot_minutes % 60;
            
            if ($ot_hours > 0) {
                $response['status_details'] = "Completed: Overtime {$ot_hours}h {$ot_mins}m";
            } else {
                $response['status_details'] = "Completed: Overtime {$ot_mins} minutes";
            }
        } else {
            $hours = $todayCompletedRow['hours'] ?? 0;
            $response['status_details'] = "Worked " . number_format($hours, 1) . " hours today";
        }
    } else {
        // No activity today - show "Ready"
        $response['current_status'] = 'Ready';
        
        // Get the most recent completed session overall for this trainee
        $lastSessionSql = "SELECT * FROM time_monitoring 
                           WHERE trainee_id = '$trainee_id' 
                           AND time_out != '0000-00-00 00:00:00' 
                           AND time_out IS NOT NULL 
                           AND time_out != ''
                           ORDER BY time_id DESC LIMIT 1";
        $lastResult = mysqli_query($con, $lastSessionSql);
        
        if ($lastResult && $lastRow = mysqli_fetch_assoc($lastResult)) {
            // Show info about last session if it was late or had overtime
            if (isset($lastRow['is_late']) && $lastRow['is_late'] == 1) {
                $late_minutes = $lastRow['late_minutes'] ?? 0;
                $late_hours = floor($late_minutes / 60);
                $late_mins = $late_minutes % 60;
                
                if ($late_hours > 0) {
                    $response['status_details'] = "Last session: Late by {$late_hours}h {$late_mins}m";
                } else {
                    $response['status_details'] = "Last session: Late by {$late_mins} minutes";
                }
            }
            elseif (isset($lastRow['overtime_minutes']) && $lastRow['overtime_minutes'] > 0) {
                $ot_minutes = $lastRow['overtime_minutes'];
                $ot_hours = floor($ot_minutes / 60);
                $ot_mins = $ot_minutes % 60;
                
                if ($ot_hours > 0) {
                    $response['status_details'] = "Last session: Overtime {$ot_hours}h {$ot_mins}m";
                } else {
                    $response['status_details'] = "Last session: Overtime {$ot_mins} minutes";
                }
            }
        }
    }
}
        
        // Re-fetch total hours after potential update
        $totalHoursSql = "SELECT COALESCE(SUM(hours), 0) as total_hours FROM time_monitoring WHERE trainee_id = '$trainee_id'";
        $totalHoursResult = mysqli_query($con, $totalHoursSql);
        if ($totalHoursResult && $totalRow = mysqli_fetch_assoc($totalHoursResult)) {
            $response['total_hours'] = $totalRow['total_hours'];
        }
        
    } else {
        $response = ['error' => 'Trainee not found or inactive'];
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

    if (isset($_GET['get_data'], $_GET['user_id']) && $_GET['get_data'] === 'Information') {
        // Remove this line as it's redundant (connection is already included at the top)
        // require_once 'db_connection.php';
    
        $user_id = mysqli_real_escape_string($con, $_GET['user_id']);
    
        $query = "SELECT user_id, username, password, role FROM admin_user WHERE user_id = '$user_id'";
        $result = mysqli_query($con, $query);
    
        $userInfo = [];
    
        if ($result && mysqli_num_rows($result) > 0) {
            $userInfo = mysqli_fetch_assoc($result);
        } else {
            // Return empty values if no user found
            $userInfo = [
                'password' => 'No password found',
                'role' => 'Unknown',
                'username' => ''
            ];
        }
    
        header("Content-Type: application/json");
        echo json_encode($userInfo);
        exit();
    }

    if (isset($_GET['get_data']) && $_GET['get_data'] === 'time') {
        $time = [];

        // Auto-update status based on total hours
        $updateSql = "SELECT t.trainee_id, t.set_hours, t.status, t.is_hidden, 
                            t.time_in as schedule_time_in, t.time_out as schedule_time_out,
                            t.lunch_start, t.lunch_end, t.allow_overtime,
                            IFNULL(SUM(tm.hours), 0) AS total_hours
                    FROM trainee t
                    LEFT JOIN time_monitoring tm ON t.trainee_id = tm.trainee_id
                    GROUP BY t.trainee_id";
        $updateResult = mysqli_query($con, $updateSql);

        if ($updateResult && mysqli_num_rows($updateResult) > 0) {
            while ($row = mysqli_fetch_assoc($updateResult)) {
                $trainee_id = $row['trainee_id'];
                $total_hours = $row['total_hours'];
                $set_hours = $row['set_hours'];
                $status = $row['status'];

                if ($total_hours >= $set_hours && $status === 'On Going') {
                    $updateStatusSql = "UPDATE trainee SET status = 'Evaluating', is_hidden = 1 WHERE trainee_id = '$trainee_id'";
                    mysqli_query($con, $updateStatusSql);
                } elseif (
                    $total_hours < $set_hours &&
                    ($status === 'Complete' || $status === 'Evaluating')
                ) {
                    $updateStatusSql = "UPDATE trainee SET status = 'On Going', is_hidden = 0 WHERE trainee_id = '$trainee_id'";
                    mysqli_query($con, $updateStatusSql);
                }
            }
        }

        // Get time records with trainee schedule information
        $sql = "SELECT 
                    tm.*, 
                    tr.lastname, 
                    tr.firstname, 
                    tr.student_number, 
                    tr.is_hidden,
                    tr.time_in as schedule_time_in,
                    tr.time_out as schedule_time_out,
                    tr.lunch_start,
                    tr.lunch_end,
                    tr.allow_overtime
                FROM time_monitoring tm
                JOIN trainee tr ON tm.trainee_id = tr.trainee_id
                ORDER BY tm.time_id DESC";
        
        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $time[] = $row;
            }
        }

        header("Content-Type: application/json");
        echo json_encode($time);
        exit();
    }
    


    if (isset($_GET['get_data']) && $_GET['get_data'] === 'lost_items') {
        $lostItems = [];
        $sql = "SELECT * FROM lost_items ORDER BY created_at DESC, date_claimed ASC";
        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $lostItems[] = $row;
            }
        }

        header("Content-Type: application/json");
        echo json_encode($lostItems);
        exit();
    }

    // Equipment endpoint
    if (isset($_GET['get_data']) && $_GET['get_data'] === 'equipment') {
    $equipment = [];
    
    // Check if is_archived column exists
    $checkColumn = "SHOW COLUMNS FROM equipments LIKE 'is_archived'";
    $columnResult = mysqli_query($con, $checkColumn);
    
    if (mysqli_num_rows($columnResult) > 0) {
        // Column exists, filter out archived items
        $sql = "SELECT * FROM equipments WHERE is_archived = 0 OR is_archived IS NULL";
    } else {
        // Column doesn't exist yet, get all equipment
        $sql = "SELECT * FROM equipments";
    }
    
    $result = mysqli_query($con, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $equipment[] = $row;
        }
    }

    header("Content-Type: application/json");
    echo json_encode($equipment);
    exit();
}



if (isset($_GET['get_data']) && $_GET['get_data'] === 'archived_equipment') {
    $archivedEquipment = [];
    
    // Check if is_archived column exists
    $checkColumn = "SHOW COLUMNS FROM equipments LIKE 'is_archived'";
    $columnResult = mysqli_query($con, $checkColumn);
    
    if (mysqli_num_rows($columnResult) > 0) {
        // Check if archived_date column exists and its type
        $checkArchivedDate = "SHOW COLUMNS FROM equipments WHERE Field = 'archived_date'";
        $dateResult = mysqli_query($con, $checkArchivedDate);
        
        if (mysqli_num_rows($dateResult) > 0) {
            $dateColumn = mysqli_fetch_assoc($dateResult);
            $isDateTime = (strpos($dateColumn['Type'], 'datetime') !== false);
            
            // Get archived equipment
            $sql = "SELECT * FROM equipments WHERE is_archived = 1";
        } else {
            // No archived_date column
            $sql = "SELECT * FROM equipments WHERE is_archived = 1";
        }
    } else {
        // Column doesn't exist yet, no archived items
        $sql = "SELECT * FROM equipments WHERE 1=0"; // Empty result
    }
    
    $result = mysqli_query($con, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            // Ensure archived_date is set
            if (!isset($row['archived_date']) || $row['archived_date'] === null) {
                $row['archived_date'] = date('Y-m-d'); // Just date if no time
                $row['has_time'] = false;
            } else {
                // Check if it contains time (contains space or :)
                $row['has_time'] = (strpos($row['archived_date'], ' ') !== false) || 
                                   (strpos($row['archived_date'], ':') !== false);
            }
            $archivedEquipment[] = $row;
        }
    }

    header("Content-Type: application/json");
    echo json_encode($archivedEquipment);
    exit();
}


    // Update the endpoint to fetch borrowed items
    if (isset($_GET['get_data']) && $_GET['get_data'] === 'borrowed_items') {
        $borrowedItems = [];

        $sql = "SELECT 
                bt.id AS borrow_transaction_id,
                bt.borrower_name,
                bt.time_borrowed,
                bt.time_returned,
                bt.received_by AS transaction_received_by, 

                GROUP_CONCAT(e.name ORDER BY bi.id SEPARATOR '|||') AS equipment_names,
                GROUP_CONCAT(e.id ORDER BY bi.id SEPARATOR '|||') AS equipment_ids,
                GROUP_CONCAT(bi.id ORDER BY bi.id SEPARATOR '|||') AS borrowed_item_ids,
                GROUP_CONCAT(bi.returned ORDER BY bi.id SEPARATOR '|||') AS item_return_statuses,
                GROUP_CONCAT(bi.return_time ORDER BY bi.id SEPARATOR '|||') AS item_return_times,
                GROUP_CONCAT(bi.received_by ORDER BY bi.id SEPARATOR '|||') AS item_received_by,

                SUM(CASE WHEN bi.returned = 0 THEN 1 ELSE 0 END) AS unreturned_count,
                COUNT(bi.id) AS total_items

            FROM borrowed_items bi
            LEFT JOIN equipments e ON bi.equipment_id = e.id
            LEFT JOIN borrow_transactions bt ON bi.borrow_transaction_id = bt.id
            GROUP BY bt.id
            ORDER BY bt.id DESC";

        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                // Calculate return flags
                $row['partially_returned'] = ($row['unreturned_count'] > 0 && $row['unreturned_count'] < $row['total_items']);
                $row['fully_returned'] = ($row['unreturned_count'] == 0);

                // Convert group-concat fields to arrays
                $row['equipment_names_array']       = explode('|||', $row['equipment_names']);
                $row['equipment_ids_array']         = explode('|||', $row['equipment_ids']);
                $row['borrowed_item_ids_array']     = explode('|||', $row['borrowed_item_ids']);
                $row['item_return_statuses_array']  = explode('|||', $row['item_return_statuses']);
                $row['item_return_times_array']     = explode('|||', $row['item_return_times']);
                $row['item_received_by_array']      = explode('|||', $row['item_received_by']);

                $borrowedItems[] = $row;
            }
        }

        header("Content-Type: application/json");
        echo json_encode($borrowedItems);
        exit();
    }

    if (isset($_GET['get_data']) && $_GET['get_data'] === 'today_equipment_stats') {
    $response = [
        'today_borrowed' => 0,
        'today_returned' => 0,
        'total_borrowed_today' => 0
    ];
    
    $today = date('Y-m-d');
    
    // Count total equipment borrowed today (distinct borrowed items)
    $borrowedSql = "SELECT COUNT(DISTINCT bi.id) as borrowed_count
                    FROM borrowed_items bi
                    INNER JOIN borrow_transactions bt ON bi.borrow_transaction_id = bt.id
                    WHERE DATE(bt.time_borrowed) = '$today'";
    $borrowedResult = mysqli_query($con, $borrowedSql);
    if ($borrowedResult && $row = mysqli_fetch_assoc($borrowedResult)) {
        $response['total_borrowed_today'] = (int)$row['borrowed_count'];
    }
    
    // Count equipment returned today (that were borrowed today)
    $returnedSql = "SELECT COUNT(DISTINCT bi.id) as returned_count
                    FROM borrowed_items bi
                    INNER JOIN borrow_transactions bt ON bi.borrow_transaction_id = bt.id
                    WHERE bi.returned = 1 
                    AND DATE(bi.return_time) = '$today'
                    AND DATE(bt.time_borrowed) = '$today'";
    $returnedResult = mysqli_query($con, $returnedSql);
    if ($returnedResult && $row = mysqli_fetch_assoc($returnedResult)) {
        $response['today_returned'] = (int)$row['returned_count'];
    }
    
    // For today_borrowed (items borrowed today regardless of return status)
    $todayBorrowedSql = "SELECT COUNT(DISTINCT bi.id) as today_borrowed_count
                        FROM borrowed_items bi
                        INNER JOIN borrow_transactions bt ON bi.borrow_transaction_id = bt.id
                        WHERE DATE(bt.time_borrowed) = '$today'";
    $todayBorrowedResult = mysqli_query($con, $todayBorrowedSql);
    if ($todayBorrowedResult && $row = mysqli_fetch_assoc($todayBorrowedResult)) {
        $response['today_borrowed'] = (int)$row['today_borrowed_count'];
    }
    
    header("Content-Type: application/json");
    echo json_encode($response);
    exit();
}


    

    // Endpoint to handle equipment borrowing
    if (isset($_GET['get_data']) && $_GET['get_data'] === 'borrow_equipment') {
        $equipment_id = mysqli_real_escape_string($con, $_GET['equipment_id'] ?? '');
        $borrower_name = mysqli_real_escape_string($con, $_GET['borrower_name'] ?? '');
        $response = [];

        // Check if equipment exists and is available
        $checkSql = "SELECT * FROM equipments WHERE id = '$equipment_id' AND status = 'available'";
        $checkResult = mysqli_query($con, $checkSql);

        if ($checkResult && mysqli_num_rows($checkResult) > 0) {
            // Create a transaction record
            $insertTransaction = "INSERT INTO borrow_transactions (borrower_name, time_borrowed) 
                              VALUES ('$borrower_name', NOW())";

            if (mysqli_query($con, $insertTransaction)) {
                $transaction_id = mysqli_insert_id($con);

                // Create borrowed item record
                $insertBorrowedItem = "INSERT INTO borrowed_items (borrow_transaction_id, equipment_id, returned) 
                                   VALUES ('$transaction_id', '$equipment_id', 0)";

                if (mysqli_query($con, $insertBorrowedItem)) {
                    // Update equipment status to borrowed
                    $updateEquipment = "UPDATE equipments SET status = 'borrowed' WHERE id = '$equipment_id'";

                    if (mysqli_query($con, $updateEquipment)) {
                        $response['success'] = true;
                        $response['message'] = 'Equipment borrowed successfully.';
                    } else {
                        $response['success'] = false;
                        $response['message'] = 'Failed to update equipment status: ' . mysqli_error($con);
                    }
                } else {
                    $response['success'] = false;
                    $response['message'] = 'Failed to create borrowed item record: ' . mysqli_error($con);
                }
            } else {
                $response['success'] = false;
                $response['message'] = 'Failed to create transaction record: ' . mysqli_error($con);
            }
        } else {
            $response['success'] = false;
            $response['message'] = 'Equipment not available for borrowing.';
        }

        header("Content-Type: application/json");
        echo json_encode($response);
        exit();
    }

    // Updated endpoint for returning individual equipment with receiver information
    if (isset($_GET['get_data']) && $_GET['get_data'] === 'return_equipment') {
        $borrowed_item_id = mysqli_real_escape_string($con, $_GET['borrowed_item_id'] ?? '');
        $received_by = mysqli_real_escape_string($con, $_GET['received_by'] ?? '');
        $response = [];

        // Validate receiver input
        if (empty($received_by)) {
            $response['success'] = false;
            $response['message'] = 'Please specify who received the equipment.';
            header("Content-Type: application/json");
            echo json_encode($response);
            exit();
        }

        // Get the borrowed item details
        $itemSql = "SELECT bi.*, bt.id AS transaction_id FROM borrowed_items bi 
                LEFT JOIN borrow_transactions bt ON bi.borrow_transaction_id = bt.id
                WHERE bi.id = '$borrowed_item_id' AND bi.returned = 0";
        $itemResult = mysqli_query($con, $itemSql);

        if ($itemResult && mysqli_num_rows($itemResult) > 0) {
            $item = mysqli_fetch_assoc($itemResult);
            $equipment_id = $item['equipment_id'];
            $transaction_id = $item['transaction_id'];

            // Update borrowed item as returned with received_by information
            $updateItem = "UPDATE borrowed_items SET returned = 1, return_time = NOW(), received_by = '$received_by' WHERE id = '$borrowed_item_id'";

            if (mysqli_query($con, $updateItem)) {
                // Update equipment status back to available
                $updateEquipment = "UPDATE equipments SET status = 'available' WHERE id = '$equipment_id'";

                if (mysqli_query($con, $updateEquipment)) {
                    // Check if all items in this transaction are returned
                    $checkSql = "SELECT COUNT(*) AS remaining FROM borrowed_items 
                            WHERE borrow_transaction_id = '$transaction_id' AND returned = 0";
                    $checkResult = mysqli_query($con, $checkSql);
                    $remaining = mysqli_fetch_assoc($checkResult)['remaining'];

                    // If no items remain unreturned, update transaction with return time and receiver
                    if ($remaining == 0) {
                        $updateTransaction = "UPDATE borrow_transactions SET time_returned = NOW(), received_by = '$received_by' 
                                        WHERE id = '$transaction_id'";
                        mysqli_query($con, $updateTransaction);
                        $response['all_returned'] = true;
                    } else {
                        $response['all_returned'] = false;
                        $response['remaining_count'] = $remaining;
                    }

                    $response['success'] = true;
                    $response['message'] = 'Equipment returned successfully.';
                    $response['transaction_id'] = $transaction_id;
                    $response['equipment_id'] = $equipment_id;
                    $response['borrowed_item_id'] = $borrowed_item_id;
                    $response['received_by'] = $received_by;
                } else {
                    $response['success'] = false;
                    $response['message'] = 'Failed to update equipment status: ' . mysqli_error($con);
                }
            } else {
                $response['success'] = false;
                $response['message'] = 'Failed to update borrowed item status: ' . mysqli_error($con);
            }
        } else {
            $response['success'] = false;
            $response['message'] = 'Borrowed item not found or already returned.';
        }

        header("Content-Type: application/json");
        echo json_encode($response);
        exit();
    }

    // Updated endpoint for returning all equipment in a transaction with receiver information
    if (isset($_GET['get_data']) && $_GET['get_data'] === 'return_transaction') {
    $transaction_id = mysqli_real_escape_string($con, $_GET['transaction_id'] ?? '');
    $received_by = mysqli_real_escape_string($con, $_GET['received_by'] ?? '');
    $response = [];

    // Validate receiver input
    if (empty($received_by)) {
        $response['success'] = false;
        $response['message'] = 'Please specify who received the equipment.';
        header("Content-Type: application/json");
        echo json_encode($response);
        exit();
    }

    $itemSql = "SELECT * FROM borrowed_items WHERE borrow_transaction_id = '$transaction_id' AND returned = 0";
    $itemResult = mysqli_query($con, $itemSql);

    $returnedEquipmentIds = [];
    $returnedBorrowedItemIds = [];
    $returned_count = 0; // Initialize counter

    if ($itemResult && mysqli_num_rows($itemResult) > 0) {
        while ($item = mysqli_fetch_assoc($itemResult)) {
            $itemId = $item['id'];
            $equipmentId = $item['equipment_id'];

            $updateItem = "UPDATE borrowed_items SET returned = 1, return_time = NOW(), received_by = '$received_by' WHERE id = '$itemId'";
            $updateEquipment = "UPDATE equipments SET status = 'available' WHERE id = '$equipmentId'";

            if (mysqli_query($con, $updateItem)) {
                mysqli_query($con, $updateEquipment);
                $returnedEquipmentIds[] = $equipmentId;
                $returnedBorrowedItemIds[] = $itemId;
                $returned_count++; // Increment counter
            }
        }

        // Mark transaction as returned with receiver information
        $updateTransaction = "UPDATE borrow_transactions SET time_returned = NOW(), received_by = '$received_by' WHERE id = '$transaction_id'";
        mysqli_query($con, $updateTransaction);

        $response['success'] = true;
        $response['message'] = 'All equipment returned successfully.';
        $response['returned_count'] = $returned_count; // Add this line
        $response['returned_equipment_ids'] = $returnedEquipmentIds;
        $response['returned_borrowed_item_ids'] = $returnedBorrowedItemIds;
        $response['transaction_id'] = $transaction_id;
        $response['received_by'] = $received_by;
    } else {
        $response['success'] = false;
        $response['message'] = 'No unreturned equipment found for this transaction.';
    }

    header("Content-Type: application/json");
    echo json_encode($response);
    exit();
}

    // In your get-table-data.php file, add this case to handle multiple equipment borrowing
    if ($_GET['get_data'] == 'borrow_multiple_equipment') {
        // Get parameters
        $borrower_name = $_GET['borrower_name'];
        $return_date = $_GET['return_date'] ?? null;
        $purpose = $_GET['purpose'] ?? null;
        $equipment_ids = json_decode($_GET['equipment_ids'], true);

        // Validate
        if (empty($equipment_ids) || empty($borrower_name)) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
            exit;
        }

        // Connect to database
        $con = new mysqli($servername, $username, $password, $dbname);
        if ($con->connect_error) {
            echo json_encode(['success' => false, 'message' => 'Database connection failed']);
            exit;
        }

        // Start transaction
        $con->begin_transaction();

        try {
            $success = true;
            $borrowed_items = [];

            // Process each equipment item
            foreach ($equipment_ids as $equipment_id) {
                // Check if equipment is available
                $check_sql = "SELECT status FROM equipment WHERE id = ? AND status = 'available'";
                $check_stmt = $con->prepare($check_sql);
                $check_stmt->bind_param("i", $equipment_id);
                $check_stmt->execute();
                $result = $check_stmt->get_result();

                if ($result->num_rows == 0) {
                    // Equipment not available, skip it
                    continue;
                }

                // Update equipment status
                $update_sql = "UPDATE equipment SET status = 'borrowed' WHERE id = ?";
                $update_stmt = $con->prepare($update_sql);
                $update_stmt->bind_param("i", $equipment_id);
                $update_success = $update_stmt->execute();

                if (!$update_success) {
                    $success = false;
                    break;
                }

                // Add borrowed item record
                $borrow_sql = "INSERT INTO borrowed_items (equipment_id, borrower_name, borrow_time, return_date, purpose) 
                           VALUES (?, ?, NOW(), ?, ?)";
                $borrow_stmt = $con->prepare($borrow_sql);
                $borrow_stmt->bind_param("isss", $equipment_id, $borrower_name, $return_date, $purpose);
                $borrow_success = $borrow_stmt->execute();

                if (!$borrow_success) {
                    $success = false;
                    break;
                }

                $borrowed_item_id = $con->insert_id;
                $borrowed_items[] = $borrowed_item_id;
            }

            if ($success && count($borrowed_items) > 0) {
                $con->commit();
                echo json_encode(['success' => true, 'borrowed_items' => $borrowed_items]);
            } else {
                // No equipment was successfully borrowed or there was an error
                $con->rollback();
                echo json_encode(['success' => false, 'message' => 'Failed to borrow equipment or no available equipment found']);
            }
        } catch (Exception $e) {
            $con->rollback();
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }

        $con->close();
        exit;
    }

    if (isset($_GET['get_data']) && $_GET['get_data'] === 'trainee_names') {
        $traineeNames = [];
        // This is for returns - show On Going trainees
        $sql = "SELECT CONCAT(firstname, ' ', lastname) AS name 
                FROM trainee 
                WHERE status = 'On Going' 
                ORDER BY lastname, firstname";
        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $traineeNames[] = $row['name'];
            }
        }

        header("Content-Type: application/json");
        echo json_encode($traineeNames);
        exit();
    }

    if (isset($_GET['get_data']) && $_GET['get_data'] === 'existing_borrowers') {
        $borrowerNames = [];
        
        // Get distinct borrower names from borrow_transactions
        $sql = "SELECT DISTINCT borrower_name 
                FROM borrow_transactions 
                WHERE borrower_name IS NOT NULL AND borrower_name != ''
                ORDER BY borrower_name";
        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $borrowerNames[] = $row['borrower_name'];
            }
        }

        header("Content-Type: application/json");
        echo json_encode($borrowerNames);
        exit();
    }

    if (isset($_GET['get_data']) && $_GET['get_data'] === 'equipment_descriptions') {
        $descriptions = [];
        $sql = "SELECT DISTINCT description FROM equipments WHERE description IS NOT NULL AND description != ''";
        $result = mysqli_query($con, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $descriptions[] = $row['description'];
            }
        }

        header("Content-Type: application/json");
        echo json_encode($descriptions);
        exit();
    }
}
