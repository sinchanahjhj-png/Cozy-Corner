<?php
include 'db.php';

$id = $_GET['id'] ?? null;
if (!$id) die("ID missing.");

// Fetch product
$query = "SELECT * FROM new_arrivals WHERE id=?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$item = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $description = $_POST['description'];

    $targetDir = "images/new_arrivals/";

    // Check for new uploaded images
    $image_front = !empty($_FILES['image_front']['name']) ? $_FILES['image_front']['name'] : $item['image_front'];
    $image_left  = !empty($_FILES['image_left']['name'])  ? $_FILES['image_left']['name']  : $item['image_left'];
    $image_right = !empty($_FILES['image_right']['name']) ? $_FILES['image_right']['name'] : $item['image_right'];

    // Upload new images if selected
    if (!empty($_FILES['image_front']['name'])) move_uploaded_file($_FILES['image_front']['tmp_name'], $targetDir . basename($image_front));
    if (!empty($_FILES['image_left']['name']))  move_uploaded_file($_FILES['image_left']['tmp_name'], $targetDir . basename($image_left));
    if (!empty($_FILES['image_right']['name'])) move_uploaded_file($_FILES['image_right']['tmp_name'], $targetDir . basename($image_right));

    // Update database
    $updateQuery = "UPDATE new_arrivals SET name=?, price=?, description=?, image_front=?, image_left=?, image_right=? WHERE id=?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("sdssssi", $name, $price, $description, $image_front, $image_left, $image_right, $id);

    if ($stmt->execute()) {
        header("Location: new_arrival.php");
        exit;
    } else {
        echo "Failed to update item.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit New Arrival</title>
</head>
<body>
<h2>Edit New Arrival</h2>

<form method="POST" enctype="multipart/form-data">
    <label>Name:</label><br>
    <input type="text" name="name" value="<?= htmlspecialchars($item['name']) ?>" required><br><br>

    <label>Price:</label><br>
    <input type="number" step="0.01" name="price" value="<?= $item['price'] ?>" required><br><br>

    <label>Description:</label><br>
    <textarea name="description" rows="4" cols="50" required><?= htmlspecialchars($item['description']) ?></textarea><br><br>

    <label>Front Image:</label><br>
    <input type="file" name="image_front"><br>
    Current: <img src="images/new_arrivals/<?= $item['image_front'] ?>" width="100"><br><br>

    <label>Left Image:</label><br>
    <input type="file" name="image_left"><br>
    Current: <img src="images/new_arrivals/<?= $item['image_left'] ?>" width="100"><br><br>

    <label>Right Image:</label><br>
    <input type="file" name="image_right"><br>
    Current: <img src="images/new_arrivals/<?= $item['image_right'] ?>" width="100"><br><br>

    <button type="submit">Update Item</button>
</form>

<a href="new_arrival.php">Back to New Arrivals</a>
</body>
</html>
