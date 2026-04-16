<?php
session_start();
require_once '../connection/database.php';

$db = new Database();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = 'user'; // Default role for new signups

    // Check if username already exists
    $check = $db->conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);

    if ($check->rowCount() > 0) {
        $error = "Username already taken!";
    } else {
        $query = "INSERT INTO users (username, password, role) VALUES (:u, :p, :r)";
        $stmt = $db->conn->prepare($query);
        if ($stmt->execute([':u' => $username, ':p' => $password, ':r' => $role])) {
            header("Location: login.php?success=1");
            exit();
        } else {
            $error = "Registration failed. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>IM ComParts | Register</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* Reusing styles from login for consistency */
        body {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: url('../image/background.png') no-repeat center/cover;
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
        }

        .auth-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            width: 350px;
            text-align: center;
        }

        .auth-card h2 {
            color: #2c3e50;
            margin-bottom: 25px;
        }

        .btn-reg {
            width: 90%;
            padding: 12px;
            background: #2ecc71;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-reg:hover {
            background: #27ae60;
        }

        .toggle-link {
            margin: 20px;
            font-size: 0.9rem;
            color: #7f8c8d;
        }

        .toggle-link a {
            color: #2ecc71;
            text-decoration: none;
            font-weight: bold;
        }

        .error {
            color: #e74c3c;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

    <div class="login-container">
        <form method="POST" class="login-form">
            <h2>Create Account</h2>
            <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
         
            <div class="form-group">
                <input type="text" name="username" placeholder="Choose Username" required>
                <input type="password" name="password" placeholder="Create Password" required>
            </div>
            <button type="submit" name="register" class="btn-reg">Sign Up</button>
            <div class="toggle-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
        </form>
        
    </div>

</body>

</html>