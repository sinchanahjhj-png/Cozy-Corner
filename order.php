<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "admindb";
$port = 3307;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if (!isset($_SESSION['user_id'])) die("<h3 style='color:red;text-align:center;'>Please login first!</h3>");

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT email FROM users WHERE id=$user_id")->fetch_assoc();
if (!$user) die("User not found!");
$email = $user['email'];

// Cancellation form display and processing
if (isset($_GET['cancel_id'])) {
    $cancel_id = intval($_GET['cancel_id']);
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND email=?");
    $stmt->bind_param("is", $cancel_id, $email);
    $stmt->execute();
    $cancel_order = $stmt->get_result()->fetch_assoc();

    if (!$cancel_order) die("Order not found or access denied.");

    $itemRes = $conn->query("SELECT * FROM order_items WHERE order_id=$cancel_id");
    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $reason = trim($_POST['cancel_reason'] ?? '');
        if ($reason === '') {
            $error = "Please enter a cancellation reason.";
        } else {
            $updateSql = "UPDATE orders SET status='Cancelled', cancel_reason=?, cancelled_at=NOW() WHERE id=?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("si", $reason, $cancel_id);
            if ($updateStmt->execute()) {
                echo "<script>alert('Order cancelled successfully! Your amount will refund within 24 hours!. Thank You'); window.location.href='order.php';</script>";
                exit;
            } else {
                $error = "Error cancelling order, please try again.";
            }
        }
    }
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8" />
        <title>Cancel Order ></title>
        <style>
            body {font-family:'Poppins',sans-serif; background:#f7f7f7; margin:20px;}
            img {border-radius: 6px; max-width: 100px; max-height: 100px;}
            label, textarea, button {font-family:'Poppins',sans-serif; font-size:14px;}
            button {padding: 6px 12px; border-radius: 4px; cursor: pointer;}
            button[type="submit"] {background: #e53935; color: white; border: none;}
            button[type="button"] {background: #999; color: white; border: none;}
        </style>
    </head>
    <body>
        <h2>Cancel Order</h2>

        <?php if ($error): ?>
            <p style="color:red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <p><strong>Name:</strong> <?= htmlspecialchars($cancel_order['customer_name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($cancel_order['email']) ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($cancel_order['phone']) ?></p>

        <h3>Order Items:</h3>
        <?php while ($item = $itemRes->fetch_assoc()): ?>
            <div>
                <img src="<?= htmlspecialchars($item['image']) ?>" alt="" />
                <p><?= htmlspecialchars($item['product_name']) ?> - ₹<?= number_format($item['price'], 2) ?> × <?= $item['qty'] ?></p>
            </div>
        <?php endwhile; ?>

        <p><strong>Total Amount:</strong> ₹<?= number_format($cancel_order['total'], 2) ?></p>

        <form method="post" action="order.php?cancel_id=<?= $cancel_id ?>">
            <label for="cancel_reason">Reason for cancellation:</label><br />
            <textarea id="cancel_reason" name="cancel_reason" rows="4" cols="50" required></textarea><br /><br />
            <button type="submit">Submit Cancellation</button>
            <button type="button" onclick="window.location.href='order.php'">Back to Orders</button>
        </form>
    </body>
    </html>

    <?php
    exit;
}

// Fetch user orders as usual
$sql = "SELECT * FROM orders WHERE email=? ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Orders</title>
<style>
body{font-family:'Poppins',sans-serif;background:#f7f7f7;margin:0;}
.container{max-width:1000px;margin:40px auto;background:white;padding:20px;border-radius:12px;box-shadow:0 2px 6px rgba(0,0,0,0.1);}
h2{text-align:center;color:#333;}
.order-card{border:1px solid #ddd;border-radius:10px;margin-bottom:25px;padding:15px;box-shadow:0 2px 4px rgba(0,0,0,0.05);}
.order-header{display:flex;justify-content:space-between;align-items:center;}
.status{padding:5px 10px;border-radius:6px;font-weight:bold;font-size:13px;}
.status.Accepted{background:#81c784;color:#1b5e20;}
.status.Shipped{background:#64b5f6;color:#0d47a1;}
.status.Delivered{background:#aed581;color:#33691e;}
.status.Cancelled{background:#ef9a9a;color:#b71c1c;}
.order-items{margin-top:15px;display:flex;flex-wrap:wrap;gap:15px;}
.order-item{display:flex;align-items:center;gap:10px;border:1px solid #eee;border-radius:8px;padding:10px;flex:1 1 45%;background:#fafafa;}
.order-item img{width:70px;height:70px;object-fit:cover;border-radius:6px;}
.order-item-details h4{margin:0;font-size:15px;}
.order-item-details p{margin:2px 0;font-size:14px;color:#444;}
.order-footer{margin-top:10px;display:flex;justify-content:space-between;flex-direction:column;}
.order-dates{margin-top:8px;font-size:13px;color:#555;line-height:1.5;}
.tracking-section{margin-top:15px;background:#f9f9f9;border-radius:8px;padding:15px;border:1px solid #ddd;display:none;}
.progress-container{display:flex;justify-content:space-between;align-items:center;margin-top:10px;position:relative;padding:0 10px;}
.progress-container::before{content:'';position:absolute;top:50%;left:0;height:6px;width:100%;background:#e0e0e0;transform:translateY(-50%);border-radius:4px;z-index:0;}
.progress-bar-fill{position:absolute;top:50%;left:0;height:6px;width:0%;background:linear-gradient(90deg,#4caf50,#81c784);transform:translateY(-50%);border-radius:4px;z-index:0;transition:width 1s linear;}
.progress-step{position:relative;z-index:2;text-align:center;flex:1;}
.progress-step .circle{width:30px;height:30px;background:#cfd8dc;border-radius:50%;margin:0 auto;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:bold;color:#fff;box-shadow:0 0 0 4px #fff;transition:all 0.5s ease;}
.progress-step.active .circle{background:#4caf50;transform:scale(1.1);}
.progress-step span{display:block;margin-top:8px;font-size:13px;color:#333;}
.view-tracking-btn,.cancel-btn{margin-top:10px;padding:6px 12px;border:none;border-radius:4px;cursor:pointer;font-size:14px;}
.view-tracking-btn{background:#4caf50;color:white;}
.cancel-btn{background:#e53935;color:white;}
.cancel-btn:disabled{background:gray;cursor:not-allowed;}
</style>
</head>
<body>
<div class="container">
<h2>My Orders</h2>

<?php if($orders->num_rows>0):
while($order=$orders->fetch_assoc()):
$status = strtolower(trim($order['status']));
$isCancelled = ($status === 'cancelled' || $status === 'order cancelled');
$placedDate = new DateTime($order['created_at']);
$shippedDate = $order['shipped_date'] ? new DateTime($order['shipped_date']) : (clone $placedDate)->modify('+2 days');
$deliveredDate = $order['delivered_date'] ? new DateTime($order['delivered_date']) : (clone $shippedDate)->modify('+2 days');
?>
<div class="order-card" data-orderid="<?= $order['id'] ?>">
    <div class="order-header">
        <div>
            <strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?><br>
            <small><?= htmlspecialchars($order['email']) ?></small><br>
            <small><?= htmlspecialchars($order['phone']) ?></small>
        </div>
        <div class="status <?= htmlspecialchars($order['status']) ?>">
            <?= htmlspecialchars($order['status']) ?>
        </div>
    </div>

    <div class="order-items">
        <?php
        $oid = $order['id'];
        $itemRes = $conn->query("SELECT * FROM order_items WHERE order_id=$oid");
        while($item=$itemRes->fetch_assoc()):
        ?>
        <div class="order-item">
            <img src="<?= htmlspecialchars($item['image']) ?>" alt="" />
            <div class="order-item-details">
                <h4><?= htmlspecialchars($item['product_name']) ?></h4>
                <p>₹<?= number_format($item['price'],2) ?> × <?= $item['qty'] ?></p>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <div class="order-footer">
        <p><strong>Total:</strong> ₹<?= number_format($order['total'],2) ?></p>
        <div class="order-dates">
            <b>Payment:</b> <?= htmlspecialchars($order['payment_method']) ?><br>
            <b>Placed on:</b> <?= htmlspecialchars($order['created_at']) ?><br>
        </div>

        <?php if ($isCancelled): ?>
            <button class="cancel-btn" disabled>Cancelled</button>
        <?php elseif (!in_array($order['status'], ['Delivered'])): ?>
            <button class="cancel-btn" onclick="window.location.href='order.php?cancel_id=<?= $order['id'] ?>'">Cancel</button>
        <?php endif; ?>
    </div>

    <?php if($order['status'] === 'Accepted' || $order['status'] === 'Shipped' || $order['status'] === 'Delivered'): ?>
    <button class="view-tracking-btn">View Tracking</button>
    <div class="tracking-section" data-status="<?= $order['status'] ?>">
        <strong>Order Tracking</strong>
        <div class="progress-container">
            <div class="progress-bar-fill"></div>
            <?php foreach(['Accepted','Shipped','Delivered'] as $i => $s): ?>
                <div class="progress-step"><div class="circle"><?= $i+1 ?></div><span><?= $s ?></span></div>
            <?php endforeach; ?>
        </div>
        <div style="margin-top:10px; font-size:14px; color:#555;">
            <b>Estimated Shipped Date:</b> <?= $shippedDate->format('Y-m-d') ?><br>
            <b>Estimated Delivered Date:</b> <?= $deliveredDate->format('Y-m-d') ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endwhile;
else: ?>
<p style="text-align:center;">No orders placed yet.</p>
<?php endif; ?>

</div>

<script>
function startTracking(section){
    const steps = section.querySelectorAll('.progress-step');
    const fill = section.querySelector('.progress-bar-fill');

    // Always fill Accepted step
    let completedSteps = 1;
    // Parse dates (using your date output structure)
    let labels = section.querySelectorAll('b');
    let shippedDate = null, deliveredDate = null;
    labels.forEach(label=>{
        if (label.textContent.includes('Shipped')) {
            shippedDate = new Date(label.nextSibling.textContent.trim());
        }
        if (label.textContent.includes('Delivered')) {
            deliveredDate = new Date(label.nextSibling.textContent.trim());
        }
    });
    const today = new Date();
    if (shippedDate && today >= shippedDate) completedSteps = 2;
    if (deliveredDate && today >= deliveredDate) completedSteps = 3;

    const percent = completedSteps * 33.3333;

    fill.style.width = percent + '%';
    steps.forEach((step, i) => {
        step.classList.toggle('active', i < completedSteps);
    });
}

document.querySelectorAll('.view-tracking-btn').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        const section = btn.nextElementSibling;
        section.style.display = section.style.display === 'block' ? 'none' : 'block';
        if(section.style.display === 'block') startTracking(section);
    });
});
</script>
</body>
</html>
