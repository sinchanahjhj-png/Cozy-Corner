
<?php
session_start();


// Database connection
$host = 'localhost';
$dbname = 'admindb';
$username = 'root';
$password = '';
$port = 3307;


try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;port=$port", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect: " . $e->getMessage());
}


// Fetch products
$stmt = $pdo->query("SELECT * FROM new_arrivals");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Fetch logged-in user info
$userInfo = ['fullname'=>'','email'=>'','phone'=>''];
if(isset($_SESSION['user_id'])){
    $stmt = $pdo->prepare("SELECT fullname,email,phone FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if($user) $userInfo = $user;
}


// UPI QR Image
$qr_image = 'images/uploads/1.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>New Arrivals</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:0;}
header{background:#222;color:#fff;display:flex;justify-content:space-between;align-items:center;padding:12px 20px;}
.products{display:flex;flex-wrap:wrap;justify-content:center;gap:25px;padding:30px;}
.product{background:#fff;border-radius:10px;width:260px;text-align:center;box-shadow:0 3px 6px rgba(0,0,0,0.1);padding:10px;cursor:pointer;}
.product img{width:100%;height:250px;object-fit:cover;border-radius:10px;transition:transform .3s;}
.product img:hover{transform:scale(1.05);}
.product h3{margin:8px 0;font-size:18px;}
.product p{color:#333;}
.preview-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);align-items:center;justify-content:center;z-index:1000;}
.preview-content{background:#fff;border-radius:10px;padding:25px;width:90%;max-width:700px;text-align:center;position:relative;}
.preview-content img{width:100%;max-height:300px;object-fit:contain;border-radius:10px;}
.close-preview{position:absolute;top:10px;right:15px;font-size:22px;cursor:pointer;color:#333;}
.nav-btn{background:#333;color:#fff;border:none;padding:6px 12px;border-radius:6px;margin:10px;cursor:pointer;font-size:14px;}
.nav-btn:disabled{background:#aaa;cursor:not-allowed;}
.action-buttons{margin-top:10px;}
.action-buttons button{background:#007bff;color:#fff;border:none;padding:8px 15px;border-radius:6px;cursor:pointer;margin:5px;font-size:14px;}
.action-buttons button:hover{background:#0056b3;}
.cart-icon{cursor:pointer;position:relative;}
.cart-icon span{position:absolute;top:-8px;right:-8px;background:red;color:#fff;font-size:12px;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;}
#cartOverlay{position:fixed;inset:0;background:rgba(0,0,0,.4);display:none;z-index:1500;}
#cartSidebar{position:fixed;top:0;right:-400px;width:300px;height:100%;background:#fff;box-shadow:-3px 0 6px rgba(0,0,0,.2);padding:15px;overflow-y:auto;transition:.4s ease;z-index:2000;}
#cartSidebar.active{right:0;}
#cartSidebar h2{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;}
#cartSidebar button.closeCart{font-size:24px;border:none;background:none;cursor:pointer;}
.payment-modal,.checkout-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);align-items:center;justify-content:center;z-index:3000;}
.payment-content,.checkout-content{background:#fff;border-radius:10px;padding:25px;width:90%;max-width:500px;text-align:center;position:relative;max-height:90vh;overflow-y:auto;}
.payment-content button,.checkout-content button{margin:8px;padding:10px 15px;border:none;border-radius:6px;cursor:pointer;font-size:14px;}
.payment-content button:hover,.checkout-content button:hover{background:#0056b3;color:#fff;}
.close-modal{position:absolute;top:10px;right:15px;font-size:22px;cursor:pointer;color:#333;}
.checkout-content input{width:90%;padding:8px;margin:6px 0;border:1px solid #ccc;border-radius:6px;}
#cardSection,#upiSection{display:none;flex-direction:column;align-items:center;}
/* ✅ Updated UPI Section (scrolls form, fixed QR) */
#upiSection{display:none;flex-direction:column;align-items:center;text-align:center;padding:10px;gap:10px;}
#upiSection .qr-container{position:sticky;top:10px;background:#fff;padding:10px;border-radius:10px;box-shadow:0 0 10px rgba(0,0,0,0.1);}
#upiSection img{width:220px;height:220px;object-fit:contain;border:2px solid #ddd;border-radius:10px;}
</style>
</head>
<body>
<header>
  <button onclick="window.location.href='menu.html'">⬅ Back</button>
  <div id="cartIcon" class="cart-icon">🛒 <span id="cartCount">0</span></div>
</header>
<main>
  <div class="products">
    <?php foreach($products as $product): ?>
    <div class="product"
      data-id="<?= $product['id'];?>"
      data-name="<?= htmlspecialchars($product['name']);?>"
      data-price="<?= $product['price'];?>"
      data-desc="<?= htmlspecialchars($product['description']??'No description available.');?>"
      data-front="images/new_arrivals/<?= $product['image_front'];?>"
      data-left="images/new_arrivals/<?= $product['image_left'];?>"
      data-right="images/new_arrivals/<?= $product['image_right'];?>">
      <img src="images/new_arrivals/<?= $product['image_front'];?>" alt="<?= htmlspecialchars($product['name']);?>">
      <h3><?= htmlspecialchars($product['name']);?></h3>
      <p>₹<?= number_format($product['price'],2);?></p>
    </div>
    <?php endforeach;?>
  </div>
</main>


<!-- Preview Modal -->
<div id="previewModal" class="preview-modal">
  <div class="preview-content">
    <span class="close-preview">&times;</span>
    <h2 id="pName"></h2>
    <img id="pImage" src="" alt="Product">
    <p id="pDesc" style="font-size:14px;color:#444;"></p>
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
<div id="cartOverlay"></div>
<div id="cartSidebar">
  <h2>My Cart <button class="closeCart" onclick="closeCart()">&times;</button></h2>
  <div id="cartItems"></div>
  <hr>
  <p style="text-align:right;font-weight:bold;">Total: ₹<span id="cartTotal">0.00</span></p>
  <button onclick="checkout()" style="width:100%;padding:12px;background:#007bff;color:#fff;border:none;border-radius:6px;cursor:pointer;">Buy Now</button>
</div>


<!-- Payment Modal -->
<div id="paymentOptionsModal" class="payment-modal">
  <div class="payment-content">
    <span id="closePayment" class="close-modal">&times;</span>
    <h2>Select Payment</h2>
    <button id="payCard">Card</button>
    <button id="payUPI">UPI</button>
    <button id="payCOD">Cash on Delivery</button>
  </div>
</div>


<!-- Checkout Modal -->
<div id="checkoutModal" class="checkout-modal">
  <div class="checkout-content">
    <span id="closeCheckout" class="close-modal">&times;</span>
    <h2>Checkout - <span id="selectedPayment"></span></h2>
    <input type="text" id="fullName" placeholder="Full Name" value="<?= htmlspecialchars($userInfo['fullname']);?>">
    <input type="email" id="email" placeholder="Email" value="<?= htmlspecialchars($userInfo['email']);?>">
    <input type="text" id="phone" placeholder="Phone" value="<?= htmlspecialchars($userInfo['phone']);?>">
    <input type="text" id="address" placeholder="Address" value="">
    <div id="cardSection">
      <input type="text" id="cardNumber" placeholder="Card Number (16 digits)" maxlength="16" oninput="this.value=this.value.replace(/\D/g,'')">
      <input type="text" id="cardExpiry" placeholder="MM/YY">
    </div>


    <!-- ✅ Updated Scrollable UPI Section -->
    <div id="upiSection">
      <div class="qr-container">
        <img src="<?= $qr_image ?>" alt="UPI QR">
      </div>
      <p>Scan the QR to Pay</p>
    </div>


    <button id="confirmCheckout">Confirm & Pay</button>
  </div>
</div>


<script>
let currentProduct={};let currentIndex=0;const views=["front","left","right"];
document.querySelectorAll('.product').forEach(item=>{
  item.addEventListener('click',()=>{
    currentProduct={id:item.dataset.id,name:item.dataset.name,price:parseFloat(item.dataset.price),desc:item.dataset.desc,front:item.dataset.front,left:item.dataset.left,right:item.dataset.right};
    currentIndex=0;openPreview();
  });
});
function openPreview(){document.getElementById('previewModal').style.display='flex';document.getElementById('pName').textContent=currentProduct.name;document.getElementById('pPrice').textContent=currentProduct.price.toFixed(2);document.getElementById('pDesc').textContent=currentProduct.desc;updateImage();}
function updateImage(){document.getElementById('pImage').src=currentProduct[views[currentIndex]];document.getElementById('prevBtn').disabled=currentIndex===0;document.getElementById('nextBtn').disabled=currentIndex===views.length-1;}
document.querySelector('.close-preview').onclick=()=>{document.getElementById('previewModal').style.display='none';}
document.getElementById('prevBtn').onclick=()=>{if(currentIndex>0){currentIndex--;updateImage();}}
document.getElementById('nextBtn').onclick=()=>{if(currentIndex<views.length-1){currentIndex++;updateImage();}}

// Unified cart functions for all products and categories
function getCart(){return JSON.parse(sessionStorage.getItem('cart'))||[];}
function saveCart(cart){sessionStorage.setItem('cart',JSON.stringify(cart));updateCartCount();renderCart();}
function updateCartCount(){document.getElementById('cartCount').textContent=getCart().reduce((acc,item)=>acc+item.quantity,0);}

function addToCart(product){
  let cart = getCart();
  let existingIndex = cart.findIndex(i => i.id === product.id);
  if(existingIndex > -1){
    cart[existingIndex].quantity++;
    alert("Item quantity updated in cart!");
  } else {
    cart.push({...product, quantity:1});
    alert("Item added to cart!");
  }
  saveCart(cart);
}

document.getElementById('addCartBtn').onclick = () => {
  addToCart({ 
    id: currentProduct.id, 
    name: currentProduct.name, 
    price: currentProduct.price, 
    image: currentProduct.front 
  });
  document.getElementById('previewModal').style.display = 'none';
};

document.getElementById('buyNowBtn').onclick = () => {
  addToCart({ 
    id: currentProduct.id, 
    name: currentProduct.name, 
    price: currentProduct.price, 
    image: currentProduct.front 
  });
  document.getElementById('previewModal').style.display = 'none';
  document.getElementById('paymentOptionsModal').style.display = 'flex';
  <?php if(!empty($userInfo['fullname'])): ?>
  document.getElementById('fullName').value="<?= htmlspecialchars($userInfo['fullname']);?>";
  document.getElementById('email').value="<?= htmlspecialchars($userInfo['email']);?>";
  document.getElementById('phone').value="<?= htmlspecialchars($userInfo['phone']);?>";
  <?php endif;?>
};


const paymentModal=document.getElementById('paymentOptionsModal');
document.getElementById('closePayment').onclick=()=>paymentModal.style.display='none';
let selectedPayment='';
document.getElementById('payCard').onclick=()=>{selectedPayment='CARD';document.getElementById('selectedPayment').innerText='CARD';paymentModal.style.display='none';document.getElementById('checkoutModal').style.display='flex';document.getElementById('cardSection').style.display='flex';document.getElementById('upiSection').style.display='none';};
document.getElementById('payCOD').onclick=()=>{selectedPayment='COD';document.getElementById('selectedPayment').innerText='COD';paymentModal.style.display='none';document.getElementById('checkoutModal').style.display='flex';document.getElementById('cardSection').style.display='none';document.getElementById('upiSection').style.display='none';};
document.getElementById('payUPI').onclick=()=>{selectedPayment='UPI';document.getElementById('selectedPayment').innerText='UPI';paymentModal.style.display='none';document.getElementById('checkoutModal').style.display='flex';document.getElementById('cardSection').style.display='none';document.getElementById('upiSection').style.display='flex';};
document.getElementById('closeCheckout').onclick=()=>document.getElementById('checkoutModal').style.display='none';


document.getElementById('confirmCheckout').onclick=()=>{
  let cart=getCart();
  if(cart.length===0){alert('Cart is empty');return;}
  let fullName=document.getElementById('fullName').value.trim();
  let email=document.getElementById('email').value.trim();
  let phone=document.getElementById('phone').value.trim();
  let address=document.getElementById('address').value.trim();
  if(!fullName||!email||!phone||!address){alert('Please fill all details');return;}
  if(selectedPayment==='CARD'){
    let cardNumber=document.getElementById('cardNumber').value.trim();
    let cardExpiry=document.getElementById('cardExpiry').value.trim();
    if(!cardNumber||!cardExpiry){alert('Please fill card details');return;}
    if(!/^\d{16}$/.test(cardNumber)){alert('Card number must be 16 digits');return;}
    if(!/^\d{2}\/\d{2}$/.test(cardExpiry)){alert('Expiry must be MM/YY');return;}
  }
  let total=cart.reduce((acc,i)=>acc+i.price*i.quantity,0);
  let itemsData=JSON.stringify(cart);
  fetch('save_order1.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`items=${encodeURIComponent(itemsData)}&total=${total}&payment=${selectedPayment}&fullName=${encodeURIComponent(fullName)}&email=${encodeURIComponent(email)}&phone=${encodeURIComponent(phone)}&address=${encodeURIComponent(address)}`})
  .then(res=>res.text())
  .then(data=>{alert(data);sessionStorage.removeItem('cart');updateCartCount();renderCart();document.getElementById('checkoutModal').style.display='none';})
  .catch(err=>alert('Something went wrong'));
};


const cartIcon=document.getElementById('cartIcon');
const cartOverlay=document.getElementById('cartOverlay');
const cartSidebar=document.getElementById('cartSidebar');
cartIcon.addEventListener('click',()=>openCart());
cartOverlay.addEventListener('click',()=>closeCart());


function openCart(){cartSidebar.classList.add('active');cartOverlay.style.display='block';renderCart();}
function closeCart(){cartSidebar.classList.remove('active');cartOverlay.style.display='none';}


function renderCart(){
  const cart=getCart();
  const cartItems=document.getElementById('cartItems');
  cartItems.innerHTML='';
  let total=0;
  if(cart.length===0){
    cartItems.innerHTML=`<p style="text-align:center;color:#777;">Cart is empty</p>`;
    document.getElementById('cartTotal').textContent="0.00";
    return;
  }
  cart.forEach((item,index)=>{
    total+=item.price*item.quantity;
    const div=document.createElement('div');
    div.style.display="flex";div.style.alignItems="center";div.style.marginBottom="12px";
    div.innerHTML=`<img src="${item.image}" style="width:60px;height:60px;object-fit:cover;border-radius:6px;margin-right:10px;">
    <div style="flex:1;">
      <p style="margin:0;font-weight:bold;">${item.name}</p>
      <p style="margin:0;font-size:14px;">₹${item.price.toFixed(2)}</p>
      <div style="display:flex;align-items:center;margin-top:5px;">
        <button onclick="updateQty(${index},-1)" style="width:22px;">-</button>
        <span style="margin:0 8px;">${item.quantity}</span>
        <button onclick="updateQty(${index},1)" style="width:22px;">+</button>
      </div>
    </div>
    <button onclick="removeItem(${index})" style="background:red;color:#fff;border:none;padding:5px 8px;border-radius:5px;cursor:pointer;">X</button>`;
    cartItems.appendChild(div);
  });
  document.getElementById('cartTotal').textContent=total.toFixed(2);
}
function updateQty(index,change){let cart=getCart();cart[index].quantity+=change;if(cart[index].quantity<=0)cart.splice(index,1);saveCart(cart);}
function removeItem(index){let cart=getCart();cart.splice(index,1);saveCart(cart);}
function checkout(){closeCart();document.getElementById('paymentOptionsModal').style.display='flex';}
updateCartCount();
</script>
</body>
</html>
