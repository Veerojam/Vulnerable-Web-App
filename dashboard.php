<?php
session_start();

// Check if user is logged in, else redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Get db config and connection
require_once 'config.php';
$conn = getDBConnection();

// Handle file upload if file was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $filename = uniqid() . '_' . basename($file['name']);
    $upload_dir = '/var/www/html/uploads/';
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        die("Upload failed");
    }
    
    $upload_path = $upload_dir . $filename;
    
    // Move uploaded file to permanent location and record in database
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        $stmt = $conn->prepare("INSERT INTO files (user_id, filename, original_filename, mime_type, file_size) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isssi", $_SESSION['user_id'], $filename, $file['name'], $file['type'], $file['size']);
        $stmt->execute();
        $stmt->close();

        // INTENTIONALLY VULNERABLE (lab): if a .zip is uploaded, extract it by
        // concatenating each archive entry name onto the target directory with no
        // path validation -> Zip Slip (entries like ../../x escape the upload dir).
        if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'zip') {
            $zip = new ZipArchive;
            if ($zip->open($upload_path) === TRUE) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    $dest = $upload_dir . $entryName; // unsanitized -> traversal
                    $destDir = dirname($dest);
                    if (!is_dir($destDir)) {
                        @mkdir($destDir, 0777, true);
                    }
                    file_put_contents($dest, $zip->getFromIndex($i));
                }
                $zip->close();
            }
        }
    } else {
        die("Failed to move uploaded file");
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>File Upload Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .upload-form {
            margin-bottom: 20px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .file-list {
            margin-top: 20px;
        }
        .file-item {
            padding: 10px;
            border: 1px solid #ddd;
            margin-bottom: 10px;
            border-radius: 3px;
        }
        .file-item button {
            margin-left: 10px;
        }
        .sort-controls {
            margin-bottom: 20px;
        }
        .logout-btn {
            padding: 8px 15px;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            text-decoration: none;
        }
        .logout-btn:hover {
            background-color: #c82333;
        }
    </style>
    <!-- Reference the JS file for file management functionality -->
    <script src="dashboard.js"></script>
</head>
<body>
    <div class="container">
        <!-- Display the welcome message -->
        <?php
        echo '<div style="font-size:1.2em; margin-bottom:10px;">Welcome, ' . (isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'user') . '!</div>';
        ?>
        <div class="header">
            <h1>File Upload Dashboard</h1>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
        
        <div class="upload-form">
            <h2>Upload New File</h2>
            <form method="post" enctype="multipart/form-data">
                <input type="file" name="file" required>
                <input type="submit" value="Upload">
            </form>
        </div>

        <!-- File sorting controls -->
        <div class="sort-controls">
            <label for="sortBy">Sort by:</label>
            <select id="sortBy" onchange="sortFiles()">
                <option value="original_filename">Name</option>
                <option value="upload_time">Date</option>
                <option value="file_size">Size</option>
            </select>
        </div>

        <!-- Container for the list of files (populated by JavaScript) -->
        <div class="file-list" id="fileList">
        </div>
    </div>
</body>
</html> 