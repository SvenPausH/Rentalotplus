<?php
/**
 * AJAX Endpoint for fetching booked dates
 * Lightweight implementation without full Joomla bootstrap
 */

header('Content-Type: application/json');

try {
    // Config-Datei finden (3 Ebenen hoch)
    $configFile = dirname(__DIR__, 3) . '/configuration.php';  // <- 3 statt 4!
    
    if (!file_exists($configFile)) {
        throw new Exception("Configuration file not found");
    }
    
    $configContent = file_get_contents($configFile);
    
    // Extrahiere DB-Werte mit Regex
    preg_match('/public \$host = \'([^\']+)\';/', $configContent, $host);
    preg_match('/public \$user = \'([^\']+)\';/', $configContent, $user);
    preg_match('/public \$password = \'([^\']+)\';/', $configContent, $pass);
    preg_match('/public \$db = \'([^\']+)\';/', $configContent, $db);
    preg_match('/public \$dbprefix = \'([^\']+)\';/', $configContent, $prefix);
    
    $dbHost = $host[1] ?? 'localhost';
    $dbUser = $user[1] ?? '';
    $dbPass = $pass[1] ?? '';
    $dbName = $db[1] ?? '';
    $dbPrefix = $prefix[1] ?? 'jos_';
    
    // DB-Verbindung
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed");
    }
    
    $unit_id = isset($_GET['unit_id']) ? (int)$_GET['unit_id'] : 
               (isset($_POST['unit_id']) ? (int)$_POST['unit_id'] : 0);
    
    if (!$unit_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No unit ID provided']);
        exit;
    }
    
    $sql = "SELECT DATE(date_from) as date_from, DATE(date_to) as date_to 
            FROM {$dbPrefix}rentalot_plus_bookings 
            WHERE unit_id = ? 
            AND state IN (1, 2)
            AND date_to >= CURDATE()
            AND date_from <= DATE_ADD(CURDATE(), INTERVAL 12 MONTH)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $unit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $booked_dates = array();
    $booked_ranges = array();
    
    while ($row = $result->fetch_assoc()) {
        $booked_ranges[] = [
            'check_in' => $row['date_from'],
            'check_out' => $row['date_to']
        ];
        
        $current = strtotime($row['date_from']);
        $end = strtotime($row['date_to']);
        
        while ($current <= $end) {
            $booked_dates[] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }
    }
    
    $booked_dates = array_unique($booked_dates);
    $booked_dates = array_values($booked_dates);
    
    echo json_encode([
        'success' => true,
        'dates' => $booked_dates,
        'ranges' => $booked_ranges,
        'unit_id' => $unit_id,
        'count' => count($booked_dates)
    ]);
    
    $conn->close();
    
} catch (Exception $e) {
    error_log("ajax_bookings.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}