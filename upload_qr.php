<?php
session_start();
include 'db.php'; // DB connection

// Fetch QR image from DB
$qr_image = '';
$result = $conn->query("SELECT qr_image FROM payment_settings LIMIT 1");
if ($result && $row = $result->fetch_assoc()) {
    $qr_image = $row['qr_image']; // Example: 'images/uploads/1.jpeg'
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Products</title>
<style>
/* --- Minimal Styles for Cart and Payment Modal --- */
body { font-family: Arial, sans-serif; background:#f2f2f2; margin:0; padding:0; }
header { background:#222; color:#fff; padding:12px 20px; display:flex; justify-content:space-between; align-items:center; }
.cart-icon { cursor:pointer; position:relative; }
.cart-icon span { position:absolute; top:-8px; right:-8px; background:red; color:#fff; font-size:12px; width:18px; height:18px; border-radius:50%; display:flex; align-items:center; justify-content:center; }

.products { display:flex; flex-wrap:wrap; justify-content:center; gap:25px; padding:30px; }
.product { background:#fff; border-radius:10px; width:300px; text-align:center; box-shadow:0 3px 6px rgba(0,0,0,0.1); padding:10px; cursor:pointer; }
.product img { width:100%; height:200px; object-fit:contain; border-radius:10px; }

.payment-modal { display:none; align-items:center; justify-content:center; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:1000; }
.payment-content { background:#fff; border-radius:10px; padding:20px; width:90%; max-width:400px; text-align:center; position:relative; }
.close-payment { position:absolute; top:10px; right:15px; font-size:24px; cursor:pointer; }
button { cursor:pointer; padding:8px 15px; border:none; border-radius:6px; }
.upi { background:#4CAF50; color:white; }
</style>
</head>
<body>

<header>
  <h2>Products</h2>
  <div class="cart-icon">🛒 <span id="cartCount">0</span></div>
</header>

<main class="products">
<?php
// Fetch products
$query = "SELECT * FROM products";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()):
?>
  <div class="product" data-id="<?= $row['id']; ?>" data-name="<?= htmlspecialchars($row['name']); ?>" data-price="<?= $row['price']; ?>" data-image="images/<?= $row['image_front']; ?>">
    <img src="images/<?= $row['image_front']; ?>" alt="<?= $row['name']; ?>">
    <h3><?= $row['name']; ?></h3>
    <p>₹<?= number_format($row['price'],2); ?></p>
    <button class="addCartBtn">Add to Cart</button>
  </div>
<?php endwhile; ?>
</main>

<!-- Payment Modal -->
<div id="paymentModal" class="payment-modal">
  <div class="payment-content">
    <span class="close-payment">&times;</span>
    <h2>Scan QR to Pay via UPI</h2>
    <?php if(!empty($qr_image)): ?>
      <img src="<?= $qr_image ?>" alt="UPI QR Code" style="width:250px; margin:20px 0;">
      <p>Total Amount: ₹<span id="totalAmount">0.00</span></p>
      <button onclick="markAsPaid()">Mark as Paid</button>
    <?php else: ?>
      <p style="color:red;">QR code not set by admin!</p>
    <?php endif; ?>
  </div>
</div>

<script>
// Cart logic
let cart = JSON.parse(sessionStorage.getItem('cart')) || [];
updateCartCount();

document.querySelectorAll('.addCartBtn').forEach(btn=>{
  btn.addEventListener('click', e=>{
    const prod = e.target.closest('.product');
    const id = prod.dataset.id;
    const exists = cart.find(i=>i.id==id);
    if(!exists){
      cart.push({id:id, name:prod.dataset.name, price:parseFloat(prod.dataset.price), quantity:1, image:prod.dataset.image});
      sessionStorage.setItem('cart', JSON.stringify(cart));
      alert('✅ Item added to cart!');
      updateCartCount();
    } else {
      alert('⚠️ Item already in cart!');
    }
  });
});

function updateCartCount(){
  document.getElementById('cartCount').textContent = cart.reduce((sum,i)=>sum+i.quantity,0);
}

// Open Payment Modal
function openPaymentModal(){
  if(cart.length==0){ alert('Cart is empty!'); return; }
  let total = cart.reduce((sum,i)=>sum+i.price*i.quantity,0);
  document.getElementById('totalAmount').textContent = total.toFixed(2);
  document.getElementById('paymentModal').style.display = 'flex';
}

document.querySelector('.close-payment').onclick = ()=>{
  document.getElementById('paymentModal').style.display = 'none';
};

// Mark as Paid function (example)
function markAsPaid(){
  alert('✅ Payment marked as paid!');
  cart = [];
  sessionStorage.setItem('cart', JSON.stringify(cart));
  updateCartCount();
  document.getElementById('paymentModal').style.display = 'none';
}

// Simulate Buy Now → Pay with UPI
document.addEventListener('keydown', e=>{
  // Example: open modal manually
  if(e.key=='p'){ openPaymentModal(); }
});
</script>

</body>
</html>
