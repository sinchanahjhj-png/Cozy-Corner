<?php
include 'db.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    die("Product ID is missing.");
}

// Fetch product
$query = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    die("Product not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $description = $_POST['description'];

    // Initialize variables for images
    $images = ['image_front', 'image_left', 'image_right'];

    foreach ($images as $imgField) {
        if (!empty($_FILES[$imgField]['name'])) {
            $filename = basename($_FILES[$imgField]['name']);
            $target = "images/" . $filename;
            move_uploaded_file($_FILES[$imgField]['tmp_name'], $target);
            $$imgField = $filename; // variable variable
        } else {
            $$imgField = $product[$imgField]; // keep existing
        }
    }

    // Update query
    $updateQuery = "UPDATE products SET name=?, category=?, price=?, description=?, image_front=?, image_left=?, image_right=? WHERE id=?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("ssdssssi", $name, $category, $price, $description, $image_front, $image_left, $image_right, $id);

    if ($stmt->execute()) {
        header("Location: aproduct.php");
        exit;
    } else {
        echo "Failed to update product.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product</title>
</head>
<body>

<h2>Edit Product</h2>
<form method="POST" enctype="multipart/form-data">
    <label>Name:</label><br>
    <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required><br><br>

    <label>Category:</label><br>
    <input type="text" name="category" value="<?= htmlspecialchars($product['category']) ?>" required><br><br>

    <label>Price:</label><br>
    <input type="number" step="0.01" name="price" value="<?= $product['price'] ?>" required><br><br>

    <label>Description:</label><br>
    <textarea name="description" rows="4" cols="50"><?= htmlspecialchars($product['description']) ?></textarea><br><br>

    <label>Front Image:</label><br>
    <input type="file" name="image_front"><br>
    <img src="images/<?= $product['image_front'] ?>" width="100"><br><br>

    <label>Left Image:</label><br>
    <input type="file" name="image_left"><br>
    <img src="images/<?= $product['image_left'] ?>" width="100"><br><br>

    <label>Right Image:</label><br>
    <input type="file" name="image_right"><br>
    <img src="images/<?= $product['image_right'] ?>" width="100"><br><br>

    <button type="submit">Update Product</button>
</form>

</body>
</html>
