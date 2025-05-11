<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Get db config and connection
require_once 'config.php';
$conn = getDBConnection();

if (!isset($_GET['id'])) {
    die("File ID not provided");
}

$file_id = $_GET['id'];

$stmt = $conn->prepare("SELECT filename, original_filename, mime_type FROM files WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $file_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("File not found");
}

$file = $result->fetch_assoc();
$filepath = 'uploads/' . $file['filename'];

if (!file_exists($filepath)) {
    die("File not found on server");
}

// Set headers for download
header('Content-Type: ' . $file['mime_type']);
header('Content-Disposition: attachment; filename="' . $file['original_filename'] . '"');
header('Content-Length: ' . filesize($filepath));

// Output file
readfile($filepath);

$stmt->close();
$conn->close(); 