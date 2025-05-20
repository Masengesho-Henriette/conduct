<?php
require_once 'db_connect.php';

// Fetch classes and sort them
$classes = [];
$result = $conn->query("SELECT DISTINCT class FROM students");
while ($row = $result->fetch_assoc()) {
    $classes[] = htmlspecialchars($row['class']);
}

// Custom sorting function
usort($classes, function($a, $b) {
    // Extract level (S or L) and number
    preg_match('/([SL])(\d+)/i', $a, $matchA);
    preg_match('/([SL])(\d+)/i', $b, $matchB);
    
    $levelA = strtoupper($matchA[1] ?? '');
    $numA = isset($matchA[2]) ? (int)$matchA[2] : 0;
    $levelB = strtoupper($matchB[1] ?? '');
    $numB = isset($matchB[2]) ? (int)$matchB[2] : 0;

    // Prioritize S1-S6, then L3-L4
    if ($levelA === 'S' && $levelB === 'S') {
        if ($numA === $numB) {
            return strcmp($a, $b); // Alphabetical within same number
        }
        return $numA - $numB; // Sort by number
    }
    if ($levelA === 'L' && $levelB === 'L') {
        if ($numA === $numB) {
            return strcmp($a, $b); // Alphabetical within same number
        }
        return $numA - $numB; // Sort by number
    }
    if ($levelA === 'S' && $levelB === 'L') return -1; // S before L
    if ($levelA === 'L' && $levelB === 'S') return 1;  // L after S
    
    // If no S/L pattern, sort alphabetically
    return strcmp($a, $b);
});
?>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3>Classes</h3>
        <button class="sidebar-toggle" aria-label="Toggle sidebar">
            <span class="toggle-icon"></span>
        </button>
    </div>
    <ul class="class-list" role="navigation">
        <?php
        if (!empty($classes)) {
            foreach ($classes as $class) {
                $active = (isset($_GET['class']) && $_GET['class'] === $class) ? 'active' : '';
                echo "<li><a href='?class=$class' class='class-link $active' role='link'>$class</a></li>";
            }
        } else {
            echo "<li>No classes found</li>";
        }
        ?>
    </ul>
</div>

<style>
/* Dark Theme Sidebar Styling */
.sidebar {
    width: 100%;
    max-width: 250px;
    background-color: #34495e;
    padding: 20px;
    position: fixed;
    top: 0; /* No space between header and sidebar */
    margin-top: 0; /* Ensure no margin above sidebar */
    transition: transform 0.3s ease-in-out;
    z-index: 1000;
    color: #ffffff; /* White text for visibility */
    box-shadow: 2px 0 5px rgba(0,0,0,0.5);
    margin-top:6.1%;
    height: 100%;:
}

.sidebar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.sidebar h3 {
    margin: 0;
    font-size: 1.5rem;
    color: #ffffff;
}

.class-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.class-list li {
    margin-bottom: 10px;
}

.class-link {
    display: block;
    padding: 10px;
    text-decoration: none;
    color: #ffffff; /* White links for visibility */
    border-radius: 5px;
    transition: background-color 0.2s;
}

.class-link:hover {
    background-color: #333333; /* Dark gray on hover */
}

.class-link.active {
    background-color: #007bff; /* Blue for active class */
    color: #ffffff;
}

.sidebar-toggle {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 10px;
}

.toggle-icon {
    display: block;
    width: 24px;
    height: 2px;
    background-color: #ffffff;
    position: relative;
}

.toggle-icon::before,
.toggle-icon::after {
    content: '';
    position: absolute;
    width: 24px;
    height: 2px;
    background-color: #ffffff;
    left: 0;
}

.toggle-icon::before {
    top: -8px;
}

.toggle-icon::after {
    top: 8px;
}

.sidebar-open .toggle-icon {
    background: transparent;
}

.sidebar-open .toggle-icon::before {
    transform: rotate(45deg);
    top: 0;
}

.sidebar-open .toggle-icon::after {
    transform: rotate(-45deg);
    top: 0;
}

/* Responsive Design for Mobile */
@media (max-width: 768px) {
    .sidebar {
        max-width: 100%;
        transform: translateX(-100%);
        position: fixed;
        top: 60px; /* Adjust based on header height */
        left: 0;
        height: calc(100vh - 60px);
        margin-top:13%;
    }

    .sidebar-open .sidebar {
        transform: translateX(0);
    }

    .sidebar-toggle {
        display: block;
    }
}

/* Accessibility */
.class-link:focus {
    outline: 2px solid #007bff;
    outline-offset: 2px;
}
</style>

<script>
// Sidebar toggle for mobile
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const toggleButton = document.querySelector('.sidebar-toggle');
    
    toggleButton.addEventListener('click', () => {
        sidebar.classList.toggle('sidebar-open');
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !toggleButton.contains(e.target)) {
            sidebar.classList.remove('sidebar-open');
        }
    });
});
</script>