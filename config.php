<?php
/**
 * config.php - Configuration File
 * Exam Monitoring System - Clean Build
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_log("Config loaded at " . date('Y-m-d H:i:s'));

// Database settings - Windows Authentication
define('DB_SERVER', 'localhost\SQLEXPRESS'); // Change to 'localhost' if using default instance
define('DB_NAME', 'exam_monitoring_system');

// File paths
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('SNAPSHOTS_DIR', UPLOAD_DIR . 'snapshots/');
define('RECORDINGS_DIR', UPLOAD_DIR . 'recordings/');

// Create directories if they don't exist
if (!file_exists(SNAPSHOTS_DIR)) {
    @mkdir(SNAPSHOTS_DIR, 0777, true);
    error_log("Created directory: " . SNAPSHOTS_DIR);
}
if (!file_exists(RECORDINGS_DIR)) {
    @mkdir(RECORDINGS_DIR, 0777, true);
    error_log("Created directory: " . RECORDINGS_DIR);
}

/**
 * Get database connection (singleton pattern)
 */
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "sqlsrv:Server=" . DB_SERVER . ";Database=" . DB_NAME;
            $pdo = new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8
            ]);
            error_log("Database connected successfully");
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Cannot connect to database. Check config.php settings.");
        }
    }
    
    return $pdo;
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}

/**
 * Sanitize output
 */
function h($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>
