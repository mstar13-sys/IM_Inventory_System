<?php
session_start();
require_once '../connection/database.php';

$db = new Database();
$db->conn;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Prepare and execute query to check credentials
    $query = "SELECT * FROM users WHERE username = :username AND password = :password";
    $stmt = $db->conn->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':password', $password);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user['role'] === 'admin') {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['username'] = $username;
            header("Location: index.php");
            exit();
        } else {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['username'] = $username;
            header("Location: user_page.php");
            exit();
        }
    } else {
        $login_error = 'Invalid username or password';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IM ComParts | Login</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-image: url('../image/background.png');
            background-size: cover;
            background-position: center;
        }

        .btn:hover {
            background: #2980b9;
        }

        .toggle-link {
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: #7f8c8d;
        }

        .toggle-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: bold;
        }
        .login-container{
            flex-direction: column;
        }
    </style>
</head>

<body>


    <div class="login-container">
        <form class="login-form" method="POST">
            <h2>Login</h2>
            <?php
            if (isset($login_error)) {
                echo '<div class="error">' . $login_error . '</div>';
            }
            ?>
            <div class="form-group">
                <input type="text" name="username" required placeholder="Enter Username">
                <input type="password" name="password" required placeholder="Enter Password">
            </div>
            <button type="submit" name="login" class="btn">Login</button>
            <div class="toggle-link">
                Don't have an account? <a href="registration.php">Register here</a>
            </div> 
        </form>
        
    </div>

</body>

</html>