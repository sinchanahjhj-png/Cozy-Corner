<?php
header('Content-Type: application/json');

// Database connection details
$conn = new mysqli("localhost", "root", "", "admindb", 3307);

// Check connection
if ($conn->connect_error) {
    echo json_encode(["error" => "Database connection failed"]);
    exit();
}

// Helper function to get table row count safely
function getCount($conn, $table) {
    $query = $conn->query("SELECT COUNT(*) AS total FROM $table");
    if ($query) {
        $row = $query->fetch_assoc();
        return (int)$row['total'];
    }
    return 0;
}

// Fetch counts from admindb tables
$data = [
    "users"       => getCount($conn, "users"),
    "products"    => getCount($conn, "products"),
    "designs"     => getCount($conn, "designs"),
    "newArrivals" => getCount($conn, "new_arrivals"),
    "orders"      => getCount($conn, "orders")
];

// Close connection
$conn->close();

// Return data as JSON
echo json_encode($data);
?>
