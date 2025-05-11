<?php

// Get db config and connection
require_once 'config.php';
$conn = getDBConnection();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Check that the fields arent empty
    if (empty($username) || empty($password)) {
        $errors[] = "All fields are required.";
    } else {
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Login successful
                session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $username;
                header("Location: dashboard.php");
                exit;
            } else {
                $errors[] = "Invalid password.";
            }
        } else {
            $errors[] = "Username not found.";
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Welcome</title>
    <style>
        form {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 300px;
            padding: 20px;
        }
        .welcome-text {
            text-align: center;
            margin-bottom: 30px;
            white-space: nowrap;
            position: absolute;
            top: -70px;
            left: 50%;
            transform: translateX(-50%);
        }
        .welcome-text h1 {
            font-size: 24px;
            margin: 0;
        }
        .welcome-text p {
            margin: 15px 0 0 0;
        }
        .button-group {
            margin-top: 10px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .form-group input {
            width: 100%;
            padding: 5px;
            box-sizing: border-box;
        }
    </style>
</head>
<body>
    <form method="POST">
        <div class="welcome-text">
            <h1>Welcome to our file hosting platform!</h1>
            <p>Please login to continue.</p>
        </div>
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="button-group">
            <input type="submit" value="Login">
            <input type="button" value="Sign up" onclick="window.location.href='signup.php'" style="margin-left: 10px;">
        </div>
        <?php if ($errors): ?>
            <div>
                <?php foreach ($errors as $error) echo "<p>$error</p>"; ?>
            </div>
        <?php endif; ?>
    </form>
</body>
</html> 
