<?php
// Set Manila timezone
date_default_timezone_set('Asia/Manila');

// Include database connection
include 'databases/connection.php';

// Get the posted data
$data = json_decode(file_get_contents('php://input'), true);
$response = array('success' => false, 'message' => 'Invalid request');

// Check if action is set
if (isset($data['action'])) {
    $action = $data['action'];

    switch ($action) {
        case 'add':
            if (isset($data['equipment']) && !empty($data['equipment']['name'])) {
                $equipment = $data['equipment'];
                $name = mysqli_real_escape_string($con, $equipment['name']);
                $description = mysqli_real_escape_string($con, $equipment['description'] ?? '');
                $status = mysqli_real_escape_string($con, $equipment['status'] ?? 'available');

                $sql = "INSERT INTO equipments (name, description, status) VALUES ('$name', '$description', '$status')";

                if (mysqli_query($con, $sql)) {
                    $id = mysqli_insert_id($con);
                    $response = array(
                        'success' => true,
                        'message' => 'Equipment added successfully',
                        'id' => $id
                    );
                } else {
                    $response = array(
                        'success' => false,
                        'message' => 'Error adding equipment: ' . mysqli_error($con)
                    );
                }
            } else {
                $response = array('success' => false, 'message' => 'Missing equipment data');
            }
            break;

        case 'update':
            if (isset($data['equipment']) && !empty($data['equipment']['id']) && !empty($data['equipment']['name'])) {
                $equipment = $data['equipment'];
                $id = mysqli_real_escape_string($con, $equipment['id']);
                $name = mysqli_real_escape_string($con, $equipment['name']);
                $description = mysqli_real_escape_string($con, $equipment['description'] ?? '');
                $status = mysqli_real_escape_string($con, $equipment['status'] ?? 'available');

                $sql = "UPDATE equipments SET name = '$name', description = '$description', status = '$status' WHERE id = '$id'";

                if (mysqli_query($con, $sql)) {
                    $response = array(
                        'success' => true,
                        'message' => 'Equipment updated successfully'
                    );
                } else {
                    $response = array(
                        'success' => false,
                        'message' => 'Error updating equipment: ' . mysqli_error($con)
                    );
                }
            } else {
                $response = array('success' => false, 'message' => 'Missing equipment data');
            }
            break;

        case 'delete':
            if (isset($data['id'])) {
                $id = mysqli_real_escape_string($con, $data['id']);

                $checkSql = "SELECT COUNT(*) as count FROM borrowed_items 
                             JOIN equipments ON borrowed_items.equipment_id = equipments.id 
                             WHERE equipments.id = '$id' AND borrowed_items.returned = 0";

                $checkResult = mysqli_query($con, $checkSql);
                $row = mysqli_fetch_assoc($checkResult);

                if ($row['count'] > 0) {
                    $response = array(
                        'success' => false,
                        'message' => 'Cannot delete equipment that is currently borrowed'
                    );
                } else {
                    $sql = "DELETE FROM equipments WHERE id = '$id'";

                    if (mysqli_query($con, $sql)) {
                        $response = array(
                            'success' => true,
                            'message' => 'Equipment deleted successfully'
                        );
                    } else {
                        $response = array(
                            'success' => false,
                            'message' => 'Error deleting equipment: ' . mysqli_error($con)
                        );
                    }
                }
            } else {
                $response = array('success' => false, 'message' => 'Missing equipment ID');
            }
            break;

        case 'delete_multiple':
            if (isset($data['ids']) && is_array($data['ids']) && !empty($data['ids'])) {
                $ids = array_map(function ($id) use ($con) {
                    return mysqli_real_escape_string($con, $id);
                }, $data['ids']);

                $idsList = "'" . implode("','", $ids) . "'";

                $checkSql = "SELECT COUNT(*) as count FROM borrowed_items 
                             JOIN equipments ON borrowed_items.equipment_id = equipments.id 
                             WHERE equipments.id IN ($idsList) AND borrowed_items.returned = 0";

                $checkResult = mysqli_query($con, $checkSql);
                $row = mysqli_fetch_assoc($checkResult);

                if ($row['count'] > 0) {
                    $response = array(
                        'success' => false,
                        'message' => 'Cannot delete equipment that is currently borrowed'
                    );
                } else {
                    $sql = "DELETE FROM equipments WHERE id IN ($idsList)";

                    if (mysqli_query($con, $sql)) {
                        $response = array(
                            'success' => true,
                            'message' => 'Equipment deleted successfully'
                        );
                    } else {
                        $response = array(
                            'success' => false,
                            'message' => 'Error deleting equipment: ' . mysqli_error($con)
                        );
                    }
                }
            } else {
                $response = array('success' => false, 'message' => 'Missing equipment IDs');
            }
            break;

        case 'update_status':
            if (isset($data['id']) && isset($data['status'])) {
                $id = mysqli_real_escape_string($con, $data['id']);
                $status = mysqli_real_escape_string($con, $data['status']);

                if ($status === 'damaged') {
                    $checkSql = "SELECT status FROM equipments WHERE id = '$id'";
                    $checkResult = mysqli_query($con, $checkSql);
                    $row = mysqli_fetch_assoc($checkResult);

                    if ($row['status'] === 'borrowed') {
                        $response = array(
                            'success' => false,
                            'message' => 'Cannot mark borrowed equipment as damaged. It must be returned first.'
                        );
                        break;
                    }
                }

                $sql = "UPDATE equipments SET status = '$status' WHERE id = '$id'";

                if (mysqli_query($con, $sql)) {
                    $response = array(
                        'success' => true,
                        'message' => 'Equipment status updated successfully'
                    );
                } else {
                    $response = array(
                        'success' => false,
                        'message' => 'Error updating equipment status: ' . mysqli_error($con)
                    );
                }
            } else {
                $response = array('success' => false, 'message' => 'Missing equipment ID or status');
            }
            break;

        case 'archive':
            if (isset($data['id'])) {
                $id = mysqli_real_escape_string($con, $data['id']);

                // First, check if equipment is currently borrowed
                $checkSql = "SELECT COUNT(*) as count FROM borrowed_items 
                             WHERE equipment_id = '$id' AND returned = 0";
                $checkResult = mysqli_query($con, $checkSql);
                $row = mysqli_fetch_assoc($checkResult);

                if ($row['count'] > 0) {
                    $response = array(
                        'success' => false,
                        'message' => 'Cannot archive equipment that is currently borrowed'
                    );
                } else {
                    // Instead of deleting, we'll add an 'is_archived' column
                    // First, let's check if the column exists, if not, we'll need to add it
                    $checkColumnSql = "SHOW COLUMNS FROM equipments LIKE 'is_archived'";
                    $columnResult = mysqli_query($con, $checkColumnSql);
                    
                    if (mysqli_num_rows($columnResult) == 0) {
                        // Add the is_archived column
                        $addColumnSql = "ALTER TABLE equipments ADD COLUMN is_archived TINYINT(1) DEFAULT 0";
                        mysqli_query($con, $addColumnSql);
                    }
                    
                    // Mark as archived instead of deleting
                    $sql = "UPDATE equipments SET is_archived = 1, archived_date = NOW() WHERE id = '$id'";

                    if (mysqli_query($con, $sql)) {
                        $response = array(
                            'success' => true,
                            'message' => 'Equipment archived successfully'
                        );
                    } else {
                        $response = array(
                            'success' => false,
                            'message' => 'Error archiving equipment: ' . mysqli_error($con)
                        );
                    }
                }
            } else {
                $response = array('success' => false, 'message' => 'Missing equipment ID');
            }
            break;

        case 'archive_multiple':
            if (isset($data['ids']) && is_array($data['ids']) && !empty($data['ids'])) {
                $ids = array_map(function ($id) use ($con) {
                    return mysqli_real_escape_string($con, $id);
                }, $data['ids']);

                $idsList = "'" . implode("','", $ids) . "'";

                // Check if any equipment is currently borrowed
                $checkSql = "SELECT COUNT(*) as count FROM borrowed_items 
                             WHERE equipment_id IN ($idsList) AND returned = 0";
                $checkResult = mysqli_query($con, $checkSql);
                $row = mysqli_fetch_assoc($checkResult);

                if ($row['count'] > 0) {
                    $response = array(
                        'success' => false,
                        'message' => 'Cannot archive equipment that is currently borrowed'
                    );
                } else {
                    // Add is_archived column if it doesn't exist
                    $checkColumnSql = "SHOW COLUMNS FROM equipments LIKE 'is_archived'";
                    $columnResult = mysqli_query($con, $checkColumnSql);
                    
                    if (mysqli_num_rows($columnResult) == 0) {
                        $addColumnSql = "ALTER TABLE equipments ADD COLUMN is_archived TINYINT(1) DEFAULT 0";
                        mysqli_query($con, $addColumnSql);
                    }
                    
                    // Mark as archived
                    $sql = "UPDATE equipments SET is_archived = 1, archived_date = NOW() WHERE id IN ($idsList)";

                    if (mysqli_query($con, $sql)) {
                        $response = array(
                            'success' => true,
                            'message' => 'Equipment archived successfully',
                            'archived_count' => count($ids)
                        );
                    } else {
                        $response = array(
                            'success' => false,
                            'message' => 'Error archiving equipment: ' . mysqli_error($con)
                        );
                    }
                }
            } else {
                $response = array('success' => false, 'message' => 'Missing equipment IDs');
            }
            break;

        case 'borrow_multiple':
            if (isset($data['borrower_name']) && isset($data['equipment_ids']) && is_array($data['equipment_ids'])) {
                $borrower_name = mysqli_real_escape_string($con, $data['borrower_name']);
                $equipment_ids = array_map(function ($id) use ($con) {
                    return mysqli_real_escape_string($con, $id);
                }, $data['equipment_ids']);

                $return_date = isset($data['return_date']) ? mysqli_real_escape_string($con, $data['return_date']) : null;
                $purpose = isset($data['purpose']) ? mysqli_real_escape_string($con, $data['purpose']) : null;

                mysqli_begin_transaction($con);

                try {
                    $unavailable_items = [];
                    $borrowed_count = 0;

                    // First, check availability of all equipment
                    $ids_list = "'" . implode("','", $equipment_ids) . "'";
                    $check_sql = "SELECT id, status FROM equipments WHERE id IN ($ids_list)";
                    $check_result = mysqli_query($con, $check_sql);
                    
                    $available_equipment = [];
                    while ($row = mysqli_fetch_assoc($check_result)) {
                        if ($row['status'] === 'available') {
                            $available_equipment[] = $row['id'];
                        } else {
                            $unavailable_items[] = $row['id'];
                        }
                    }

                    // If no equipment is available at all
                    if (empty($available_equipment)) {
                        throw new Exception("No equipment is available for borrowing");
                    }

                    // Create transaction
                    $transaction_sql = "INSERT INTO borrow_transactions (borrower_name, purpose, time_borrowed, time_returned) 
                                        VALUES ('$borrower_name', '$purpose', NOW(), NULL)";
                    if (!mysqli_query($con, $transaction_sql)) {
                        throw new Exception("Failed to create transaction");
                    }
                    $transaction_id = mysqli_insert_id($con);

                    // Process only available equipment
                    foreach ($available_equipment as $equipment_id) {
                        // Update equipment status to borrowed
                        $update_sql = "UPDATE equipments SET status = 'borrowed' WHERE id = '$equipment_id'";
                        if (!mysqli_query($con, $update_sql)) {
                            throw new Exception("Failed to update equipment status");
                        }

                        // Insert borrowed item record
                        $item_sql = "INSERT INTO borrowed_items (borrow_transaction_id, equipment_id, returned) 
                                    VALUES ('$transaction_id', '$equipment_id', 0)";
                        if (!mysqli_query($con, $item_sql)) {
                            throw new Exception("Failed to record borrowed item");
                        }
                        
                        $borrowed_count++;
                    }

                    mysqli_commit($con);
                    
                    // Prepare response
                    $response = [
                        'success' => true,
                        'message' => 'Borrowing processed successfully',
                        'borrowed_count' => $borrowed_count,
                        'transaction_id' => $transaction_id
                    ];
                    
                    // Add unavailable items info if any
                    if (!empty($unavailable_items)) {
                        $response['unavailable_items'] = $unavailable_items;
                        $response['unavailable_count'] = count($unavailable_items);
                    }
                    
                } catch (Exception $e) {
                    mysqli_rollback($con);
                    $response = [
                        'success' => false,
                        'message' => 'Error processing borrowing',
                        'details' => $e->getMessage()
                    ];
                }
            } else {
                $response = [
                    'success' => false,
                    'message' => 'Missing required fields'
                ];
            }
            break;

            case 'unarchive':
                if (isset($data['id'])) {
                    $id = mysqli_real_escape_string($con, $data['id']);
                    
                    // Check if is_archived column exists
                    $checkColumnSql = "SHOW COLUMNS FROM equipments LIKE 'is_archived'";
                    $columnResult = mysqli_query($con, $checkColumnSql);
                    
                    if (mysqli_num_rows($columnResult) == 0) {
                        $response = array(
                            'success' => false,
                            'message' => 'Equipment cannot be unarchived as archive feature is not enabled'
                        );
                    } else {
                        // Check if equipment exists and is archived
                        $checkSql = "SELECT is_archived FROM equipments WHERE id = '$id'";
                        $checkResult = mysqli_query($con, $checkSql);
                        
                        if (mysqli_num_rows($checkResult) == 0) {
                            $response = array(
                                'success' => false,
                                'message' => 'Equipment not found'
                            );
                        } else {
                            $row = mysqli_fetch_assoc($checkResult);
                            if ($row['is_archived'] == 0) {
                                $response = array(
                                    'success' => false,
                                    'message' => 'Equipment is not archived'
                                );
                            } else {
                                // Unarchive the equipment
                                $sql = "UPDATE equipments SET is_archived = 0, archived_date = NULL WHERE id = '$id'";
                                
                                if (mysqli_query($con, $sql)) {
                                    $response = array(
                                        'success' => true,
                                        'message' => 'Equipment restored successfully'
                                    );
                                } else {
                                    $response = array(
                                        'success' => false,
                                        'message' => 'Error restoring equipment: ' . mysqli_error($con)
                                    );
                                }
                            }
                        }
                    }
                } else {
                    $response = array('success' => false, 'message' => 'Missing equipment ID');
                }
                break;

                case 'unarchive_multiple':
                    if (isset($data['ids']) && is_array($data['ids']) && !empty($data['ids'])) {
                        $ids = array_map(function ($id) use ($con) {
                            return mysqli_real_escape_string($con, $id);
                        }, $data['ids']);
                        
                        $idsList = "'" . implode("','", $ids) . "'";
                        
                        // Check if is_archived column exists
                        $checkColumnSql = "SHOW COLUMNS FROM equipments LIKE 'is_archived'";
                        $columnResult = mysqli_query($con, $checkColumnSql);
                        
                        if (mysqli_num_rows($columnResult) == 0) {
                            $response = array(
                                'success' => false,
                                'message' => 'Equipment cannot be unarchived as archive feature is not enabled'
                            );
                        } else {
                            // Unarchive multiple equipment
                            $sql = "UPDATE equipments SET is_archived = 0, archived_date = NULL WHERE id IN ($idsList)";
                            
                            if (mysqli_query($con, $sql)) {
                                $response = array(
                                    'success' => true,
                                    'message' => 'Equipment restored successfully',
                                    'restored_count' => count($ids)
                                );
                            } else {
                                $response = array(
                                    'success' => false,
                                    'message' => 'Error restoring equipment: ' . mysqli_error($con)
                                );
                            }
                        }
                    } else {
                        $response = array('success' => false, 'message' => 'Missing equipment IDs');
                    }
                    break;

        default:
            $response = array('success' => false, 'message' => 'Invalid action');
            break;
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);