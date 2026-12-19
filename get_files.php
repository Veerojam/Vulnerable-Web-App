<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

// Get db config and connection
require_once 'config.php';
$conn = getDBConnection();

// INTENTIONALLY VULNERABLE (lab): the 'sort' parameter is concatenated directly
// into the ORDER BY clause with no whitelist/validation -> SQL injection.
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'original_filename';

$query = "SELECT id, original_filename, mime_type, file_size, upload_time
          FROM files
          WHERE user_id = ?
          ORDER BY " . $sort_by;

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

$files = [];
while ($row = $result->fetch_assoc()) {
    $files[] = $row;
}

header('Content-Type: application/json');
echo json_encode($files);

$stmt->close();
$conn->close(); 