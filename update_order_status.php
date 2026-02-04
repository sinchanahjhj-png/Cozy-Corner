<?php
include 'db.php';

header('Content-Type: application/json');

if (isset($_POST['order_id'], $_POST['status'])) {
    $order_id = intval($_POST['order_id']);
    $status = $_POST['status'];
    $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

    if ($status === 'Accepted') {
        $shippedDate = date('Y-m-d H:i:s', strtotime('+2 days'));
        $deliveredDate = date('Y-m-d H:i:s', strtotime('+4 days'));

        $sql = "UPDATE orders 
                SET status='Accepted', tracking_status='Order Accepted',
                    shipped_date='$shippedDate',
                    delivered_date='$deliveredDate'
                WHERE id='$order_id'";
        $email_status = 'accepted';
    } elseif ($status === 'Rejected' || $status === 'Pending') {
        if ($status === 'Rejected' && empty($reason)) {
            echo json_encode(['success' => false, 'message' => 'Rejection reason required']);
            exit;
        }
        $sql = "UPDATE orders SET status='$status', tracking_status='$status'"
             . ($status === 'Rejected' ? ", rejection_reason='" . mysqli_real_escape_string($conn, $reason) . "'" : "")
             . " WHERE id='$order_id'";
        $email_status = $status === 'Rejected' ? 'rejected' : '';
    } else {
        echo json_encode(['success'=>false, 'message'=>'Invalid status']);
        exit;
    }

    if (mysqli_query($conn, $sql)) {
        $res = mysqli_query($conn, "SELECT email, customer_name, items, total, payment_method FROM orders WHERE id='$order_id' LIMIT 1");
        if ($row = mysqli_fetch_assoc($res)) {
            $user_email = $row['email'];
            $user_name = $row['customer_name'];
            $itemsArr = json_decode($row['items'], true);
            $payment = $row['payment_method'];
            $total = $row['total'];

            if ($email_status && !empty($user_email)) {
                require 'vendor/autoload.php';
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);

                $orderDetails = "Order Details:\n------------------------------------------------\n";
                foreach ($itemsArr as $item) {
                    $orderDetails .= "Product: " . $item['name'] . "\n";
                    $orderDetails .= "Quantity: " . $item['quantity'] . "\n";
                    $orderDetails .= "Price: ₹" . $item['price'] . "\n------------------------------------------------\n";
                }
                $orderDetails .= "Payment Mode: " . $payment . "\n";
                $orderDetails .= "Total Amount: ₹" . $total . "\n";

                if ($email_status == 'accepted') {
                    $mail_subject = "Order Accepted";
                    $mail_body = "Dear $user_name,\n\nYour order  has been accepted and is being processed.\n\n$orderDetails\nRegards,\nYour Shop Team";
                } elseif ($email_status == 'rejected') {
                    $mail_subject = "Order Rejected";
                    $mail_body = "Dear $user_name,\n\nWe regret to inform you that your order  has been rejected.";
                    if ($reason) $mail_body .= "\nReason: $reason\n";
                    $mail_body .= "\n$orderDetails\nFor any queries, please contact support.\n\nRegards,\nYour Shop Team";
                }

                try {
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'cozycorner929@gmail.com';
                    $mail->Password = 'jsqy dayl elsz pocq';
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    $mail->setFrom('cozycorner929@gmail.com', 'Cozy Corner');
                    $mail->addAddress($user_email, $user_name);

                    $mail->isHTML(false);
                    $mail->Subject = $mail_subject;
                    $mail->Body = $mail_body;

                    $mail->send();
                } catch (Exception $e) {
                    // Optional: log or handle mail error
                }
            }
        }
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
}
