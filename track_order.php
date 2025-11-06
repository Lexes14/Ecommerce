<?php
include 'config.php';

$order = null;
$error = '';

if (isset($_POST['track'])) {
    $order_id = intval($_POST['order_id']);
    
    if (isLoggedIn()) {
        $user_id = $_SESSION['user_id'];
        $result = mysqli_query($conn, "SELECT * FROM orders WHERE id=$order_id AND user_id=$user_id");
    } else {
        $result = mysqli_query($conn, "SELECT * FROM orders WHERE id=$order_id");
    }
    
    if (mysqli_num_rows($result) > 0) {
        $order = mysqli_fetch_assoc($result);
    } else {
        $error = "Order not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">🛒 eCommerce Store</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Products</a>
                <?php if (isLoggedIn()): ?>
                    <a class="nav-link" href="my_orders.php">My Orders</a>
                    <a class="nav-link" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link" href="login.php">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4>🔍 Track Your Order</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label>Enter Order Number</label>
                                <input type="number" name="order_id" class="form-control" placeholder="e.g., 1" required>
                            </div>
                            <button type="submit" name="track" class="btn btn-primary w-100">Track Order</button>
                        </form>

                        <?php if ($order): ?>
                            <hr>
                            <h5>Order Status</h5>
                            <div class="card">
                                <div class="card-body">
                                    <p><strong>Order #:</strong> <?php echo $order['id']; ?></p>
                                    <p><strong>Date:</strong> <?php echo date('F d, Y h:i A', strtotime($order['order_date'])); ?></p>
                                    <p><strong>Total:</strong> ₱<?php echo number_format($order['total_price'], 2); ?></p>
                                    <p><strong>Payment:</strong> <?php echo $order['payment_method']; ?></p>
                                    
                                    <div class="mt-3">
                                        <h6>Current Status:</h6>
                                        <?php
                                        $status = $order['status'];
                                        $statuses = ['Pending', 'Processing', 'Out for Delivery', 'Delivered'];
                                        $cancelled = $status == 'Cancelled';
                                        ?>
                                        
                                        <?php if ($cancelled): ?>
                                            <div class="alert alert-danger">
                                                <strong>❌ Order Cancelled</strong>
                                            </div>
                                        <?php else: ?>
                                            <div class="progress" style="height: 30px;">
                                                <?php
                                                $current_index = array_search($status, $statuses);
                                                $progress = (($current_index + 1) / count($statuses)) * 100;
                                                ?>
                                                <div class="progress-bar bg-success" style="width: <?php echo $progress; ?>%">
                                                    <?php echo $status; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-3">
                                                <?php foreach ($statuses as $s): ?>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" <?php echo (array_search($s, $statuses) <= $current_index) ? 'checked' : ''; ?> disabled>
                                                        <label class="form-check-label"><?php echo $s; ?></label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mt-3">
                                        <a href="receipt.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">View Receipt</a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>