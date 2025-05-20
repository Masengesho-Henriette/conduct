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

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_username = trim($_POST['username'] ?? '');
    $input_password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $role = 'staff'; // Default role

    if (empty($input_username) || empty($input_password) || empty($confirm_password)) {
        $errors[] = 'All fields are required.';
    } elseif ($input_password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    } elseif (strlen($input_password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$input_username]);
        if ($stmt->fetch()) {
            $errors[] = 'Username already exists.';
        } else {
            // Insert new user
            $hashed_password = password_hash($input_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            try {
                $stmt->execute([$input_username, $hashed_password, $role]);
                header("Location: login.php");
                exit();
            } catch (PDOException $e) {
                $errors[] = 'Registration failed: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Student Discipline System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #1a1a1a;
            color: #e0e0e0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
             background-color:rgb(106, 137, 150);
        }

        .container {
            display: flex;
            flex: 1;
            margin-top: 0;
        }

        main {
            flex: 1;
            padding: 15px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .register-card {
            background-color: #2c2c2c;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.5);
            max-width: 400px;
            width: 100%;
            margin-top:-40%;
        }

        .register-card h2 {
            text-align: center;
            color: #ffffff;
            margin-bottom: 15px;
            font-size: 22px;
        }

        .error {
            background-color: #ff4d4d;
            color: #ffffff;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 10px;
            font-size: 14px;
            text-align: center;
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

        /* General mobile adjustments */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                margin-top: 0;
            }

            .register-card {
                margin-top: -105%;
                padding: 15px;
            }

            .register-card h2 {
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
            .register-card {
                margin-top: -108%;
                max-width: 300px;
            }

            .register-card h2 {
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
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="container">
        <?php include 'sidebar.php'; ?>
        <main>
            <div class="register-card">
                <h2>Register</h2>
                <?php if (!empty($errors)): ?>
                    <div class="error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="register.php" class="register-form">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" name="username" id="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                    <button type="submit">Register</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>