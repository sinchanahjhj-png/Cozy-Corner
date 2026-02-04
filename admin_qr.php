<?php
include 'db.php';
$message = '';

// Handle file upload
if(isset($_POST['upload'])) {
    $targetDir = "uploads/";
    $fileName = basename($_FILES["qr_image"]["name"]);
    $targetFilePath = $targetDir . $fileName;

    // Validate image type
    $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
    $allowedTypes = ['jpg','jpeg','png'];
    if(!in_array($fileType, $allowedTypes)){
        $message = "❌ Only JPG, JPEG, PNG files are allowed!";
    } else {
        if(move_uploaded_file($_FILES["qr_image"]["tmp_name"], $targetFilePath)) {
            // Insert into DB
            $stmt = $conn->prepare("INSERT INTO payment_settings (qr_image) VALUES (?)");
            $stmt->bind_param("s", $fileName);
            if($stmt->execute()){
                $message = "✅ QR code uploaded successfully!";
            } else {
                $message = "❌ Database insert failed.";
            }
        } else {
            $message = "❌ File upload failed.";
        }
    }
}

// Handle deletion
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $result = $conn->query("SELECT qr_image FROM payment_settings WHERE id=$id");
    if($result && $row = $result->fetch_assoc()){
        $file = "uploads/".$row['qr_image'];
        if(file_exists($file)) unlink($file);
    }
    $conn->query("DELETE FROM payment_settings WHERE id=$id");
    header("Location: admin_qr.php");
    exit;
}

// Fetch all QR codes
$qrCodes = $conn->query("SELECT * FROM payment_settings ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Manage UPI QR Codes</title>
<style>
body { font-family: Arial; margin: 20px; }
table { border-collapse: collapse; width: 100%; margin-top: 20px; }
th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
th { background: #f2f2f2; }
img { width: 120px; border-radius: 6px; }
button { padding: 6px 12px; cursor: pointer; }
.message { margin-top: 10px; font-weight: bold; }
</style>
</head>
<body>
<h2>Manage UPI QR Codes</h2>

<!-- Upload Form -->
<form action="" method="post" enctype="multipart/form-data">
    <input type="file" name="qr_image" accept="image/*" required>
    <button type="submit" name="upload">Upload QR Code</button>
</form>

<?php if($message) echo "<p class='message'>$message</p>"; ?>

<!-- Existing QR Codes -->
<table>
    <tr>
        <th>ID</th>
        <th>QR Image</th>
        <th>Action</th>
    </tr>
    <?php while($row = $qrCodes->fetch_assoc()){ ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><img src="uploads/<?= htmlspecialchars($row['qr_image']) ?>" alt="QR Code"></td>
        <td>
            <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this QR code?')">
                <button>Delete</button>
            </a>
        </td>
    </tr>
    <?php } ?>
</table>
</body>
</html>
