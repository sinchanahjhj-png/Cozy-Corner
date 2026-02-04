<?php
session_start();

// DB Config
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "admindb";
$port = 3307;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Check user login
if (!isset($_SESSION['user_id'])) {
    die("Please log in to access this page.");
}

$user_id = $_SESSION['user_id'];

// Get logged-in user info
$userInfo = null;
$stmt = $conn->prepare("SELECT fullname, email, phone FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) $userInfo = $res->fetch_assoc();

// Category
$category = $_GET['category'] ?? 'all';
$categoryTitle = ($category === 'all') ? 'All Collections' : ucfirst($category);

// Folder map
$folderMap = [
   'kitchen' => 'kitchen_img',
   'bedroom' => 'bedroom',
   'living' => 'living_img',
   'bathroom' => 'bathroom_img',
   'prayer' => 'pr_img'
];

// Query products
if ($category === 'all') {
    $query = "SELECT id, name, price, description, image_path, category FROM designs ORDER BY id ASC";
    $stmt = $conn->prepare($query);
} else {
    $query = "SELECT id, name, price, description, image_path, category FROM designs WHERE category=? ORDER BY id ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $category);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch designs
$designs = [];
while ($row = $result->fetch_assoc()) {
    $cat = strtolower(trim($row['category']));
    $folder = $folderMap[$cat] ?? 'kitchen_img';
    $row['image_path'] = "images/{$folder}/" . $row['image_path'];
    $row['category'] = $cat;
    $designs[] = $row;
}

// Fetch QR image for UPI payment
$qr_image = '';
$res = $conn->query("SELECT qr_image FROM payment_settings LIMIT 1");
if ($res && $row = $res->fetch_assoc()) $qr_image = $row['qr_image'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($categoryTitle) ?></title>
<style>
body{font-family:'Poppins',sans-serif;background:#f7f7f7;margin:0;}
.container{padding:30px;}
.products-container{display:flex;flex-wrap:wrap;gap:25px;justify-content:center;}
.product{border:1px solid #ddd;padding:12px;width:270px;text-align:center;border-radius:12px;transition:transform 0.2s;cursor:pointer;background:#fff;box-shadow:0 2px 6px rgba(0,0,0,0.1);}
.product:hover{transform:scale(1.05);}
.product img{width:100%;height:240px;object-fit:cover;border-radius:10px;}
.price{color:#e91e63;font-weight:bold;margin-top:6px;}
.preview-modal{display:none;position:fixed;z-index:2000;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);justify-content:center;align-items:center;}
.preview-content{background:white;border-radius:12px;padding:25px;width:65%;max-width:950px;display:flex;gap:20px;flex-direction:row;position:relative;}
.preview-left{background:#f0f0f0;padding:15px;border-radius:10px;display:flex;justify-content:center;align-items:center;}
.preview-left img{width:250px;height:auto;border-radius:10px;}
.preview-right{flex:1;display:flex;flex-direction:column;justify-content:center;}
.preview-right h2{font-size:2em;margin-top:0;}
.preview-right .price{font-size:1.4em;}
.preview-right p{font-size:1.1em;color:#444;line-height:1.6em;}
.preview-buttons{margin-top:25px;display:flex;gap:15px;}
.preview-buttons button{flex:1;padding:12px;border:none;color:white;font-size:17px;cursor:pointer;border-radius:8px;}
.addCartBtn{background-color:#28a745;}
.buyNowBtn{background-color:#007bff;}
.preview-close{position:absolute;top:12px;right:18px;font-size:25px;cursor:pointer;}
#cartIcon{position:fixed;top:20px;right:25px;background:#007bff;color:white;font-size:22px;padding:12px;border-radius:50%;cursor:pointer;z-index:3000;box-shadow:0 2px 6px rgba(0,0,0,0.3);}
#cartIcon span{background:#e91e63;color:white;font-size:13px;padding:2px 6px;border-radius:10px;position:absolute;top:0;right:0;}
#cartModal{display:none;position:fixed;top:0;right:0;width:370px;height:100%;background:white;box-shadow:-3px 0 8px rgba(0,0,0,0.2);z-index:2500;padding:20px;overflow-y:auto;animation:slideIn 0.3s ease;}
@keyframes slideIn{from{right:-400px;opacity:0;}to{right:0;opacity:1;}}
#cartModal h2{margin-top:0;font-size:1.5em;}
.cart-item{display:flex;align-items:center;gap:10px;border-bottom:1px solid #ddd;padding:10px 0;}
.cart-item img{width:65px;height:65px;object-fit:cover;border-radius:6px;}
.cart-item-details{flex:1;}
.cart-item-details h4{margin:0;font-size:15px;}
.cart-item-details p{margin:4px 0;color:#e91e63;}
.qty-controls{display:flex;align-items:center;gap:6px;margin-top:4px;}
.qty-controls button{padding:3px 8px;border:none;background:#007bff;color:white;border-radius:4px;cursor:pointer;}
.remove-btn{color:red;cursor:pointer;font-size:18px;}
.cart-footer{margin-top:15px;border-top:2px solid #ddd;padding-top:12px;text-align:center;}
.cart-footer h3{margin:5px 0;}
.cart-footer button{background:#28a745;color:white;border:none;padding:10px 14px;font-size:16px;border-radius:6px;cursor:pointer;}
.closeCart{position:absolute;top:15px;right:15px;font-size:24px;cursor:pointer;}
#paymentOptionsModal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);justify-content:center;align-items:center;z-index:4000;}
.payment-content{background:white;padding:20px;border-radius:12px;width:350px;text-align:center;display:flex;flex-direction:column;gap:15px;position:relative;}
.payment-content button{padding:12px;border:none;border-radius:6px;font-size:16px;cursor:pointer;color:white;}
#payCard{background:#007bff;}
#payCOD{background:#f44336;}
#payUPI{background:#4CAF50;}
.close-payment{position:absolute;top:10px;right:15px;font-size:24px;cursor:pointer;}
#upiSection {
    display: none;        
    max-height: none;    
    overflow: visible;   
    margin-top: 10px;
    text-align: center;
}
#upiSection img {
    width: 200px;         
    height: auto;         
}
#checkoutModal {
    display:none;
    justify-content:center;
    align-items:center;
    z-index:5000;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.6);
    overflow-y:auto;
}
.checkout-content {
    width:400px;
    max-width:95%;
    position:relative;
    display:flex;
    flex-direction:column;
    gap:10px;
    padding:25px;
    background:white;
    border-radius:12px;
    max-height:90vh;
    overflow-y:auto;
}
#checkoutModal input,#checkoutModal textarea{width:100%;padding:10px;border-radius:5px;border:1px solid #ccc;box-sizing:border-box;}
#checkoutModal button{width:100%;padding:12px;background:#28a745;color:#fff;border:none;border-radius:6px;cursor:pointer;margin-top:10px;font-size:16px;}
#closeCheckout{position:absolute;top:12px;right:18px;font-size:25px;cursor:pointer;}
</style>
</head>
<body>

<div class="container">
    <h3 class="title">Explore Our <?= htmlspecialchars($categoryTitle) ?></h3>
    <div class="products-container">
        <?php foreach ($designs as $d): ?>
            <div class="product" 
                data-id="<?= $d['id'] ?>" 
                data-name="<?= htmlspecialchars($d['name']) ?>" 
                data-price="<?= $d['price'] ?>" 
                data-img="<?= $d['image_path'] ?>" 
                data-desc="<?= htmlspecialchars($d['description']) ?>">
                <img src="<?= $d['image_path'] ?>" alt="<?= htmlspecialchars($d['name']) ?>">
                <h4><?= htmlspecialchars($d['name']) ?></h4>
                <div class="price">₹<?= number_format($d['price'],2) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Preview Modal -->
<div class="preview-modal" id="previewModal">
    <div class="preview-content">
        <span class="preview-close" id="closePreview">&times;</span>
        <div class="preview-left"><img src="" id="previewImg"></div>
        <div class="preview-right">
            <h2 id="previewName"></h2>
            <div class="price" id="previewPrice"></div>
            <p id="previewDesc"></p>
            <div class="preview-buttons">
                <button class="addCartBtn" id="addCartBtn">Add to Cart</button>
                <button class="buyNowBtn" id="buyNowBtn">Buy Now</button>
            </div>
        </div>
    </div>
</div>

<!-- Cart -->
<div id="cartIcon">🛒<span id="cartCount">0</span></div>
<div id="cartModal">
    <span class="closeCart" id="closeCart">&times;</span>
    <h2>Your Cart</h2>
    <div id="cartItems"></div>
    <div class="cart-footer">
        <h3>Total: ₹<span id="cartTotal">0</span></h3>
        <button id="checkoutBtn">Checkout</button>
    </div>
</div>

<!-- Payment Options -->
<div id="paymentOptionsModal">
    <div class="payment-content">
        <span class="close-payment" id="closePayment">&times;</span>
        <h3>Select Payment Method</h3>
        <button id="payCard">Card</button>
        <button id="payCOD">COD</button>
        <button id="payUPI">UPI</button>
    </div>
</div>

<!-- Checkout Modal -->
<div id="checkoutModal">
    <div class="checkout-content">
        <span id="closeCheckout">&times;</span>
        <h3>Checkout</h3>
        <input type="text" id="fullName" placeholder="Full Name" value="<?= $userInfo['fullname'] ?? '' ?>">
        <input type="email" id="email" placeholder="Email" value="<?= $userInfo['email'] ?? '' ?>">
        <input type="tel" id="phone" placeholder="Phone" value="<?= $userInfo['phone'] ?? '' ?>">
        <textarea id="address" placeholder="Address"></textarea>
        <h4>Payment Method: <span id="selectedPayment">None</span></h4>

        <!-- Card Section -->
        <div id="cardSection" style="display:none;flex-direction:column;gap:10px;">
            <input type="text" id="cardNumber" placeholder="Card Number" maxlength="16" oninput="this.value=this.value.replace(/\D/g,'')">
            <input type="text" id="cardExpiry" placeholder="Expiry (MM/YY)" maxlength="5" oninput="this.value=this.value.replace(/[^\d\/]/g,'')">
        </div>

        <!-- UPI Section -->
        <div id="upiSection" style="display:none;">
            <img src="<?= $qr_image ?>" alt="UPI QR" style="width:200px;margin-top:10px;">
        </div>

        <button id="confirmCheckout">Confirm & Pay</button>
    </div>
</div>

<script>
let cart = [];

window.onload = () => {
  const savedCart = localStorage.getItem('cart');
  if (savedCart) {
    cart = JSON.parse(savedCart);
    updateCartUI();
  }

  document.querySelectorAll('.product').forEach(p => {
    p.addEventListener('click', () => {
      const previewModal = document.getElementById('previewModal');
      previewModal.style.display = 'flex';

      document.getElementById('previewImg').src = p.dataset.img;
      document.getElementById('previewName').innerText = p.dataset.name;
      document.getElementById('previewPrice').innerText = '₹' + parseFloat(p.dataset.price).toFixed(2);
      document.getElementById('previewDesc').innerText = p.dataset.desc;

      document.getElementById('addCartBtn').onclick = () => {
        let existing = cart.findIndex(i => i.id == p.dataset.id);
        if(existing > -1){
          cart[existing].quantity++;
          alert('Item quantity updated in cart');
        } else {
          cart.push({
            id: p.dataset.id,
            name: p.dataset.name,
            price: parseFloat(p.dataset.price),
            image: p.dataset.img,
            quantity: 1
          });
          alert('Item added to cart');
        }
        updateCartUI();
        previewModal.style.display = 'none';
      };

      document.getElementById('buyNowBtn').onclick = () => {
        let existing = cart.findIndex(i => i.id == p.dataset.id);
        if(existing > -1){
          cart[existing].quantity++;
        } else {
          cart.push({
            id: p.dataset.id,
            name: p.dataset.name,
            price: parseFloat(p.dataset.price),
            image: p.dataset.img,
            quantity: 1
          });
          alert('Item added to cart');
        }
        updateCartUI();
        previewModal.style.display = 'none';
        document.getElementById('paymentOptionsModal').style.display = 'flex';
        <?php if(!empty($userInfo['fullname'])): ?>
          document.getElementById('fullName').value = "<?= htmlspecialchars($userInfo['fullname']); ?>";
          document.getElementById('email').value = "<?= htmlspecialchars($userInfo['email']); ?>";
          document.getElementById('phone').value = "<?= htmlspecialchars($userInfo['phone']); ?>";
        <?php endif; ?>
      };
    });
  });

  document.getElementById('closePreview').onclick = () => {
    document.getElementById('previewModal').style.display = 'none';
  };

  document.getElementById('cartIcon').onclick = () => {
    document.getElementById('cartModal').style.display = 'block';
  };
  document.getElementById('closeCart').onclick = () => {
    document.getElementById('cartModal').style.display = 'none';
  };

  document.getElementById('checkoutBtn').onclick = () => {
    if(cart.length === 0){
      alert('Cart is empty');
      return;
    }
    document.getElementById('paymentOptionsModal').style.display = 'flex';
  };

  document.getElementById('closePayment').onclick = () => {
    document.getElementById('paymentOptionsModal').style.display = 'none';
  };

  document.getElementById('payCard').onclick = () => {
    document.getElementById('selectedPayment').innerText = 'CARD';
    document.getElementById('paymentOptionsModal').style.display = 'none';
    document.getElementById('checkoutModal').style.display = 'flex';
    document.getElementById('cardSection').style.display = 'flex';
    document.getElementById('upiSection').style.display = 'none';
    selectedPayment = 'CARD';
  };

  document.getElementById('payCOD').onclick = () => {
    document.getElementById('selectedPayment').innerText = 'COD';
    document.getElementById('paymentOptionsModal').style.display = 'none';
    document.getElementById('checkoutModal').style.display = 'flex';
    document.getElementById('cardSection').style.display = 'none';
    document.getElementById('upiSection').style.display = 'none';
    selectedPayment = 'COD';
  };

  document.getElementById('payUPI').onclick = () => {
    document.getElementById('selectedPayment').innerText = 'UPI';
    document.getElementById('paymentOptionsModal').style.display = 'none';
    document.getElementById('checkoutModal').style.display = 'flex';
    document.getElementById('cardSection').style.display = 'none';
    document.getElementById('upiSection').style.display = 'flex';
    selectedPayment = 'UPI';
  };

  document.getElementById('closeCheckout').onclick = () => {
    document.getElementById('checkoutModal').style.display = 'none';
  };
};

function updateCartUI() {
  localStorage.setItem('cart', JSON.stringify(cart));

  const cartCount = document.getElementById('cartCount');
  const cartItems = document.getElementById('cartItems');
  const cartTotal = document.getElementById('cartTotal');

  cartCount.innerText = cart.reduce((acc, item) => acc + item.quantity, 0);

  if (cart.length === 0) {
    cartItems.innerHTML = `<p style="text-align:center;color:#777;">Cart is empty</p>`;
    cartTotal.innerText = "0.00";
    return;
  }

  cartItems.innerHTML = "";
  let total = 0;
  cart.forEach((item, index) => {
    total += parseFloat(item.price) * item.quantity;

    cartItems.innerHTML += `<div class="cart-item">
      <img src="${item.image}" alt="${item.name}">
      <div class="cart-item-details">
        <h4>${item.name}</h4>
        <p>₹${(item.price * item.quantity).toFixed(2)}</p>
        <div class="qty-controls">
          <button onclick="changeQty(${index}, -1)">-</button>
          <span>${item.quantity}</span>
          <button onclick="changeQty(${index}, 1)">+</button>
        </div>
      </div>
      <span class="remove-btn" onclick="removeCart(${index})">&times;</span>
    </div>`;
  });

  cartTotal.innerText = total.toFixed(2);
}

function changeQty(index, delta) {
  cart[index].quantity += delta;
  if (cart[index].quantity <= 0) cart.splice(index, 1);
  updateCartUI();
}

function removeCart(index) {
  cart.splice(index, 1);
  updateCartUI();
}

document.getElementById('confirmCheckout').onclick = () => {
  if(cart.length == 0){
    alert('Cart is empty');
    return;
  }

  let fullName = document.getElementById('fullName').value.trim();
  let email = document.getElementById('email').value.trim();
  let phone = document.getElementById('phone').value.trim();
  let address = document.getElementById('address').value.trim();

  if(!fullName || !email || !phone || !address){
    alert('Please fill all details');
    return;
  }

  if(selectedPayment === 'CARD'){
    let cardNumber = document.getElementById('cardNumber').value.trim();
    let cardExpiry = document.getElementById('cardExpiry').value.trim();

    if(!cardNumber || !cardExpiry){
      alert('Please fill all card details');
      return;
    }

    if(!/^\d{16}$/.test(cardNumber)){
      alert('Card number must be 16 digits');
      return;
    }

    if(!/^\d{2}\/\d{2}$/.test(cardExpiry)){
      alert('Expiry must be MM/YY');
      return;
    }
  }

  let total = cart.reduce((acc, i) => acc + i.price * i.quantity, 0);
  let itemsData = JSON.stringify(cart);

  fetch('save_order.php', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: `user_id=<?= $user_id ?>&fullName=${encodeURIComponent(fullName)}&email=${encodeURIComponent(email)}&phone=${encodeURIComponent(phone)}&address=${encodeURIComponent(address)}&items=${encodeURIComponent(itemsData)}&total=${total}&payment=${selectedPayment}`
  }).then(res => res.text())
    .then(data => {
      alert(data);
      cart = [];
      updateCartUI();
      document.getElementById('checkoutModal').style.display = 'none';
      document.getElementById('cardNumber').value = '';
      document.getElementById('cardExpiry').value = '';
    }).catch(() => alert('Something went wrong'));
};
</script>
</body>
</html>
