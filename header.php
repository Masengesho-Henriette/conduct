<?php
include 'db_connect.php';

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Discipline Management</title>
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-z3gLpd7yknf1YoNbCzqRKc4qyor8gaKU1qmn+CShxbuBusANI9QpRohGBreCFkKxLhei6S9CQXFEbbKuqLg0DA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        /* Reset default styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f9;
            color: #333;
            line-height: 1.6;
        }

        /* Header Styles */
        .header {
            background-color: #2c3e50;
            color: #fff;
            padding: 1rem 0;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .header-content h1 {
            font-size: 1.8rem;
            font-weight: 600;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: #fff;
            font-size: 1.5rem;
            cursor: pointer;
            display: none;
            outline: none;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info span {
            font-size: 1rem;
            font-weight: 500;
        }

        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background-color 0.3s;
            color: #fff;
        }

        .btn-login {
            background-color: #3498db;
        }

        .btn-login:hover {
            background-color: #2980b9;
        }

        .btn-register {
            background-color: #2ecc71;
        }

        .btn-register:hover {
            background-color: #27ae60;
        }

        .btn-logout {
            background-color: #e74c3c;
        }

        .btn-logout:hover {
            background-color: #c0392b;
        }

        /* Layout for Sidebar and Main Content */
        .layout {
            display: flex;
            min-height: calc(100vh - 60px);
            margin-top: 60px; /* Offset for fixed header */
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background-color: #34495e;
            color: #fff;
            padding: 1rem;
            transition: transform 0.3s ease;
        }

        .sidebar a {
            display: block;
            color: #fff;
            text-decoration: none;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .sidebar a:hover {
            background-color: #2c3e50;
        }

        /* Button Styles for Main Content */
        .btn-primary {
            background-color: #3498db;
            color: #fff;
        }

        .btn-primary:hover {
            background-color: #2980b9;
        }

        .btn-secondary {
            background-color: #7f8c8d;
            color: #fff;
        }

        .btn-secondary:hover {
            background-color: #6d7273;
        }

        .btn-danger {
            background-color: #e74c3c;
            color: #fff;
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        /* Table Styles */
        .student-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-top: 1rem;
        }

        .student-table th, .student-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .student-table th {
            background-color: #3498db;
            color: #fff;
        }

        .student-table tr:hover {
            background-color: #f9f9f9;
        }

        /* Modal and Overlay Styles */
        .modal, .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .modal-content, .overlay-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 1.5rem;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
            position: relative;
        }

        .close, .close-modal, .close-overlay {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 1.5rem;
            cursor: pointer;
            color: #333;
        }

        .close:hover, .close-modal:hover, .close-overlay:hover {
            color: #e74c3c;
        }

        /* Form Styles */
        .form-grid {
            display: grid;
            gap: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.3rem;
            font-weight: 500;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        /* Error and Success Messages */
        .error, .success {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 5px;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        /* Action Dots */
        .action-dots {
            font-size: 1.2rem;
            padding: 0.3rem 0.6rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
            }

            .sidebar {
                position: fixed;
                top: 60px;
                left: 0;
                height: calc(100vh - 60px);
                transform: translateX(-100%);
                z-index: 999;
            }

            .sidebar-open .sidebar {
                transform: translateX(0);
            }

            .header-content h1 {
                font-size: 1.4rem;
                margin-left:0;
            }
            


            .user-info {
                gap: 0.5rem;
            }

            .btn {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
                float:left;
            }

            /* Responsive Table */
            .student-table, .student-table thead, .student-table tbody, .student-table th, .student-table td, .student-table tr {
                display: block;
            }

            .student-table thead {
                display: none;
            }

            .student-table tr {
                margin-bottom: 1rem;
                border-bottom: 2px solid #ddd;
            }

            .student-table td {
                display: flex;
                justify-content: space-between;
                padding: 0.5rem;
                position: relative;
                border: none;
            }

            .student-table td::before {
                content: attr(data-label);
                font-weight: bold;
                width: 40%;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <button class="sidebar-toggle" aria-label="Toggle Sidebar"><i class="fas fa-bars"></i></button>
            <h1>Discipline sorter</h1>
            <div class="user-info">
                <?php
                if (isset($_SESSION['user_id'])) {
                    echo '<span>Welcome, ' . htmlspecialchars($_SESSION['username'] ?? 'User') . '</span>';
                    echo '<a href="logout.php" class="btn btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>';
                } else {
                    echo '<a href="login.php" class="btn btn-login"><i class="fas fa-sign-in-alt"></i> Login</a>';
                    echo '<a href="register.php" class="btn btn-register"><i class="fas fa-user-plus"></i> Register</a>';
                }
                ?>
            </div>
        </div>
    </div>
    <div class="layout">
        <?php include_once 'sidebar.php'; ?>
        <div class="main-content">
            <!-- Main content goes here -->
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        document.addEventListener('DOMContentLoaded', () => {
            const toggleBtn = document.querySelector('.sidebar-toggle');
            const sidebar = document.querySelector('.sidebar');
            if (toggleBtn && sidebar) {
                toggleBtn.addEventListener('click', () => {
                    sidebar.parentElement.classList.toggle('sidebar-open'); // Toggle the parent .layout
                    console.log('Toggle button clicked, sidebar open:', sidebar.parentElement.classList.contains('sidebar-open'));
                });

                // Close sidebar when clicking outside on mobile
                document.addEventListener('click', (e) => {
                    if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                        sidebar.parentElement.classList.remove('sidebar-open');
                    }
                });
            } else {
                console.error('Toggle button or sidebar not found');
            }
        });
    </script>
</body>
</html>