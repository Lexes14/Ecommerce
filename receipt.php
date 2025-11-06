<?php
include 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];

// Get order details
$order_query = "SELECT o.*, u.name, u.email FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = $order_id AND o.user_id = $user_id";
$order_result = mysqli_query($conn, $order_query);

if (mysqli_num_rows($order_result) == 0) {
    die("Order not found!");
}

$order = mysqli_fetch_assoc($order_result);

// Get order items
$items_query = "SELECT oi.*, p.name FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = $order_id";
$items = mysqli_query($conn, $items_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt #<?php echo $order_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary no-print">
        <div class="container">
            <a class="navbar-brand" href="index.php">🛒 eCommerce Store</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="my_orders.php">My Orders</a>
                <a class="nav-link" href="index.php">Continue Shopping</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header bg-success text-white text-center">
                <h3>✅ Order Placed Successfully!</h3>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <h2>ORDER RECEIPT</h2>
                    <p class="text-muted">Thank you for your order!</p>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5>Order Information</h5>
                        <p>
                            <strong>Order Number:</strong> #<?php echo $order_id; ?><br>
                            <strong>Order Date:</strong> <?php echo date('F d, Y h:i A', strtotime($order['order_date'])); ?><br>
                            <strong>Status:</strong> <span class="badge bg-warning"><?php echo $order['status']; ?></span><br>
                            <strong>Payment Method:</strong> <?php echo $order['payment_method']; ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h5>Customer Information</h5>
                        <p>
                            <strong>Name:</strong> <?php echo $order['name']; ?><br>
                            <strong>Email:</strong> <?php echo $order['email']; ?><br>
                            <strong>Delivery Address:</strong><br>
                            <?php echo nl2br($order['delivery_address']); ?>
                        </p>
                    </div>
                </div>

                <h5>Order Items</h5>
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = mysqli_fetch_assoc($items)): ?>
                            <tr>
                                <td><?php echo $item['name']; ?></td>
                                <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Total Amount:</strong></td>
                            <td><strong>₱<?php echo number_format($order['total_price'], 2); ?></strong></td>
                        </tr>
                    </tbody>
                </table>

                <div class="alert alert-info">
                    <strong>Note:</strong> Your order is being processed. You will receive updates via email. 
                    You can track your order status in the "My Orders" section.
                </div>

                <div class="text-center no-print">
                    <button onclick="window.print()" class="btn btn-primary">🖨️ Print Receipt</button>
                    <a href="my_orders.php" class="btn btn-secondary">View My Orders</a>
                    <a href="index.php" class="btn btn-success">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>