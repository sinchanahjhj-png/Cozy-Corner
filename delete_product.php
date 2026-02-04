<?php
include 'db.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    die("No product ID provided.");
}

// Fetch all image filenames first
$stmt = $conn->prepare("SELECT image_front, image_left, image_right FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row) {
    $imagePaths = [
        "images/" . $row['image_front'],
        "images/" . $row['image_left'],
        "images/" . $row['image_right']
    ];

    // Delete the product from the database
    $stmtDelete = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmtDelete->bind_param("i", $id);

    if ($stmtDelete->execute()) {
        // Delete images from the server
        foreach ($imagePaths as $path) {
            if (file_exists($path)) {
                unlink($path);
            }
        }
        header("Location: admin_products.php");
        exit;
    } else {
        echo "Error deleting product: " . $conn->error;
    }
} else {
    echo "Product not found.";
}

$conn->close();
?>
