<?php
include 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('admin_login.php');
}

$message = '';

// Update Order Status
if (isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = sanitize($_POST['status']);
    
    mysqli_query($conn, "UPDATE orders SET status='$status' WHERE id=$order_id");
    $message = "Order status updated!";
}

// Get all orders
$orders = mysqli_query($conn, "SELECT o.*, u.name, u.email FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.order_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders</title>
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
                <a class="nav-link active" href="manage_orders.php">Orders</a>
                <a class="nav-link" href="sales_report.php">Sales Report</a>
            </div>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <h2>Manage Orders</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo $order['name']; ?></td>
                                    <td><?php echo $order['email']; ?></td>
                                    <td>₱<?php echo number_format($order['total_price'], 2); ?></td>
                                    <td><?php echo $order['payment_method']; ?></td>
                                    <td>
                                        <?php
                                        $badge = 'secondary';
                                        if ($order['status'] == 'Pending') $badge = 'warning';
                                        elseif ($order['status'] == 'Processing') $badge = 'info';
                                        elseif ($order['status'] == 'Out for Delivery') $badge = 'primary';
                                        elseif ($order['status'] == 'Delivered') $badge = 'success';
                                        elseif ($order['status'] == 'Cancelled') $badge = 'danger';
                                        ?>
                                        <span class="badge bg-<?php echo $badge; ?>"><?php echo $order['status']; ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($order['order_date'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick='viewOrder(<?php echo json_encode($order); ?>)'>View</button>
                                        <button class="btn btn-sm btn-warning" onclick='updateStatus(<?php echo $order["id"]; ?>, "<?php echo $order["status"]; ?>")'>Update Status</button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- View Order Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetails">
                    <!-- Order details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="order_id" id="status_order_id">
                        <div class="mb-3">
                            <label>Order Status</label>
                            <select name="status" id="status_select" class="form-control" required>
                                <option value="Pending">Pending</option>
                                <option value="Processing">Processing</option>
                                <option value="Out for Delivery">Out for Delivery</option>
                                <option value="Delivered">Delivered</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_status" class="btn btn-warning">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function viewOrder(order) {
        fetch('get_order_items.php?order_id=' + order.id)
            .then(response => response.text())
            .then(html => {
                document.getElementById('orderDetails').innerHTML = `
                    <h5>Order #${order.id}</h5>
                    <p><strong>Customer:</strong> ${order.name} (${order.email})</p>
                    <p><strong>Delivery Address:</strong><br>${order.delivery_address}</p>
                    <p><strong>Payment Method:</strong> ${order.payment_method}</p>
                    <p><strong>Status:</strong> ${order.status}</p>
                    <p><strong>Total:</strong> ₱${parseFloat(order.total_price).toFixed(2)}</p>
                    <hr>
                    <h6>Order Items:</h6>
                    ${html}
                `;
                new bootstrap.Modal(document.getElementById('viewModal')).show();
            });
    }

    function updateStatus(orderId, currentStatus) {
        document.getElementById('status_order_id').value = orderId;
        document.getElementById('status_select').value = currentStatus;
        new bootstrap.Modal(document.getElementById('statusModal')).show();
    }
    </script>
</body>
</html>