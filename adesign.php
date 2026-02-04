<?php
// Database Configuration
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "admindb";
$port = 3307;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch designs from the database
$query = "SELECT id, name, price, description, image_path, category FROM designs ORDER BY id ASC";
$result = $conn->query($query);

// Folder mapping based on categories
$folderMap = [
    'kitchen' => 'kitchen_img',
    'bedroom' => 'bedroom',
    'living' => 'living_img',
    'bathroom' => 'bathroom_img',
    'prayer' => 'pr_img'
];

// Function to get the correct image path
function getImagePath($folder, $filename) {
    $basePath = "images/{$folder}/";
    $fullPath = $basePath . $filename;
    if(file_exists($fullPath)) return $fullPath;

    // Try replacing extension with .jpeg if .jpg or vice versa
    $info = pathinfo($filename);
    $otherExt = ($info['extension'] === 'jpg') ? 'jpeg' : 'jpg';
    $altPath = $basePath . $info['filename'] . '.' . $otherExt;
    if(file_exists($altPath)) return $altPath;

    return false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Designs</title>
    <link rel="stylesheet" href="adesign.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f8f9fa; margin: 0; padding: 0; }
        .header { background: #333; color: #fff; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h2 { margin: 0; }
        .header .back-btn { background: #ffb400; color: #000; text-decoration: none; padding: 8px 14px; border-radius: 4px; font-weight: bold; }
        .design-table { width: 100%; border-collapse: collapse; margin: 25px auto; background: #fff; box-shadow: 0px 2px 10px rgba(0,0,0,0.1); }
        .design-table th, .design-table td { padding: 12px; text-align: center; border-bottom: 1px solid #ddd; }
        .design-table th { background: #444; color: #fff; }
        .design-table img { width: 100px; border-radius: 8px; }
        .design-table a { color: #007bff; text-decoration: none; }
        .design-table a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="header">
    <h2>Designs Admin Panel</h2>
    <a href="adashboard.html" class="back-btn">Back to Dashboard</a>
</div>

<table class="design-table">
    <thead>
        <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Price</th>
            <th>Description</th>
            <th>Category</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $result->fetch_assoc()): 
            $categoryFolder = $folderMap[$row['category']] ?? 'kitchen_img';
            $imagePath = getImagePath($categoryFolder, $row['image_path']);
        ?>
            <tr>
                <td>
                    <?php if ($imagePath): ?>
                        <img src="<?= htmlspecialchars($imagePath) ?>" alt="<?= htmlspecialchars($row['name']) ?>">
                    <?php else: ?>
                        <span style="color:red;">Image not found</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td>₹ <?= number_format($row['price'], 2) ?></td>
                <td><?= htmlspecialchars($row['description']) ?></td>
                <td><?= htmlspecialchars($row['category']) ?></td>
                <td>
                    <a href="edit_design.php?id=<?= $row['id'] ?>">Edit</a> | 
                    <a href="delete_design.php?id=<?= $row['id'] ?>" onclick="return confirm('Are you sure?')">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>

<?php
$conn->close();
?>
