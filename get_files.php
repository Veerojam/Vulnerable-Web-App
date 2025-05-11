<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

// Get db config and connection
require_once 'config.php';
$conn = getDBConnection();

$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'original_filename';
$allowed_sorts = ['original_filename', 'upload_time', 'file_size'];

if (!in_array($sort_by, $allowed_sorts)) {
    $sort_by = 'original_filename';
}

$order_direction = 'ASC';
if ($sort_by === 'upload_time' || $sort_by === 'file_size') {
    $order_direction = 'DESC';
}

$query = "SELECT id, original_filename, mime_type, file_size, upload_time 
          FROM files 
          WHERE user_id = ? 
          ORDER BY " . $sort_by . " " . $order_direction;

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