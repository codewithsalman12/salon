<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../config/functions.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['admin']);

$pdo = Database::getInstance();

// Date range for reports
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month

// Fetch revenue report
try {
    $stmt = $pdo->prepare("
        SELECT 
            DATE(date) as appointment_date,
            COUNT(*) as total_appointments,
            SUM(price) as total_revenue,
            AVG(price) as average_ticket
        FROM appointments 
        WHERE date BETWEEN ? AND ? AND status = 'completed'
        GROUP BY DATE(date)
        ORDER BY appointment_date DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    $daily_revenue = $stmt->fetchAll();
} catch (PDOException $e) {
    $daily_revenue = [];
}

// Fetch service popularity
try {
    $stmt = $pdo->prepare("
        SELECT 
            s.name as service_name,
            COUNT(a.id) as total_bookings,
            SUM(a.price) as total_revenue
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        WHERE a.date BETWEEN ? AND ? AND a.status = 'completed'
        GROUP BY a.service_id
        ORDER BY total_bookings DESC
        LIMIT 10
    ");
    $stmt->execute([$start_date, $end_date]);
    $service_stats = $stmt->fetchAll();
} catch (PDOException $e) {
    $service_stats = [];
}

// Fetch stylist performance
try {
    $stmt = $pdo->prepare("
        SELECT 
            u.name as stylist_name,
            COUNT(a.id) as total_appointments,
            SUM(a.price) as total_revenue,
            AVG(a.price) as average_ticket
        FROM appointments a
        JOIN users u ON a.stylist_id = u.id
        WHERE a.date BETWEEN ? AND ? AND a.status = 'completed'
        GROUP BY a.stylist_id
        ORDER BY total_revenue DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    $stylist_performance = $stmt->fetchAll();
} catch (PDOException $e) {
    $stylist_performance = [];
}

// Calculate totals
$total_revenue = array_sum(array_column($daily_revenue, 'total_revenue'));
$total_appointments = array_sum(array_column($daily_revenue, 'total_appointments'));
$average_ticket = $total_appointments > 0 ? $total_revenue / $total_appointments : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | Luxury Salon Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        /* Sidebar - same as before */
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
        
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 2rem;
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            color: var(--dark);
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        /* Date Filter */
        .date-filter {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--dark);
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.6rem 0.8rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #7B5DC9;
        }
        
        /* Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .summary-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .summary-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 1.5rem;
        }
        
        .summary-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .summary-label {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Charts */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .chart-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .chart-title {
            font-size: 1.1rem;
            margin-bottom: 1rem;
            color: var(--dark);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .chart-container {
            height: 300px;
            position: relative;
        }
        
        /* Tables */
        .table-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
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
            font-size: 0.9rem;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.9rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .logo h2,
            .sidebar-nav span {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
                padding: 1rem;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .chart-container {
                height: 250px;
            }
            
            .table {
                display: block;
                overflow-x: auto;
            }
        }
        
        @media (max-width: 500px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <h2>LUXURY<span>SALON</span></h2>
            <small style="font-size: 0.8rem; opacity: 0.7;">Admin Panel</small>
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> <span>Users</span></a></li>
            <li><a href="services.php"><i class="fas fa-spa"></i> <span>Services</span></a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
            <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
            <p style="color: var(--gray);">Business performance and insights</p>
        </div>
        
        <!-- Date Filter -->
        <div class="date-filter">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                
                <div class="form-group">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                </div>
                
                <div class="form-group">
                    <button type="button" class="btn" onclick="resetDates()" style="width: 100%;">
                        <i class="fas fa-redo"></i> Reset
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Summary Cards -->
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="summary-number">$<?php echo number_format($total_revenue, 0); ?></div>
                <div class="summary-label">Total Revenue</div>
            </div>
            
            <div class="summary-card">
                <div class="summary-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="summary-number"><?php echo $total_appointments; ?></div>
                <div class="summary-label">Completed Appointments</div>
            </div>
            
            <div class="summary-card">
                <div class="summary-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="summary-number">$<?php echo number_format($average_ticket, 2); ?></div>
                <div class="summary-label">Average Ticket</div>
            </div>
            
            <div class="summary-card">
                <div class="summary-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="summary-number">
                    <?php 
                    $unique_customers = 0;
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT customer_id) as count FROM appointments WHERE date BETWEEN ? AND ? AND status = 'completed'");
                        $stmt->execute([$start_date, $end_date]);
                        $unique_customers = $stmt->fetch()['count'];
                    } catch (PDOException $e) {}
                    echo $unique_customers;
                    ?>
                </div>
                <div class="summary-label">Unique Customers</div>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="charts-grid">
            <!-- Revenue Chart -->
            <div class="chart-card">
                <div class="chart-title">
                    <span>Daily Revenue</span>
                    <small style="color: var(--gray);"><?php echo formatDate($start_date) . ' to ' . formatDate($end_date); ?></small>
                </div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
            
            <!-- Service Popularity Chart -->
            <div class="chart-card">
                <div class="chart-title">
                    <span>Service Popularity</span>
                    <small style="color: var(--gray);">Top Services by Bookings</small>
                </div>
                <div class="chart-container">
                    <canvas id="serviceChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Service Performance Table -->
        <div class="table-card">
            <h3 style="margin-bottom: 1rem; color: var(--dark);"><i class="fas fa-spa"></i> Service Performance</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Bookings</th>
                        <th>Revenue</th>
                        <th>Avg. Price</th>
                        <th>% of Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($service_stats as $service): ?>
                        <?php
                        $percentage = $total_revenue > 0 ? ($service['total_revenue'] / $total_revenue) * 100 : 0;
                        $avg_price = $service['total_bookings'] > 0 ? $service['total_revenue'] / $service['total_bookings'] : 0;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($service['service_name']); ?></td>
                            <td><?php echo $service['total_bookings']; ?></td>
                            <td>$<?php echo number_format($service['total_revenue'], 2); ?></td>
                            <td>$<?php echo number_format($avg_price, 2); ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div style="flex: 1; background: #e9ecef; border-radius: 3px; height: 6px; overflow: hidden;">
                                        <div style="width: <?php echo $percentage; ?>%; background: var(--primary); height: 100%;"></div>
                                    </div>
                                    <span style="min-width: 40px; text-align: right;"><?php echo number_format($percentage, 1); ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Stylist Performance Table -->
        <div class="table-card">
            <h3 style="margin-bottom: 1rem; color: var(--dark);"><i class="fas fa-user-tie"></i> Stylist Performance</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Stylist</th>
                        <th>Appointments</th>
                        <th>Revenue</th>
                        <th>Avg. Ticket</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stylist_performance as $stylist): ?>
                        <?php
                        $avg_ticket = $stylist['total_appointments'] > 0 ? $stylist['total_revenue'] / $stylist['total_appointments'] : 0;
                        $performance = $average_ticket > 0 ? ($avg_ticket / $average_ticket) * 100 : 0;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stylist['stylist_name']); ?></td>
                            <td><?php echo $stylist['total_appointments']; ?></td>
                            <td>$<?php echo number_format($stylist['total_revenue'], 2); ?></td>
                            <td>$<?php echo number_format($avg_ticket, 2); ?></td>
                                                       <td>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div style="width: 100px; background: #e9ecef; border-radius: 3px; height: 6px; overflow: hidden;">
                                        <div style="width: <?php echo min($performance, 100); ?>%; background: <?php echo $performance >= 100 ? '#28a745' : ($performance >= 80 ? '#ffc107' : '#dc3545'); ?>; height: 100%;"></div>
                                    </div>
                                    <span style="min-width: 50px; text-align: right;"><?php echo number_format($performance, 0); ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Export Options -->
        <div class="date-filter" style="text-align: center;">
            <h3 style="margin-bottom: 1rem; color: var(--dark);">Export Reports</h3>
            <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
                <button class="btn btn-primary" onclick="exportReport('pdf')">
                    <i class="fas fa-file-pdf"></i> Export as PDF
                </button>
                <button class="btn btn-success" onclick="exportReport('csv')">
                    <i class="fas fa-file-csv"></i> Export as CSV
                </button>
                <button class="btn" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Report
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: [
                    <?php 
                    $labels = [];
                    foreach ($daily_revenue as $data) {
                        $labels[] = "'" . date('M j', strtotime($data['appointment_date'])) . "'";
                    }
                    echo implode(', ', array_reverse($labels));
                    ?>
                ],
                datasets: [{
                    label: 'Daily Revenue',
                    data: [
                        <?php 
                        $values = [];
                        foreach ($daily_revenue as $data) {
                            $values[] = $data['total_revenue'];
                        }
                        echo implode(', ', array_reverse($values));
                        ?>
                    ],
                    borderColor: '#8A6FDF',
                    backgroundColor: 'rgba(138, 111, 223, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    }
                }
            }
        });
        
        // Service Chart
        const serviceCtx = document.getElementById('serviceChart').getContext('2d');
        const serviceChart = new Chart(serviceCtx, {
            type: 'bar',
            data: {
                labels: [
                    <?php 
                    $serviceLabels = [];
                    foreach ($service_stats as $service) {
                        $serviceLabels[] = "'" . addslashes(substr($service['service_name'], 0, 20)) . "'";
                    }
                    echo implode(', ', $serviceLabels);
                    ?>
                ],
                datasets: [{
                    label: 'Bookings',
                    data: [
                        <?php 
                        $serviceValues = [];
                        foreach ($service_stats as $service) {
                            $serviceValues[] = $service['total_bookings'];
                        }
                        echo implode(', ', $serviceValues);
                        ?>
                    ],
                    backgroundColor: [
                        '#8A6FDF', '#FF8A8C', '#FFD166', '#4facfe', '#43e97b',
                        '#f093fb', '#00f2fe', '#38f9d7', '#667eea', '#764ba2'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
        
        // Date functions
        function resetDates() {
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            
            document.getElementById('start_date').value = firstDay.toISOString().split('T')[0];
            document.getElementById('end_date').value = lastDay.toISOString().split('T')[0];
            
            document.querySelector('.filter-form').submit();
        }
        
        function exportReport(format) {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            
            if (format === 'pdf') {
                alert('PDF export would be generated here.\nDate Range: ' + startDate + ' to ' + endDate);
                // In production: window.location.href = 'export-pdf.php?start=' + startDate + '&end=' + endDate;
            } else if (format === 'csv') {
                alert('CSV export would be generated here.\nDate Range: ' + startDate + ' to ' + endDate);
                // In production: window.location.href = 'export-csv.php?start=' + startDate + '&end=' + endDate;
            }
        }
        
        // Auto-update charts on filter change
        document.getElementById('start_date').addEventListener('change', function() {
            this.form.submit();
        });
        
        document.getElementById('end_date').addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>