<?php
session_start();

date_default_timezone_set('Asia/Kolkata');

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "admindb";
$port = 3307;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->query("SET time_zone = '+05:30'");

if (!isset($_SESSION['user_id'])) {
    die("You must be logged in to place an order.");
}

$user_id = $_SESSION['user_id'];

$fullName = $_POST['fullName'] ?? '';
$email    = $_POST['email'] ?? '';
$phone    = $_POST['phone'] ?? '';
$address  = $_POST['address'] ?? '';
$items    = $_POST['items'] ?? '';
$total    = $_POST['total'] ?? 0;
$payment  = $_POST['payment'] ?? 'COD';

if (!$fullName || !$email || !$phone || !$items || !$total) {
    die("Missing required fields.");
}

$created_at = date('Y-m-d H:i:s');
$status = 'Pending';

$stmt = $conn->prepare("INSERT INTO orders (customer_name, email, phone, items, total, payment_method, created_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssdsss", $fullName, $email, $phone, $items, $total, $payment, $created_at, $status);

if ($stmt->execute()) {
    $order_id = $stmt->insert_id;

    $itemsArr = json_decode($items, true);
    if (is_array($itemsArr)) {
        $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_name, price, qty, image) VALUES (?, ?, ?, ?, ?)");
        foreach ($itemsArr as $item) {
            $mainImage = $item['image'];
            $itemStmt->bind_param("isdis", $order_id, $item['name'], $item['price'], $item['quantity'], $mainImage);
            $itemStmt->execute();
        }
        $itemStmt->close();
    }

    // ONLY SEND EMAIL ONCE AFTER EVERYTHING IS SUCCESSFUL
    $orderDetails = "Order Details:\n";
    $orderDetails .= "-----------------------------------------\n";
    foreach ($itemsArr as $item) {
        $orderDetails .= "Product: " . $item['name'] . "\n";
        $orderDetails .= "Quantity: " . $item['quantity'] . "\n";
        $orderDetails .= "Price: ₹" . $item['price'] . "\n";
        $orderDetails .= "-----------------------------------------\n";
    }
    $orderDetails .= "Payment Mode: " . $payment . "\n";
    $orderDetails .= "Total Amount: ₹" . $total . "\n";

    $email_message = "Dear $fullName,\n\nYour order has been placed successfully.\n\n$orderDetails\nThank you for shopping with us!\n\nRegards,\nYour Shop Team";

    require 'vendor/autoload.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'cozycorner929@gmail.com';
        $mail->Password   = 'jsqy dayl elsz pocq';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('cozycorner929@gmail.com', 'Cozy Corner');
        $mail->addAddress($email, $fullName);

        $mail->isHTML(false);
        $mail->Subject = "Order Confirmation";
        $mail->Body    = $email_message;

        $mail->send();
        echo 'Order placed successfully! Confirmation email sent.';
    } catch (PHPMailer\PHPMailer\Exception $e) {
        echo "Order placed, but confirmation email failed to send. Mailer Error: {$mail->ErrorInfo}";
    }
} else {
    echo "Error placing order: " . $conn->error;
}

$stmt->close();
$conn->close();
?>
