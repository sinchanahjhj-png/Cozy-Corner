<?php
include 'db.php'; // Database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $description = $_POST['description'];

    // Handle image uploads
    $image_front = $_FILES['image_front']['name'];
    $image_left  = $_FILES['image_left']['name'];
    $image_right = $_FILES['image_right']['name'];

    $targetDir = "images/new_arrivals/";

    move_uploaded_file($_FILES['image_front']['tmp_name'], $targetDir . basename($image_front));
    move_uploaded_file($_FILES['image_left']['tmp_name'], $targetDir . basename($image_left));
    move_uploaded_file($_FILES['image_right']['tmp_name'], $targetDir . basename($image_right));

    // Insert into database
    $query = "INSERT INTO new_arrivals (name, price, description, image_front, image_left, image_right) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sdssss", $name, $price, $description, $image_front, $image_left, $image_right);

    if ($stmt->execute()) {
        header("Location: new_arrival.php");
        exit;
    } else {
        echo "Failed to add new arrival.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add New Arrival</title>
</head>
<body>
<h2>Add New Arrival</h2>

<form method="POST" enctype="multipart/form-data">
    <label>Name:</label><br>
    <input type="text" name="name" required><br><br>

    <label>Price:</label><br>
    <input type="number" step="0.01" name="price" required><br><br>

    <label>Description:</label><br>
    <textarea name="description" rows="4" cols="50" required></textarea><br><br>

    <label>Front Image:</label><br>
    <input type="file" name="image_front" required><br><br>

    <label>Left Image:</label><br>
    <input type="file" name="image_left" required><br><br>

    <label>Right Image:</label><br>
    <input type="file" name="image_right" required><br><br>

    <button type="submit">Add New Arrival</button>
</form>

<a href="new_arrival.php">Back to New Arrivals</a>
</body>
</html>
