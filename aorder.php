<?php
include 'db.php';

$sql = "SELECT id, customer_name, email, phone, items, total, payment_method, created_at, status FROM orders";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Orders</title>
<style>
    body { font-family: Arial, sans-serif; margin: 0; padding: 0; }
    .header { display:flex; justify-content:space-between; align-items:center; padding:20px; background:#f4f4f4; }
    .header h1 { margin:0; font-size:24px; }
    .back-button { padding:10px 20px; background:#4CAF50; color:white; border:none; text-decoration:none; font-size:16px; }
    table { width:100%; border-collapse: collapse; margin-top:20px; }
    table, th, td { border:1px solid black; }
    th, td { padding:12px; text-align:left; vertical-align:top; }
    th { background:#f2f2f2; }
    .action-btn { padding:6px 12px; border:none; border-radius:5px; cursor:pointer; margin-right:5px; }
    .accept-btn { background:#4CAF50; color:white; }
    .reject-btn { background:#f44336; color:white; }
    .pending { color: orange; font-weight:bold; }
    .accepted { color: green; font-weight:bold; }
    .rejected { color: red; font-weight:bold; }
    .cancelled { color: gray; font-weight:bold; }
    .product-img { width:60px; height:60px; object-fit:cover; border-radius:6px; margin-right:5px; }
    .items-container { display:flex; flex-wrap:wrap; gap:5px; }
</style>
</head>
<body>

<div class="header">
    <h1>Orders</h1>
    <a href="adashboard.html" class="back-button">Back to Dashboard</a>
</div>

<?php
if ($result->num_rows > 0) {
    echo "<table>
            <tr>
                <th>Order ID</th>
                <th>Customer Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Items</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Order Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>";

    while ($row = $result->fetch_assoc()) {
        $status = !empty($row['status']) ? $row['status'] : 'Pending';
        $statusClass = strtolower($status);

        $actionBtns = '';
        if ($status === 'Pending') {
            $actionBtns = "
                <button class='action-btn accept-btn' onclick='updateStatus({$row['id']}, \"Accepted\")'>Accept</button>
                <button class='action-btn reject-btn' onclick='updateStatus({$row['id']}, \"Rejected\")'>Reject</button>";
        } elseif ($status === 'Accepted') {
            $actionBtns = "<span style='color:green; font-weight:bold;'>Accepted</span>";
        } elseif ($status === 'Rejected') {
            $actionBtns = "<span style='color:red; font-weight:bold;'>Rejected</span>";
        } elseif ($status === 'Cancelled' || $status === 'Order Cancelled') {  
            $actionBtns = "<span style='color:gray; font-weight:bold;'>Cancelled</span>";
        }

        $itemsHtml = '';
        $items = json_decode($row['items'], true);

        if($items && is_array($items)){
            $itemsHtml .= '<div class="items-container">';
            foreach($items as $item){
                $name = htmlspecialchars($item['name'] ?? '');
                $qty = intval($item['quantity'] ?? 1);
                $price = floatval($item['price'] ?? 0);
                $img = htmlspecialchars($item['image'] ?? '');

                if(empty($img) && !empty($name)){
                    $stmt = $conn->prepare("SELECT image_path, category FROM designs WHERE LOWER(name) LIKE ? LIMIT 1");
                    $search = "%".strtolower($name)."%";
                    $stmt->bind_param("s", $search);
                    $stmt->execute();
                    $res = $stmt->get_result();

                    if($design = $res->fetch_assoc()){
                        $imageFile = $design['image_path'];
                        $category = strtolower($design['category']);
                        $folderMap = [
                            'living'   => 'living_img',
                            'bathroom' => 'bathroom_img',
                            'kitchen'  => 'kitchen_img',
                            'bedroom'  => 'bedroom',
                            'prayer'   => 'pr_img'
                        ];
                        $folder = $folderMap[$category] ?? $category;
                        $img = "images/$folder/$imageFile";
                    }
                    $stmt->close();
                }

                if(empty($img) || !file_exists($img)){
                    $img = "images/no-image.png";
                }

                $lineTotal = number_format($qty * $price, 2);
                $itemsHtml .= "<div style='min-width:130px; margin-bottom:5px;'>
                    <img class='product-img' src='{$img}' alt='{$name}'><br>
                    <strong>{$name}</strong> ({$qty})<br>
                    ₹{$lineTotal}
                </div>";
            }
            $itemsHtml .= '</div>';
        } else {
            $itemsHtml = htmlspecialchars($row['items']);
        }

        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['customer_name']}</td>
                <td>{$row['email']}</td>
                <td>{$row['phone']}</td>
                <td>{$itemsHtml}</td>
                <td>₹ ".number_format($row['total'],2)."</td>
                <td>{$row['payment_method']}</td>
                <td>{$row['created_at']}</td>
                <td class='$statusClass'>$status</td>
                <td>$actionBtns</td>
             </tr>";
    }
    echo "</table>";
} else {
    echo "<p style='text-align:center;'>No orders found</p>";
}

$conn->close();
?>

<script>
function updateStatus(orderId, newStatus) {
    let postData = "order_id=" + orderId + "&status=" + newStatus;
    if (newStatus === "Rejected") {
        var reason = prompt("Please enter the reason for rejecting this order:");
        if (reason === null || reason.trim() === "") {
            alert("Rejection reason is required.");
            return;
        }
        postData += "&reason=" + encodeURIComponent(reason);
    }
    const xhr = new XMLHttpRequest();
    xhr.open("POST", "update_order_status.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.onload = function() {
        if(xhr.status === 200) {
            const res = JSON.parse(xhr.responseText);
            if(res.success){
                alert("Order " + newStatus);
                location.reload();
            } else {
                alert("Failed to update order status: " + (res.message || ""));
            }
        } else {
            alert("Request error.");
        }
    };
    xhr.onerror = function() {
        alert("Request failed. Please try again.");
    };
    xhr.send(postData);
}
</script>

</body>
</html>
