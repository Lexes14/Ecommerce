<?php
include 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    die("Unauthorized");
}

$order_id = intval($_GET['order_id']);

$items_query = "SELECT oi.*, p.name FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = $order_id";
$items = mysqli_query($conn, $items_query);

if (mysqli_num_rows($items) > 0):
?>
    <table class="table table-bordered">
        <thead>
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
        </tbody>
    </table>
<?php else: ?>
    <p>No items found.</p>
<?php endif; ?>