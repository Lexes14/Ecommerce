<?php
include 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get cart items
$cart_query = "SELECT c.*, p.name, p.price FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = $user_id";
$cart_items = mysqli_query($conn, $cart_query);

if (mysqli_num_rows($cart_items) == 0) {
    redirect('cart.php');
}

// Calculate total
$total = 0;
$items_array = [];
mysqli_data_seek($cart_items, 0);
while ($item = mysqli_fetch_assoc($cart_items)) {
    $total += $item['price'] * $item['quantity'];
    $items_array[] = $item;
}

// Get user info
$user_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));

$error = '';

// Process checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $delivery_address = sanitize($_POST['delivery_address']);
    $contact = sanitize($_POST['contact']);
    
    if (empty($delivery_address)) {
        $error = "Delivery address is required!";
    } else {
        // Create order
        $sql = "INSERT INTO orders (user_id, total_price, delivery_address, payment_method, status) 
                VALUES ($user_id, $total, '$delivery_address (Contact: $contact)', 'Cash on Delivery', 'Pending')";
        
        if (mysqli_query($conn, $sql)) {
            $order_id = mysqli_insert_id($conn);
            
            // Insert order items
            foreach ($items_array as $item) {
                $product_id = $item['product_id'];
                $quantity = $item['quantity'];
                $price = $item['price'];
                mysqli_query($conn, "INSERT INTO order_items (order_id, product_id, quantity, price) 
                                     VALUES ($order_id, $product_id, $quantity, $price)");
            }
            
            // Clear cart
            mysqli_query($conn, "DELETE FROM cart WHERE user_id=$user_id");
            
            // Redirect to receipt
            redirect("receipt.php?order_id=$order_id");
        } else {
            $error = "Order failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">🛒 eCommerce Store</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="cart.php">Back to Cart</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Checkout</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5>Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items_array as $item): ?>
                                    <tr>
                                        <td><?php echo $item['name']; ?></td>
                                        <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                    <td><strong>₱<?php echo number_format($total, 2); ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5>Delivery Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label>Full Name</label>
                                <input type="text" class="form-control" value="<?php echo $user_info['name']; ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label>Delivery Address *</label>
                                <textarea name="delivery_address" class="form-control" rows="3" required><?php echo $user_info['address']; ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label>Contact Number *</label>
                                <input type="text" name="contact" class="form-control" value="<?php echo $user_info['contact']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Payment Method</label>
                                <input type="text" class="form-control" value="Cash on Delivery" readonly>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Place Order</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>