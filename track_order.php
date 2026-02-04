<?php
include 'db.php';
session_start();

if (!isset($_GET['id'])) {
    die("<h3 style='text-align:center;color:red;'>Invalid order ID</h3>");
}

$order_id = $_GET['id'];

// Fetch order
$orderQuery = mysqli_query($conn, "SELECT * FROM orders WHERE id='$order_id'");
$order = mysqli_fetch_assoc($orderQuery);

if (!$order) {
    die("<h3 style='text-align:center;color:red;'>Order not found</h3>");
}

// Fetch order items
$itemQuery = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id='$order_id'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Track Order #<?= $order_id ?></title>
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: #f7f7f7;
    margin: 0;
    padding: 20px;
}
.container {
    max-width: 800px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
h2 {
    text-align: center;
    color: #333;
}
.tracker {
    display: flex;
    justify-content: space-between;
    margin: 30px 0;
    position: relative;
}
.step {
    text-align: center;
    cursor: pointer;
    flex: 1;
    position: relative;
}
.step::before {
    content: '';
    position: absolute;
    top: 15px;
    left: 50%;
    transform: translateX(-50%);
    width: 24px;
    height: 24px;
    background: #ddd;
    border-radius: 50%;
    border: 2px solid #bbb;
}
.step.active::before {
    background: #4CAF50;
    border-color: #4CAF50;
}
.step::after {
    content: '';
    position: absolute;
    top: 25px;
    left: calc(100% + -5px);
    width: 100%;
    height: 4px;
    background: #ddd;
    z-index: -1;
}
.step:last-child::after {
    display: none;
}
.step.active + .step::after {
    background: #4CAF50;
}
.date-display {
    margin-top: 8px;
    font-size: 13px;
    color: #333;
    display: none;
}
.order-item {
    border: 1px solid #eee;
    border-radius: 8px;
    padding: 10px;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 15px;
}
.order-item img {
    width: 70px;
    height: 70px;
    object-fit: cover;
    border-radius: 6px;
}
.order-item h4 {
    margin: 0;
    font-size: 15px;
}
.order-item p {
    margin: 3px 0;
    font-size: 14px;
    color: #555;
}
</style>
</head>
<body>

<div class="container">
    <h2>Order Tracking – #<?= $order_id ?></h2>
    <p><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
    <p><strong>Phone:</strong> <?= htmlspecialchars($order['phone']) ?></p>
    <p><strong>Total:</strong> ₹<?= number_format($order['total'],2) ?></p>
    <p><strong>Payment:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>

    <?php
    $status = strtolower($order['status']);
    $created = date('Y-m-d', strtotime($order['created_at']));
    $shipped = $order['shipped_date'] ? date('Y-m-d', strtotime($order['shipped_date'])) : date('Y-m-d', strtotime($order['created_at'].' +2 days'));
    $delivered = $order['delivered_date'] ? date('Y-m-d', strtotime($order['delivered_date'])) : date('Y-m-d', strtotime($order['created_at'].' +4 days'));
    ?>

    <div class="tracker">
        <div class="step <?= ($status=='accepted' || $status=='shipped' || $status=='delivered') ? 'active' : '' ?>" onclick="toggleDate('accepted')">
            <span>Accepted</span>
            <div id="accepted-date" class="date-display">Date: <?= $created ?></div>
        </div>
        <div class="step <?= ($status=='shipped' || $status=='delivered') ? 'active' : '' ?>" onclick="toggleDate('shipped')">
            <span>Shipped</span>
            <div id="shipped-date" class="date-display">Date: <?= $shipped ?></div>
        </div>
        <div class="step <?= ($status=='delivered') ? 'active' : '' ?>" onclick="toggleDate('delivered')">
            <span>Delivered</span>
            <div id="delivered-date" class="date-display">Date: <?= $delivered ?></div>
        </div>
    </div>

    <h3>Order Items</h3>
    <?php while($item = mysqli_fetch_assoc($itemQuery)) { ?>
        <div class="order-item">
            <img src="<?= htmlspecialchars($item['image']) ?>" alt="">
            <div>
                <h4><?= htmlspecialchars($item['product_name']) ?></h4>
                <p>₹<?= number_format($item['price'],2) ?> × <?= $item['qty'] ?></p>
            </div>
        </div>
    <?php } ?>

</div>

<script>
function toggleDate(step) {
    const el = document.getElementById(step + '-date');
    el.style.display = (el.style.display === 'block') ? 'none' : 'block';
}
</script>

</body>
</html>
