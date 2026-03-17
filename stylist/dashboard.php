<?php
require_once '../config/auth.php';
require_once '../config/db.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['stylist']);

$pdo = Database::getInstance();
$user = Auth::getUser();

// Get stylist's upcoming appointments
try {
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as customer_name, c.phone as customer_phone, 
               s.name as service_name, s.duration as service_duration
        FROM appointments a
        LEFT JOIN customers c ON a.customer_id = c.id
        LEFT JOIN services s ON a.service_id = s.id
        WHERE a.stylist_id = ? AND a.date >= CURDATE() 
        ORDER BY a.date ASC, a.time ASC
        LIMIT 10
    ");
    $stmt->execute([$user['id']]);
    $appointments = $stmt->fetchAll();
} catch (PDOException $e) {
    $appointments = [];
    $error = 'Error fetching appointments: ' . $e->getMessage();
}

// Get today's appointments count
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM appointments 
        WHERE stylist_id = ? AND date = CURDATE()
    ");
    $stmt->execute([$user['id']]);
    $today_count = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $today_count = 0;
}

// Get completed appointments this month
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM appointments 
        WHERE stylist_id = ? AND status = 'completed' 
        AND MONTH(date) = MONTH(CURDATE())
    ");
    $stmt->execute([$user['id']]);
    $monthly_completed = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $monthly_completed = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stylist Dashboard | Luxury Salon</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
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
            width: 250px;
            background: var(--dark);
            color: white;
            position: fixed;
            height: 100vh;
            padding: 1.5rem 0;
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
            margin-left: 250px;
            padding: 2rem;
        }
        
        /* Header */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .welcome-box {
            background: linear-gradient(135deg, var(--primary), #7B5DC9);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            box-shadow: 0 10px 20px rgba(138, 111, 223, 0.3);
        }
        
        .welcome-avatar {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 2rem;
            font-weight: 700;
        }
        
        .welcome-text h1 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 1.2rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Appointments Table */
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .card-header h3 {
            color: var(--dark);
            font-size: 1.3rem;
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
        
        .appointment-date {
            font-weight: 600;
            color: var(--dark);
        }
        
        .appointment-time {
            color: var(--primary);
            font-weight: 600;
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
        
        .status-completed {
            background: #cce5ff;
            color: #004085;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }
        
        .btn-sm {
            padding: 0.3rem 0.6rem;
            font-size: 0.8rem;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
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
                padding: 1rem;
            }
            
            .welcome-box {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <h2>LUXURY<span>SALON</span></h2>
            <small style="font-size: 0.8rem; opacity: 0.7;">Stylist Panel</small>
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
            <li><a href="profile.php"><i class="fas fa-user"></i> <span>Profile</span></a></li>
            <li><a href="../change-password.php"><i class="fas fa-lock"></i> <span>Change Password</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Welcome Header -->
        <div class="dashboard-header">
            <div class="welcome-box">
                <div class="welcome-avatar">
                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                </div>
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</h1>
                    <p>Here's what's happening with your appointments today.</p>
                </div>
            </div>
        </div>
        
        <!-- Stats Section -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-number"><?php echo $today_count; ?></div>
                <div class="stat-label">Today's Appointments</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-number"><?php echo count($appointments); ?></div>
                <div class="stat-label">Upcoming Appointments</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $monthly_completed; ?></div>
                <div class="stat-label">Completed This Month</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-number">4.9</div>
                <div class="stat-label">Average Rating</div>
            </div>
        </div>
        
        <!-- Upcoming Appointments -->
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-calendar-check"></i> Upcoming Appointments</h3>
                <a href="appointments.php" class="btn btn-primary">View All</a>
            </div>
            
            <?php if (empty($appointments)): ?>
                <p style="text-align: center; color: var(--gray); padding: 2rem;">No upcoming appointments found.</p>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                            <?php
                            $statusClass = '';
                            switch ($appointment['status']) {
                                case 'confirmed': $statusClass = 'status-confirmed'; break;
                                case 'pending': $statusClass = 'status-pending'; break;
                                case 'completed': $statusClass = 'status-completed'; break;
                                case 'cancelled': $statusClass = 'status-cancelled'; break;
                            }
                            
                            // Format date
                            $date = new DateTime($appointment['date']);
                            $today = new DateTime();
                            $tomorrow = (clone $today)->modify('+1 day');
                            $dateDisplay = '';
                            
                            if ($date->format('Y-m-d') === $today->format('Y-m-d')) {
                                $dateDisplay = 'Today';
                            } elseif ($date->format('Y-m-d') === $tomorrow->format('Y-m-d')) {
                                $dateDisplay = 'Tomorrow';
                            } else {
                                $dateDisplay = $date->format('M j, Y');
                            }
                            ?>
                            <tr>
                                <td>
                                    <div class="appointment-date"><?php echo $dateDisplay; ?></div>
                                    <div class="appointment-time"><?php echo date('g:i A', strtotime($appointment['time'])); ?></div>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($appointment['customer_name']); ?></strong><br>
                                    <small style="color: var(--gray);"><?php echo htmlspecialchars($appointment['customer_phone']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($appointment['service_name']); ?></td>
                                <td><?php echo $appointment['service_duration']; ?> mins</td>
                                <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo ucfirst($appointment['status']); ?></span></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <?php if ($appointment['status'] === 'pending'): ?>
                                            <form method="POST" action="update-appointment.php" style="display: inline;">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="btn btn-success btn-sm">Confirm</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($appointment['status'] !== 'completed' && $appointment['status'] !== 'cancelled'): ?>
                                            <form method="POST" action="update-appointment.php" style="display: inline;">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="btn btn-primary btn-sm">Complete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Auto-refresh appointments every 60 seconds
        setTimeout(function() {
            window.location.reload();
        }, 60000);
        
        // Function to update appointment status
        function updateAppointmentStatus(appointmentId, status) {
            if (confirm('Are you sure you want to update this appointment?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'update-appointment.php';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'appointment_id';
                idInput.value = appointmentId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = status;
                
                form.appendChild(idInput);
                form.appendChild(statusInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>