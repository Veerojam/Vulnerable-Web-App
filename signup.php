<?php
// Get db config and connection
require_once 'config.php';
$conn = getDBConnection();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm'];

    // Check that the fields arent empty
    if (empty($username) || empty($password) || empty($confirm)) {
        $errors[] = "All fields are required.";
        // Check for the passwords to match
    } elseif ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "Username already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->bind_param("ss", $username, $hashed);
            if ($stmt->execute()) {
                echo "Registration successful. <a href='index.php'>Login here</a>.";
                $conn->close();
                exit;
            } else {
                $errors[] = "Error creating user.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sign Up</title>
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
            margin-bottom: 20px;
            white-space: nowrap;
            position: absolute;
            top: -60px;
            left: 50%;
            transform: translateX(-50%);
        }
        .welcome-text h1 {
            font-size: 24px;
            margin: 0;
        }
        .welcome-text p {
            margin: 5px 0 0 0;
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
            <h1>Create an Account</h1>
            <p>Please fill in your details below.</p>
        </div>
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="confirm">Confirm Password:</label>
            <input type="password" id="confirm" name="confirm" required>
        </div>
        <div class="button-group">
            <input type="submit" value="Register">
            <input type="button" value="Back to Login" onclick="window.location.href='index.php'" style="margin-left: 10px;">
        </div>
        <?php if ($errors): ?>
            <div>
                <?php foreach ($errors as $error) echo "<p>$error</p>"; ?>
            </div>
        <?php endif; ?>
    </form>
</body>
</html>
