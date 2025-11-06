<?php
include 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$message = '';

// Cancel order
if (isset($_GET['cancel'])) {
    $order_id = intval($_GET['cancel']);
    $check = mysqli_query($conn, "SELECT * FROM orders WHERE id=$order_id AND user_id=$user_id AND status='Pending'");
    if (mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE orders SET status='Cancelled' WHERE id=$order_id");
        $message = "Order cancelled successfully!";
    }
}

// Get user orders
$orders = mysqli_query($conn, "SELECT * FROM orders WHERE user_id=$user_id ORDER BY order_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">🛒 eCommerce Store</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Products</a>
                <a class="nav-link" href="cart.php">Cart</a>
                <a class="nav-link active" href="my_orders.php">My Orders</a>
                <a class="nav-link" href="track_order.php">Track Order</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>My Orders</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($orders) == 0): ?>
            <div class="alert alert-info">
                You haven't placed any orders yet. <a href="index.php">Start shopping!</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                <td>₱<?php echo number_format($order['total_price'], 2); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'secondary';
                                    if ($order['status'] == 'Pending') $badge_class = 'warning';
                                    elseif ($order['status'] == 'Processing') $badge_class = 'info';
                                    elseif ($order['status'] == 'Out for Delivery') $badge_class = 'primary';
                                    elseif ($order['status'] == 'Delivered') $badge_class = 'success';
                                    elseif ($order['status'] == 'Cancelled') $badge_class = 'danger';
                                    ?>
                                    <span class="badge bg-<?php echo $badge_class; ?>"><?php echo $order['status']; ?></span>
                                </td>
                                <td>
                                    <a href="receipt.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">View Receipt</a>
                                    <?php if ($order['status'] == 'Pending'): ?>
                                        <a href="my_orders.php?cancel=<?php echo $order['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this order?')">Cancel</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>