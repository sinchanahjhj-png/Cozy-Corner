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

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID missing.");
}

// Fetch all image names from the database
$query = "SELECT image_front, image_left, image_right FROM new_arrivals WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row) {
    $imagePaths = [
        "images/new_arrivals/" . $row['image_front'],
        "images/new_arrivals/" . $row['image_left'],
        "images/new_arrivals/" . $row['image_right']
    ];

    // Delete the item from the database
    $deleteQuery = "DELETE FROM new_arrivals WHERE id = ?";
    $stmtDelete = $conn->prepare($deleteQuery);
    $stmtDelete->bind_param("i", $id);

    if ($stmtDelete->execute()) {
        // Delete image files from the server
        foreach ($imagePaths as $path) {
            if (file_exists($path)) {
                unlink($path);
            }
        }
        header("Location: new_arrival.php");
        exit;
    } else {
        echo "Error deleting item: " . $conn->error;
    }
} else {
    echo "Item not found.";
}

$conn->close();
?>
