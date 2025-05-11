<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

// Get db config and connection
require_once 'config.php';
$conn = getDBConnection();

if (!isset($_POST['id'])) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'File ID not provided']));
}

$file_id = $_POST['id'];

// First get the filename to delete the actual file
$stmt = $conn->prepare("SELECT filename FROM files WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $file_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    exit(json_encode(['success' => false, 'message' => 'File not found']));
}

$file = $result->fetch_assoc();
$filename = $file['filename'];

// Delete from database
$stmt = $conn->prepare("DELETE FROM files WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $file_id, $_SESSION['user_id']);
$success = $stmt->execute();

if ($success) {
    // Delete the actual file
    $filepath = 'uploads/' . $filename;
    if (file_exists($filepath)) {
        unlink($filepath);
    }
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to delete file']);
}

$stmt->close();
$conn->close(); 