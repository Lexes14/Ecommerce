<?php
include 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('admin_login.php');
}

// Total Sales (Delivered Orders)
$total_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM orders WHERE status='Delivered'"))['total'] ?? 0;

// Total Orders
$total_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM orders"))['count'];

// Orders by Status
$status_stats = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM orders GROUP BY status");

// Daily Sales (Last 7 Days)
$daily_sales = mysqli_query($conn, "
    SELECT DATE(order_date) as date, COUNT(*) as orders, SUM(total_price) as sales 
    FROM orders 
    WHERE order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(order_date)
    ORDER BY date DESC
");

// Monthly Sales (Last 6 Months)
$monthly_sales = mysqli_query($conn, "
    SELECT DATE_FORMAT(order_date, '%Y-%m') as month, COUNT(*) as orders, SUM(total_price) as sales 
    FROM orders 
    WHERE order_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(order_date, '%Y-%m')
    ORDER BY month DESC
");

// Most Purchased Products
$top_products = mysqli_query($conn, "
    SELECT p.name, SUM(oi.quantity) as total_quantity, SUM(oi.quantity * oi.price) as total_sales
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Delivered'
    GROUP BY oi.product_id
    ORDER BY total_quantity DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="admin_dashboard.php">📊 Admin Panel</a>
            <div class="navbar-nav">
                <a class="nav-link" href="admin_dashboard.php">Dashboard</a>
                <a class="nav-link" href="manage_products.php">Products</a>
                <a class="nav-link" href="manage_users.php">Users</a>
                <a class="nav-link" href="manage_orders.php">Orders</a>
                <a class="nav-link active" href="sales_report.php">Sales Report</a>
            </div>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>📈 Sales Report</h2>
            <button onclick="window.print()" class="btn btn-primary">🖨️ Print Report</button>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5>Total Sales (Delivered)</h5>
                        <h2>₱<?php echo number_format($total_sales, 2); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5>Total Orders</h5>
                        <h2><?php echo $total_orders; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <h5>Average Order Value</h5>
                        <h2>₱<?php echo $total_orders > 0 ? number_format($total_sales / $total_orders, 2) : '0.00'; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Orders by Status -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5>Orders by Status</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($stat = mysqli_fetch_assoc($status_stats)): ?>
                                    <tr>
                                        <td><?php echo $stat['status']; ?></td>
                                        <td><strong><?php echo $stat['count']; ?></strong></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5>Top 5 Products</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Sold</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($product = mysqli_fetch_assoc($top_products)): ?>
                                    <tr>
                                        <td><?php echo $product['name']; ?></td>
                                        <td><?php echo $product['total_quantity']; ?></td>
                                        <td>₱<?php echo number_format($product['total_sales'], 2); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Sales -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-warning">
                        <h5>Daily Sales (Last 7 Days)</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Orders</th>
                                    <th>Sales</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($daily_sales) > 0): ?>
                                    <?php while ($day = mysqli_fetch_assoc($daily_sales)): ?>
                                        <tr>
                                            <td><?php echo date('F d, Y', strtotime($day['date'])); ?></td>
                                            <td><?php echo $day['orders']; ?></td>
                                            <td>₱<?php echo number_format($day['sales'], 2); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center">No sales data available</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Sales -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5>Monthly Sales (Last 6 Months)</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Orders</th>
                                    <th>Sales</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($monthly_sales) > 0): ?>
                                    <?php while ($month = mysqli_fetch_assoc($monthly_sales)): ?>
                                        <tr>
                                            <td><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></td>
                                            <td><?php echo $month['orders']; ?></td>
                                            <td>₱<?php echo number_format($month['sales'], 2); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center">No sales data available</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>