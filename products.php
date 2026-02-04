<?php
session_start();
include 'db.php'; // your DB connection

// Initialize cart session
if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Fetch products
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
if($category==='all'){
    $query = "SELECT * FROM products";
    $result = $conn->query($query);
} else {
    $stmt = $conn->prepare("SELECT * FROM products WHERE category=?");
    $stmt->bind_param("s",$category);
    $stmt->execute();
    $result = $stmt->get_result();
}

// Fetch logged-in user info
$userInfo = ['fullname'=>'','email'=>'','phone'=>''];
if(isset($_SESSION['user_id'])){
    $stmt = $conn->prepare("SELECT fullname,email,phone FROM users WHERE id=? LIMIT 1");
    $stmt->bind_param("i",$_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if($res->num_rows>0){
        $userInfo = $res->fetch_assoc();
    }
}

// Fetch QR image from DB
$qr_image='';
$qr_result = $conn->query("SELECT qr_image FROM payment_settings LIMIT 1");
if($qr_result && $row=$qr_result->fetch_assoc()) $qr_image=$row['qr_image'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products</title>
<style>
body{font-family:Arial,sans-serif;margin:0;padding:0;background:#f2f2f2;}
header{background:#222;color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center;}
.products{display:flex;flex-wrap:wrap;justify-content:center;gap:25px;padding:20px;}
.product{background:#fff;width:260px;text-align:center;border-radius:10px;box-shadow:0 3px 6px rgba(0,0,0,0.1);padding:10px;cursor:pointer;}
.product img {width:100%;height:350px;object-fit:cover;border-radius:10px;transition:0.3s;}
.product img:hover{transform:scale(1.05);}
.product h3{margin:8px 0;font-size:18px;}
.product p{color:#333;}
.preview-modal,.payment-modal,.checkout-modal,.upi-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);align-items:center;justify-content:center;z-index:1000;}
.preview-content,.payment-content,.checkout-content,.upi-content{background:#fff;border-radius:10px;padding:20px;width:90%;max-width:500px;position:relative;text-align:center;}
.preview-content img,.upi-content img{width:100%;max-height:300px;border-radius:10px;object-fit:contain;}
.close-preview,.close-payment,.close-checkout,.close-upi{position:absolute;top:10px;right:15px;font-size:24px;cursor:pointer;}
.nav-btn{background:#333;color:#fff;border:none;padding:6px 12px;border-radius:6px;margin:10px;cursor:pointer;}
.nav-btn:disabled{background:#aaa;cursor:not-allowed;}
.action-buttons{margin-top:10px;}
.action-buttons button{background:#007bff;color:#fff;border:none;padding:8px 15px;border-radius:6px;margin:5px;cursor:pointer;}
.action-buttons button:hover{background:#0056b3;}
.cart-icon{position:relative;cursor:pointer;}
.cart-icon span{position:absolute;top:-8px;right:-8px;background:red;color:#fff;font-size:12px;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;}
#cartSidebar{position:fixed;top:0;right:-400px;width:300px;height:100%;background:#fff;box-shadow:-3px 0 6px rgba(0,0,0,0.2);padding:15px;overflow-y:auto;transition:.4s ease;z-index:2000;}
#cartSidebar.active{right:0;}
#cartSidebar h2{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;}
#cartSidebar button.closeCart{font-size:24px;border:none;background:none;cursor:pointer;}
.payment-content button,.checkout-content button{margin:8px;padding:10px 15px;border:none;border-radius:6px;cursor:pointer;font-size:14px;}
.checkout-content input{width:90%;padding:8px;margin:6px 0;border:1px solid #ccc;border-radius:6px;}
#cardSection,#upiSection{display:none;flex-direction:column;align-items:center;}
#upiSection{display:flex;flex-direction:column;align-items:center;text-align:center;padding:10px;gap:10px;}
#upiSection img{width:220px;height:220px;object-fit:contain;border:2px solid #ddd;border-radius:10px;}
</style>
</head>
<body>
<header>
  <button onclick="window.location.href='pro.html'">⬅ Back</button>
  <div id="cartIcon" class="cart-icon">🛒 <span id="cartCount">0</span></div>
</header>
<main class="products">
<?php while($row=$result->fetch_assoc()): ?>
<div class="product"
  data-id="<?= $row['id'];?>"
  data-name="<?= htmlspecialchars($row['name']);?>"
  data-price="<?= $row['price'];?>"
  data-desc="<?= htmlspecialchars($row['description']);?>"
  data-front="images/<?= $row['image_front'];?>"
  data-left="images/<?= $row['image_left'];?>"
  data-right="images/<?= $row['image_right'];?>">
  <img src="images/<?= $row['image_front'];?>" alt="<?= htmlspecialchars($row['name']);?>">
  <h3><?= htmlspecialchars($row['name']);?></h3>
  <p>₹<?= number_format($row['price'],2);?></p>
</div>
<?php endwhile; ?>
</main>

<!-- Preview Modal -->
<div id="previewModal" class="preview-modal">
  <div class="preview-content">
    <span class="close-preview">&times;</span>
    <h2 id="pName"></h2>
    <img id="pImage" src="">
    <p id="pDesc"></p>
    <p><strong>₹<span id="pPrice"></span></strong></p>
    <div>
      <button id="prevBtn" class="nav-btn">◀ Prev</button>
      <button id="nextBtn" class="nav-btn">Next ▶</button>
    </div>
    <div class="action-buttons">
      <button id="addCartBtn">Add to Cart</button>
      <button id="buyNowBtn">Buy Now</button>
    </div>
  </div>
</div>

<!-- Cart Sidebar -->
<div id="cartSidebar">
  <h2>My Cart <button class="closeCart" onclick="closeCart()">&times;</button></h2>
  <div id="cartItems"></div>
  <hr>
  <p style="text-align:right;font-weight:bold;">Total: ₹<span id="cartTotal">0.00</span></p>
  <button onclick="checkout()">Buy Now</button>
</div>

<!-- Payment Modal -->
<div id="paymentOptionsModal" class="payment-modal">
  <div class="payment-content">
    <span id="closePayment" class="close-payment">&times;</span>
    <h2>Select Payment</h2>
    <button id="payCard">Card</button>
    <button id="payUPI">UPI</button>
    <button id="payCOD">Cash on Delivery</button>
  </div>
</div>

<!-- Checkout Modal -->
<div id="checkoutModal" class="checkout-modal">
  <div class="checkout-content">
    <span id="closeCheckout" class="close-checkout">&times;</span>
    <h2>Checkout - <span id="selectedPayment"></span></h2>
    <input type="text" id="fullName" value="<?= htmlspecialchars($userInfo['fullname']);?>">
    <input type="email" id="email" value="<?= htmlspecialchars($userInfo['email']);?>">
    <input type="text" id="phone" value="<?= htmlspecialchars($userInfo['phone']);?>">
    <input type="text" id="address" placeholder="Address">
    <div id="cardSection">
      <input type="text" id="cardNumber" placeholder="Card Number">
      <input type="text" id="cardExpiry" placeholder="MM/YY">
    </div>
    <div id="upiSection">
      <img src="<?= $qr_image ?>" alt="UPI QR">
      <p>Scan QR to Pay</p>
    </div>
    <button id="confirmCheckout">Confirm & Pay</button>
  </div>
</div>

<script>
// ===== PRODUCT PREVIEW =====
let currentProduct={}, currentIndex=0, views=['front','left','right'];
document.querySelectorAll('.product').forEach(p=>{
  p.addEventListener('click',()=>{
    currentProduct={id:p.dataset.id,name:p.dataset.name,price:parseFloat(p.dataset.price),desc:p.dataset.desc,front:p.dataset.front,left:p.dataset.left,right:p.dataset.right};
    currentIndex=0; openPreview();
  });
});
function openPreview(){
  document.getElementById('previewModal').style.display='flex';
  document.getElementById('pName').textContent=currentProduct.name;
  document.getElementById('pPrice').textContent=currentProduct.price.toFixed(2);
  document.getElementById('pDesc').textContent=currentProduct.desc;
  updateImage();
}
function updateImage(){
  document.getElementById('pImage').src=currentProduct[views[currentIndex]];
  document.getElementById('prevBtn').disabled=currentIndex===0;
  document.getElementById('nextBtn').disabled=currentIndex===views.length-1;
}
document.querySelector('.close-preview').onclick=()=>document.getElementById('previewModal').style.display='none';
document.getElementById('prevBtn').onclick=()=>{if(currentIndex>0){currentIndex--;updateImage();}};
document.getElementById('nextBtn').onclick=()=>{if(currentIndex<views.length-1){currentIndex++;updateImage();}};

// ===== CART FUNCTIONS =====
function getCart(){return JSON.parse(sessionStorage.getItem('cart')||'[]');}
function saveCart(cart){sessionStorage.setItem('cart',JSON.stringify(cart));renderCart();updateCartCount();}
function updateCartCount(){let totalQty=getCart().reduce((sum,i)=>sum+i.quantity,0);document.getElementById('cartCount').textContent=totalQty;}
function renderCart(){
  const cart=getCart();const container=document.getElementById('cartItems');container.innerHTML='';
  if(cart.length===0){container.innerHTML='<p>Cart empty</p>';document.getElementById('cartTotal').innerText='0.00';return;}
  let total=0; cart.forEach((item,i)=>{
    total+=item.price*item.quantity;
    const div=document.createElement('div'); div.style.display='flex'; div.style.alignItems='center'; div.style.marginBottom='10px';
    div.innerHTML=`<img src="${item.image}" style="width:60px;height:60px;object-fit:cover;border-radius:5px;margin-right:10px;">
    <div style="flex:1;">
      <p>${item.name}</p>
      <p>₹${item.price.toFixed(2)}</p>
      <div><button onclick="updateQty(${i},-1)">-</button> <span>${item.quantity}</span> <button onclick="updateQty(${i},1)">+</button></div>
    </div>
    <button onclick="removeItem(${i})">X</button>`;
    container.appendChild(div);
  });
  document.getElementById('cartTotal').innerText=total.toFixed(2);
}
function updateQty(i,change){let cart=getCart();cart[i].quantity+=change;if(cart[i].quantity<=0)cart.splice(i,1);saveCart(cart);}
function removeItem(i){let cart=getCart();cart.splice(i,1);saveCart(cart);}
document.getElementById('addCartBtn').onclick=()=>{
  let cart=getCart(); let index=cart.findIndex(p=>p.id===currentProduct.id);
  if(index>-1){cart[index].quantity++;}else{cart.push({id:currentProduct.id,name:currentProduct.name,price:currentProduct.price,image:currentProduct.front,quantity:1});}
  saveCart(cart); alert('Added to cart!');
};
document.getElementById('buyNowBtn').onclick=()=>{
  let cart=getCart(); let index=cart.findIndex(p=>p.id===currentProduct.id);
  if(index>-1){cart[index].quantity++;}else{cart.push({id:currentProduct.id,name:currentProduct.name,price:currentProduct.price,image:currentProduct.front,quantity:1});}
  saveCart(cart); document.getElementById('previewModal').style.display='none'; document.getElementById('paymentOptionsModal').style.display='flex';
};

// Cart sidebar open/close
const cartSidebar=document.getElementById('cartSidebar');
document.getElementById('cartIcon').onclick=()=>{renderCart(); cartSidebar.classList.add('active');};
function closeCart(){cartSidebar.classList.remove('active');}
function checkout(){cartSidebar.classList.remove('active'); document.getElementById('paymentOptionsModal').style.display='flex';}

// Payment selection
let selectedPayment='';
document.getElementById('payCard').onclick=()=>{selectedPayment='CARD';document.getElementById('selectedPayment').innerText='CARD'; showCheckout('card');};
document.getElementById('payUPI').onclick=()=>{selectedPayment='UPI';document.getElementById('selectedPayment').innerText='UPI'; showCheckout('upi');};
document.getElementById('payCOD').onclick=()=>{selectedPayment='COD';document.getElementById('selectedPayment').innerText='COD'; showCheckout('cod');};
function showCheckout(type){document.getElementById('paymentOptionsModal').style.display='none'; document.getElementById('checkoutModal').style.display='flex';
document.getElementById('cardSection').style.display=type==='card'?'flex':'none';
document.getElementById('upiSection').style.display=type==='upi'?'flex':'none';}

// Close modals
document.getElementById('closePayment').onclick=()=>document.getElementById('paymentOptionsModal').style.display='none';
document.getElementById('closeCheckout').onclick=()=>document.getElementById('checkoutModal').style.display='none';

// ===== CONFIRM CHECKOUT =====
document.getElementById('confirmCheckout').onclick=()=>{
  let cart=getCart(); 
  if(cart.length===0){alert('Cart empty'); return;}
  let fullname=document.getElementById('fullName').value.trim();
  let email=document.getElementById('email').value.trim();
  let phone=document.getElementById('phone').value.trim();
  let address=document.getElementById('address').value.trim();
  if(!fullname||!email||!phone||!address){alert('Please fill all required fields'); return;}
  
  if(selectedPayment==='CARD'){
    let cardNumber = document.getElementById('cardNumber').value.trim();
    let cardExpiry = document.getElementById('cardExpiry').value.trim();

    // Card number validation: must be numeric, only digits, length 16
    if (!/^\d{16}$/.test(cardNumber)) {
      alert('Card number must be exactly 16 digits and contain only numbers.');
      return;
    }

    // Card expiry validation: MM/YY and not expired
    if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(cardExpiry)) {
      alert('Expiry must be in MM/YY format.');
      return;
    }
    let [mm, yy] = cardExpiry.split('/');
    let expMonth = parseInt(mm, 10);
    let expYear = 2000 + parseInt(yy, 10);

    let now = new Date();
    let thisMonth = now.getMonth() + 1; // JS months are 0-based
    let thisYear = now.getFullYear();

    if (expYear < thisYear || (expYear === thisYear && expMonth < thisMonth)) {
      alert('Card is expired. Please use a valid card.');
      return;
    }
  }
  
  let formData=new FormData();
  formData.append('fullName',fullname);
  formData.append('email',email);
  formData.append('phone',phone);
  formData.append('address',address);
  formData.append('items',JSON.stringify(cart));
  formData.append('total',cart.reduce((a,b)=>a+b.price*b.quantity,0));
  formData.append('payment',selectedPayment||'COD');
  
  fetch('save_order1.php',{method:'POST',body:formData})
    .then(res=>res.text())
    .then(msg=>{
      alert(msg);
      sessionStorage.removeItem('cart'); 
      renderCart(); 
      document.getElementById('checkoutModal').style.display='none';
    })
    .catch(e=>alert('Error placing order'));
};

// Initial render
updateCartCount(); renderCart();
</script>
</body>
</html>
