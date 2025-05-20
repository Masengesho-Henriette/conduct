<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: index.php");
        exit();
    } elseif ($_SESSION['role'] === 'staff') {
        header("Location: home.php");
        exit();
    }
}

// Database connection settings
$host = '127.0.0.1';
$port = '3307';
$dbname = 'student_discipline';
$username = 'root'; // Adjust if different
$password = ''; // Adjust if different

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_username = trim($_POST['username']);
    $input_password = $_POST['password'];

    // Basic input validation
    if (empty($input_username) || empty($input_password)) {
        $error = "Please fill in all fields.";
    } else {
        // Prepare SQL statement to prevent SQL injection
        $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->execute([$input_username]);
        $user = $stmt->fetch();

        if ($user && password_verify($input_password, $user['password'])) {
            // Successful login
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Redirect based on role
            if ($user['role'] === 'admin') {
                header("Location: index.php");
            } elseif ($user['role'] === 'staff') {
                header("Location: home.php");
            } else {
                $error = "Invalid role assigned to user.";
            }
            exit();
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Discipline System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color:rgb(106, 137, 150);
            color: #e0e0e0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .container {
            display: flex;
            flex: 1;
            margin-top: -40%; 
        }

        main {
            flex: 1;
            padding: 15px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .login-card {
            background-color: #2c2c2c;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.5);
            max-width: 400px;
            width: 100%;
            margin-top:-0.8%; /* Adjusted for desktop */
        }

        .login-card h2 {
            text-align: center;
            color: #ffffff;
            margin-bottom: 15px;
            font-size: 22px;
        }

        .error {
            color: #ff4d4d;
            text-align: center;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-group label {
            display: block;
            color: #b0b0b0;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .form-group input {
            width: 100%;
            padding: 8px;
            background-color: #3a3a3a;
            border: 1px solid #555;
            border-radius: 4px;
            color: #e0e0e0;
            font-size: 14px;
            transition: border-color 0.2s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #1e90ff;
            box-shadow: 0 0 5px rgba(30, 144, 255, 0.3);
        }

        button {
            width: 100%;
            padding: 10px;
            background-color: #1e90ff;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        button:hover {
            background-color: #1565c0;
        }

        .register-link {
            text-align: center;
            margin-top: 12px;
            font-size: 13px;
            color: #b0b0b0;
        }

        .register-link a {
            color: #1e90ff;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        /* General mobile adjustments */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                margin-top: 0; /* Removed negative margin */
            }

            .login-card {
                margin-top: 15%; /* Reduced for mobile */
                padding: 15px;
            }

            .login-card h2 {
                font-size: 20px;
            }

            .form-group input {
                font-size: 13px;
                padding: 7px;
            }

            button {
                font-size: 13px;
                padding: 9px;
            }
        }

        /* iPhone 5 specific adjustments (320px width) */
        @media (max-width: 360px) {
            .login-card {
                margin-top: -108%; 
                max-width: 300px;
            }

            .login-card h2 {
                font-size: 18px;
            }

            .error {
                font-size: 12px;
            }

            .form-group label {
                font-size: 12px;
            }

            .form-group input {
                font-size: 12px;
                padding: 6px;
            }

            button {
                font-size: 12px;
                padding: 8px;
            }

            .register-link {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="container">
        <?php include 'sidebar.php'; ?>
        <main>
            <div class="login-card">
                <h2>Login</h2>
                <?php if (isset($error)): ?>
                    <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <form method="post" action="login.php">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit">Login</button>
                </form>
                <p class="register-link">
                    Don't have an account? <a href="register.php">Register here</a>
                </p>
            </div>
        </main>
    </div>
</body>
</html>