<?php
include 'db.php'; // DB connection

// Fetch all products
$query = "SELECT * FROM products";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Product Management</title>
<style>
body { font-family: Arial, sans-serif; margin:0; padding:20px; background:#f7f7f7; }
.back-button {
    position:absolute;
    top:20px;
    right:20px;
    background:#007BFF;
    color:white;
    padding:10px 20px;
    text-decoration:none;
    border-radius:5px;
}
.back-button:hover { background:#0056b3; }

h1 { text-align:center; margin-bottom:20px; }

/* Table styling */
table { width:100%; border-collapse:collapse; background:#fff; }
th, td { padding:12px; border:1px solid #ddd; text-align:center; }
th { background:#f4f4f4; }
img { max-width:60px; height:auto; border-radius:4px; }
.action-btn { padding:5px 10px; margin:2px; border:none; border-radius:4px; cursor:pointer; color:white; }
.edit-btn { background:#28a745; }
.delete-btn { background:#f44336; }
</style>
</head>
<body>

<a href="adashboard.html" class="back-button">Back to Dashboard</a>
<h1>Manage Products</h1>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Front Image</th>
            <th>Left Image</th>
            <th>Right Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php while($row = $result->fetch_assoc()) { ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><img src="images/<?= $row['image_front'] ?>" alt="<?= htmlspecialchars($row['name']) ?>"></td>
            <td><img src="images/<?= $row['image_left'] ?>" alt="<?= htmlspecialchars($row['name']) ?>"></td>
            <td><img src="images/<?= $row['image_right'] ?>" alt="<?= htmlspecialchars($row['name']) ?>"></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['category']) ?></td>
            <td>₹<?= number_format($row['price'], 2) ?></td>
            <td>
                <a class="action-btn edit-btn" href="edit_product.php?id=<?= $row['id'] ?>">Edit</a>
                <a class="action-btn delete-btn" href="delete_product.php?id=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
            </td>
        </tr>
    <?php } ?>
    </tbody>
</table>

</body>
</html>
