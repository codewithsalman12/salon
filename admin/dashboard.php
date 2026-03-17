<?php
require_once '../config/auth.php';
require_once '../config/db.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['admin']);

$pdo = Database::getInstance();

// Get statistics
$stats = [
    'total_appointments' => 0,
    'total_revenue' => 0,
    'total_customers' => 0,
    'total_stylists' => 0
];

try {
    // Total appointments
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments");
    $stats['total_appointments'] = $stmt->fetch()['count'];
    
    // Total revenue (assuming appointments have price column)
    $stmt = $pdo->query("SELECT SUM(price) as total FROM appointments WHERE status = 'completed'");
    $stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;
    
    // Total customers
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM customers");
    $stats['total_customers'] = $stmt->fetch()['count'];
    
    // Total stylists
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'stylist'");
    $stats['total_stylists'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    // Handle error
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Luxury Salon</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --header-height: 70px;
            --primary: #8A6FDF;
            --secondary: #FF8A8C;
            --accent: #FFD166;
            --dark: #2D3047;
            --light: #F8F9FA;
            --gray: #6C757D;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--dark);
            color: white;
            position: fixed;
            height: 100vh;
            padding: 1.5rem 0;
            transition: all 0.3s ease;
        }
        
        .logo {
            padding: 0 1.5rem 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 1.5rem;
        }
        
        .logo h2 {
            font-size: 1.5rem;
        }
        
        .logo span {
            color: var(--accent);
        }
        
        .sidebar-nav {
            list-style: none;
        }
        
        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.8rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left: 4px solid var(--accent);
        }
        
        .sidebar-nav i {
            margin-right: 1rem;
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
        }
        
        /* Header */
        .top-header {
            background: white;
            height: var(--header-height);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), #7B5DC9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            padding: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-info h3 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .stat-info p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Recent Activity */
        .content-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin: 0 2rem 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .section-title {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: var(--dark);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            text-align: left;
            padding: 1rem;
            background: var(--light);
            color: var(--dark);
            font-weight: 600;
            border-bottom: 2px solid #e9ecef;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .logo h2,
            .sidebar-nav span {
                display: none;
            }
            
            .sidebar-nav a {
                justify-content: center;
                padding: 1rem;
            }
            
            .sidebar-nav i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <h2>Elegance<span>SALON</span></h2>
            <small style="font-size: 0.8rem; opacity: 0.7;">Admin Panel</small>
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> <span>Users</span></a></li>
            <li><a href="services.php"><i class="fas fa-spa"></i> <span>Services</span></a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
            <li><a href="../change-password.php"><i class="fas fa-lock"></i> <span>Change Password</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="top-header">
            <h1>Admin Dashboard</h1>
            <div class="user-info">
                <div class="user-avatar">
                    <?php 
                    $user = Auth::getUser();
                    echo strtoupper(substr($user['name'], 0, 1)); 
                    ?>
                </div>
                <div>
                    <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                    <small style="display: block; color: var(--gray);">Administrator</small>
                </div>
            </div>
        </header>
        
        <!-- Stats Section -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_appointments']; ?></h3>
                    <p>Total Appointments</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <h3>$<?php echo number_format($stats['total_revenue'], 0); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_customers']; ?></h3>
                    <p>Total Customers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-cut"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_stylists']; ?></h3>
                    <p>Total Stylists</p>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="content-section">
            <div class="section-title">
                <h3>Quick Actions</h3>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <a href="setup-stylist-passwords.php" style="text-decoration: none; color: inherit;">
                    <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 20px; border-radius: 10px; cursor: pointer; transition: all 0.3s; text-align: center;">
                        <i class="fas fa-key" style="font-size: 32px; margin-bottom: 10px; display: block;"></i>
                        <h4 style="margin-bottom: 5px;">Setup Stylist Passwords</h4>
                        <p style="font-size: 12px; opacity: 0.9;">Set up login credentials for stylists</p>
                    </div>
                </a>
                <a href="users.php" style="text-decoration: none; color: inherit;">
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; cursor: pointer; transition: all 0.3s; text-align: center;">
                        <i class="fas fa-users" style="font-size: 32px; margin-bottom: 10px; display: block;"></i>
                        <h4 style="margin-bottom: 5px;">Manage Users</h4>
                        <p style="font-size: 12px; opacity: 0.9;">View and manage all staff members</p>
                    </div>
                </a>
            </div>
        </div>
        
        <!-- Recent Appointments -->
        <div class="content-section">
            <div class="section-title">
                <h3>Recent Appointments</h3>
                <a href="appointments.php" style="color: var(--primary); text-decoration: none; font-size: 0.9rem;">View All</a>
            </div>
            
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Stylist</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    try {
                        $stmt = $pdo->query("
                            SELECT a.*, c.name as customer_name, s.name as service_name, u.name as stylist_name 
                            FROM appointments a
                            LEFT JOIN customers c ON a.customer_id = c.id
                            LEFT JOIN services s ON a.service_id = s.id
                            LEFT JOIN users u ON a.stylist_id = u.id
                            ORDER BY a.date DESC, a.time DESC
                            LIMIT 5
                        ");
                        
                        while ($row = $stmt->fetch()) {
                            $statusClass = '';
                            switch ($row['status']) {
                                case 'confirmed': $statusClass = 'status-confirmed'; break;
                                case 'pending': $statusClass = 'status-pending'; break;
                                case 'cancelled': $statusClass = 'status-cancelled'; break;
                            }
                            
                            echo "<tr>";
                            echo "<td>#" . htmlspecialchars($row['id']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['customer_name'] ?? 'N/A') . "</td>";
                            echo "<td>" . htmlspecialchars($row['service_name'] ?? 'N/A') . "</td>";
                            echo "<td>" . htmlspecialchars($row['stylist_name'] ?? 'N/A') . "</td>";
                            echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['time']) . "</td>";
                            echo "<td><span class='status-badge $statusClass'>" . htmlspecialchars($row['status']) . "</span></td>";
                            echo "</tr>";
                        }
                    } catch (PDOException $e) {
                        echo "<tr><td colspan='7'>Error loading appointments</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>