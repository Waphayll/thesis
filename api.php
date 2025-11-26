<?php
/**
 * api.php - REST API
 * Exam Monitoring System - FIXED VERSION
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once 'config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

function jsonResponse($success, $data = [], $message = '', $httpCode = 200) {
    http_response_code($httpCode);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));
    exit;
}

try {
    $pdo = getDB();
    
    switch ($action) {
        
        // ========================================
        // CAMERA OPERATIONS
        // ========================================
        
        case 'get_cameras':
            $stmt = $pdo->query("SELECT * FROM cameras WHERE status = 'online' ORDER BY position, camera_name");
            jsonResponse(true, ['cameras' => $stmt->fetchAll()]);
            break;
            
        case 'get_all_cameras':
            $stmt = $pdo->query("SELECT * FROM cameras ORDER BY created_at DESC");
            jsonResponse(true, ['cameras' => $stmt->fetchAll()]);
            break;
            
        case 'add_camera':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['camera_name']) || empty($data['camera_ip'])) {
                jsonResponse(false, [], 'Camera name and IP are required', 400);
            }
            
            $stmt = $pdo->prepare("INSERT INTO cameras (camera_name, camera_ip, position, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                trim($data['camera_name']),
                trim($data['camera_ip']),
                trim($data['position'] ?? ''),
                $data['status'] ?? 'online'
            ]);
            
            $cameraId = $pdo->query("SELECT @@IDENTITY AS id")->fetch()['id'];
            jsonResponse(true, ['camera_id' => $cameraId], 'Camera added successfully');
            break;
            
        case 'update_camera':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['camera_id'])) {
                jsonResponse(false, [], 'Camera ID required', 400);
            }
            
            $stmt = $pdo->prepare("UPDATE cameras SET camera_name = ?, camera_ip = ?, position = ?, status = ? WHERE id = ?");
            $stmt->execute([
                trim($data['camera_name']),
                trim($data['camera_ip']),
                trim($data['position'] ?? ''),
                $data['status'] ?? 'online',
                $data['camera_id']
            ]);
            
            jsonResponse(true, [], 'Camera updated');
            break;
            
        case 'delete_camera':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['camera_id'])) {
                jsonResponse(false, [], 'Camera ID required', 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM cameras WHERE id = ?");
            $stmt->execute([$data['camera_id']]);
            jsonResponse(true, [], 'Camera deleted');
            break;
        
        // ========================================
        // INCIDENT OPERATIONS
        // ========================================
        
        case 'get_incidents':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
            $stmt = $pdo->prepare("SELECT TOP (?) i.*, c.camera_name, c.position FROM incidents i INNER JOIN cameras c ON i.camera_id = c.id ORDER BY i.timestamp DESC");
            $stmt->execute([$limit]);
            jsonResponse(true, ['incidents' => $stmt->fetchAll()]);
            break;
            
        case 'create_incident':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['camera_id']) || !isset($data['incident_type'])) {
                jsonResponse(false, [], 'Camera ID and incident type required', 400);
            }
            
            $stmt = $pdo->prepare("INSERT INTO incidents (camera_id, incident_type, severity, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $data['camera_id'],
                $data['incident_type'],
                $data['severity'] ?? 'medium',
                trim($data['description'] ?? '')
            ]);
            
            $incidentId = $pdo->query("SELECT @@IDENTITY AS id")->fetch()['id'];
            jsonResponse(true, ['incident_id' => $incidentId], 'Incident created');
            break;
            
        case 'delete_incident':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['incident_id'])) {
                jsonResponse(false, [], 'Incident ID required', 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM incidents WHERE id = ?");
            $stmt->execute([$data['incident_id']]);
            jsonResponse(true, [], 'Incident deleted');
            break;
        
        // ========================================
        // RECORDING OPERATIONS - FIXED
        // ========================================
        
        case 'start_recording':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['camera_id'])) {
                jsonResponse(false, [], 'Camera ID required', 400);
            }
            jsonResponse(true, ['camera_id' => $data['camera_id']], 'Recording started');
            break;
            
        case 'save_recording':
            // FIXED: Calculate times in PHP to avoid SQL type conversion errors
            if (!isset($_FILES['recording']) || !isset($_POST['camera_id'])) {
                error_log("save_recording: Missing file or camera_id");
                jsonResponse(false, [], 'Missing recording file or camera ID', 400);
            }
            
            $cameraId = (int)$_POST['camera_id'];
            $durationSeconds = isset($_POST['duration_seconds']) ? (int)$_POST['duration_seconds'] : 0;
            $file = $_FILES['recording'];
            
            error_log("save_recording: Camera={$cameraId}, Duration={$durationSeconds}, FileSize={$file['size']}");
            
            // Validate file upload
            if ($file['error'] !== UPLOAD_ERR_OK) {
                error_log("save_recording: Upload error {$file['error']}");
                jsonResponse(false, [], 'File upload error: ' . $file['error'], 400);
            }
            
            if ($file['size'] === 0) {
                error_log("save_recording: Empty file");
                jsonResponse(false, [], 'Empty file uploaded', 400);
            }
            
            // Generate filename and save file
            $filename = 'rec_cam' . $cameraId . '_' . time() . '.webm';
            $filepath = RECORDINGS_DIR . $filename;
            
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                error_log("save_recording: Failed to move file");
                jsonResponse(false, [], 'Failed to save file', 500);
            }
            
            // Calculate file size
            $fileSize = filesize($filepath);
            $fileSizeMB = round($fileSize / (1024 * 1024), 2);
            
            // Calculate duration if not provided
            if ($durationSeconds <= 0) {
                $durationSeconds = max(1, (int)($fileSize / 50000));
            }
            
            // FIXED: Calculate times in PHP instead of SQL
            $endTime = date('Y-m-d H:i:s');
            $startTime = date('Y-m-d H:i:s', strtotime("-{$durationSeconds} seconds"));
            
            error_log("save_recording: StartTime={$startTime}, EndTime={$endTime}, Duration={$durationSeconds}s");
            
            try {
                // Insert into database with pre-calculated times
                $stmt = $pdo->prepare("
                    INSERT INTO recordings 
                    (camera_id, file_name, file_path, file_size_mb, duration_seconds, start_time, end_time)
                    VALUES 
                    (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $result = $stmt->execute([
                    $cameraId,
                    $filename,
                    $filepath,
                    $fileSizeMB,
                    $durationSeconds,
                    $startTime,
                    $endTime
                ]);
                
                if (!$result) {
                    error_log("save_recording: Execute failed - " . print_r($stmt->errorInfo(), true));
                    @unlink($filepath);
                    jsonResponse(false, [], 'Database insert failed', 500);
                }
                
                $recordingId = $pdo->query("SELECT @@IDENTITY AS id")->fetch()['id'];
                error_log("save_recording: Success! ID={$recordingId}");
                
                jsonResponse(true, [
                    'recording_id' => $recordingId,
                    'filename' => $filename,
                    'size_mb' => $fileSizeMB,
                    'duration_seconds' => $durationSeconds,
                    'start_time' => $startTime,
                    'end_time' => $endTime
                ], 'Recording saved successfully');
                
            } catch (PDOException $e) {
                error_log("save_recording: DB Error - " . $e->getMessage());
                @unlink($filepath);
                jsonResponse(false, [], 'Database error: ' . $e->getMessage(), 500);
            }
            break;
            
        case 'get_recordings':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
            $stmt = $pdo->prepare("
                SELECT TOP (?) r.*, c.camera_name 
                FROM recordings r 
                INNER JOIN cameras c ON r.camera_id = c.id 
                ORDER BY r.start_time DESC
            ");
            $stmt->execute([$limit]);
            jsonResponse(true, ['recordings' => $stmt->fetchAll()]);
            break;
            
        case 'delete_recording':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['recording_id'])) {
                jsonResponse(false, [], 'Recording ID required', 400);
            }
            
            // Get file path before deleting
            $stmt = $pdo->prepare("SELECT file_path FROM recordings WHERE id = ?");
            $stmt->execute([$data['recording_id']]);
            $recording = $stmt->fetch();
            
            if ($recording) {
                // Delete file from disk
                if (file_exists($recording['file_path'])) {
                    @unlink($recording['file_path']);
                }
                
                // Delete from database
                $stmt = $pdo->prepare("DELETE FROM recordings WHERE id = ?");
                $stmt->execute([$data['recording_id']]);
                
                jsonResponse(true, [], 'Recording deleted');
            } else {
                jsonResponse(false, [], 'Recording not found', 404);
            }
            break;
        
        // ========================================
        // SNAPSHOT OPERATIONS
        // ========================================
        
        case 'save_snapshot':
            if (!isset($_FILES['snapshot']) || !isset($_POST['camera_id'])) {
                jsonResponse(false, [], 'Missing snapshot or camera ID', 400);
            }
            
            $cameraId = (int)$_POST['camera_id'];
            $file = $_FILES['snapshot'];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                jsonResponse(false, [], 'File upload error', 400);
            }
            
            $filename = 'snap_cam' . $cameraId . '_' . time() . '.jpg';
            $filepath = SNAPSHOTS_DIR . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Save snapshot reference in incidents
                $stmt = $pdo->prepare("
                    INSERT INTO incidents (camera_id, incident_type, severity, description, snapshot_path) 
                    VALUES (?, 'snapshot', 'low', 'Manual snapshot captured', ?)
                ");
                $stmt->execute([$cameraId, $filename]);
                
                jsonResponse(true, [
                    'filename' => $filename,
                    'path' => 'uploads/snapshots/' . $filename
                ], 'Snapshot saved');
            } else {
                jsonResponse(false, [], 'Failed to save snapshot', 500);
            }
            break;
        
        // ========================================
        // STATISTICS
        // ========================================
        
        case 'get_statistics':
            $stats = [];
            
            // Online cameras
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM cameras WHERE status = 'online'");
            $stats['online_cameras'] = (int)$stmt->fetch()['c'];
            
            // Total cameras
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM cameras");
            $stats['total_cameras'] = (int)$stmt->fetch()['c'];
            
            // Total incidents
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM incidents");
            $stats['total_incidents'] = (int)$stmt->fetch()['c'];
            
            // Incidents today
            $stmt = $pdo->query("
                SELECT COUNT(*) as c FROM incidents 
                WHERE CAST(timestamp AS DATE) = CAST(GETDATE() AS DATE)
            ");
            $stats['incidents_today'] = (int)$stmt->fetch()['c'];
            
            // Total recordings
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM recordings");
            $stats['total_recordings'] = (int)$stmt->fetch()['c'];
            
            // Total recording size
            $stmt = $pdo->query("SELECT ISNULL(SUM(file_size_mb), 0) as total FROM recordings");
            $stats['total_size_mb'] = round((float)$stmt->fetch()['total'], 2);
            
            // Total duration
            $stmt = $pdo->query("SELECT ISNULL(SUM(duration_seconds), 0) as total FROM recordings");
            $stats['total_duration_seconds'] = (int)$stmt->fetch()['total'];
            
            jsonResponse(true, ['statistics' => $stats]);
            break;
            
        case 'get_dashboard_stats':
            // Quick stats for dashboard
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM cameras WHERE status = 'online'");
            $onlineCameras = (int)$stmt->fetch()['c'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM incidents");
            $totalIncidents = (int)$stmt->fetch()['c'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM recordings");
            $totalRecordings = (int)$stmt->fetch()['c'];
            
            jsonResponse(true, [
                'online_cameras' => $onlineCameras,
                'total_incidents' => $totalIncidents,
                'total_recordings' => $totalRecordings
            ]);
            break;
        
        // ========================================
        // UTILITY OPERATIONS
        // ========================================
        
        case 'test_connection':
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM cameras");
            $count = $stmt->fetch()['c'];
            
            jsonResponse(true, [
                'cameras_count' => $count,
                'server_time' => date('Y-m-d H:i:s'),
                'database' => 'Connected',
                'php_version' => PHP_VERSION
            ], 'Connection successful');
            break;
            
        case 'cleanup_old_recordings':
            // Delete recordings older than specified days
            $daysToKeep = isset($_GET['days']) ? (int)$_GET['days'] : 30;
            
            $stmt = $pdo->prepare("
                SELECT file_path FROM recordings 
                WHERE start_time < DATEADD(day, -?, GETDATE())
            ");
            $stmt->execute([$daysToKeep]);
            $oldRecordings = $stmt->fetchAll();
            
            // Delete files
            $deletedCount = 0;
            foreach ($oldRecordings as $rec) {
                if (file_exists($rec['file_path'])) {
                    @unlink($rec['file_path']);
                    $deletedCount++;
                }
            }
            
            // Delete from database
            $stmt = $pdo->prepare("
                DELETE FROM recordings 
                WHERE start_time < DATEADD(day, -?, GETDATE())
            ");
            $stmt->execute([$daysToKeep]);
            
            jsonResponse(true, [
                'deleted_count' => $deletedCount
            ], "Cleaned up recordings older than {$daysToKeep} days");
            break;
        
        // ========================================
        // DEFAULT - INVALID ACTION
        // ========================================
        
        default:
            jsonResponse(false, [], 'Invalid action: ' . ($action ?: 'none provided'), 400);
    }
    
} catch (PDOException $e) {
    error_log("API PDO Error: " . $e->getMessage());
    jsonResponse(false, [], 'Database error occurred', 500);
    
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    jsonResponse(false, [], $e->getMessage(), 500);
}
?>
