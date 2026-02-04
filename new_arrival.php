<?php
// Database configuration
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "admindb";
$port = 3307;

// Create a connection
$conn = new mysqli($host, $user, $pass, $dbname, $port);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch new arrivals from the database
// Use image_front as the main display image
$query = "SELECT id, name, price, description, image_front, image_left, image_right FROM new_arrivals";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Arrivals</title>
    <link rel="stylesheet" href="anewarr.css">
    <style>
        img { max-width: 100px; height: auto; }
        .back-btn, .add-btn { padding: 8px 16px; text-decoration: none; border-radius: 5px; margin-right: 10px; }
        .back-btn { background-color: #555; color: #fff; }
        .add-btn { background-color: #28a745; color: #fff; }
    </style>
</head>
<body>

<div class="header">
    <h2>New Arrivals</h2>
    <a href="add_new_arrival.php" class="add-btn">Add New Arrival</a>
    <a href="adashboard.html" class="back-btn">Back to Dashboard</a>
</div>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>Front Image</th>
            <th>Left Image</th>
            <th>Right Image</th>
            <th>Name</th>
            <th>Price</th>
            <th>Description</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><img src="images/new_arrivals/<?= htmlspecialchars($row['image_front']) ?>" alt="<?= htmlspecialchars($row['name']) ?>"></td>
                <td><img src="images/new_arrivals/<?= htmlspecialchars($row['image_left']) ?>" alt="<?= htmlspecialchars($row['name']) ?>"></td>
                <td><img src="images/new_arrivals/<?= htmlspecialchars($row['image_right']) ?>" alt="<?= htmlspecialchars($row['name']) ?>"></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td>₹ <?= number_format($row['price'], 2) ?></td>
                <td><?= htmlspecialchars($row['description']) ?></td>
                <td>
                    <a href="edit_new_arrival.php?id=<?= $row['id'] ?>">Edit</a> |
                    <a href="delete_new_arrival.php?id=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this item?')">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php
$conn->close();
?>

</body>
</html>
