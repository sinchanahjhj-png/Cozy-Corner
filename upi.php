<?php
session_start();
include 'db.php';

$session_id = session_id();
$cart = $_SESSION['cart'] ?? [];

// Fetch latest QR code
$result = $conn->query("SELECT qr_image FROM payment_settings ORDER BY id DESC LIMIT 1");
$qr = $result->fetch_assoc()['qr_image'] ?? '';

if(!$qr){
    die("QR code not set by admin!");
}

// Calculate total amount
$total = 0;
foreach($cart as $item) $total += $item['price'] * $item['quantity'];

// Insert pending payment
$stmt = $conn->prepare("INSERT INTO payments (user_session, cart_data, amount, status) VALUES (?,?,?,?)");
$status = 'pending';
$cart_json = json_encode($cart);
$stmt->bind_param("ssds", $session_id, $cart_json, $total, $status);
$stmt->execute();
$payment_id = $stmt->insert_id;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pay with UPI</title>
<style>
body { font-family: Arial, sans-serif; text-align:center; background:#f2f2f2; padding:40px; }
.container { background:#fff; padding:20px; border-radius:10px; display:inline-block; box-shadow:0 3px 6px rgba(0,0,0,0.1);}
img { max-width:300px; margin:20px 0; }
button { background:#4CAF50; color:white; border:none; padding:12px 25px; border-radius:6px; cursor:pointer; font-size:16px; }
button:hover { background:#3e8e41; }
.status { margin-top:20px; font-weight:bold; }
</style>
</head>
<body>

<div class="container">
    <h2>Scan QR to Pay via UPI</h2>
    <img src="uploads/<?= htmlspecialchars($qr); ?>" alt="UPI QR Code">
    <p>Total Amount: ₹<?= number_format($total,2); ?></p>
    <button id="markPaid">Mark as Paid</button>
    <p class="status" id="statusMsg"></p>
</div>

<script>
const paymentId = <?= $payment_id ?>;
document.getElementById('markPaid').addEventListener('click', ()=>{
    fetch('mark_paid.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({id: paymentId})
    })
    .then(res => res.json())
    .then(data=>{
        if(data.success){
            document.getElementById('statusMsg').textContent = "✅ Payment Successful!";
            setTimeout(()=>{ window.location.href='thankyou.php'; }, 1500);
        } else {
            document.getElementById('statusMsg').textContent = "❌ Something went wrong!";
        }
    });
});
</script>

</body>
</html>
