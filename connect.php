
<?php

$host = "sql105.byetcluster.com";
$username = "if0_43788015";
$password = "XfKkWZfPCPGzm";
$database = "if0_43788015_grillopolis";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fname = $_POST['fname'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address1'];
    $city = $_POST['city'];
    $pincode = $_POST['pincode'];

    $sql = "INSERT INTO table1
    (fname, phone, email, address1, city, pincode)
    VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Query failed: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt, "ssssss",
        $fname, $phone, $email, $address, $city, $pincode
    );

    if (mysqli_stmt_execute($stmt)) {
        echo "<h2>Order placed successfully!</h2>";
        echo "<p>Thank you for choosing Grillopolis!</p>";
        echo '<a href="ORDER.HTML">Back to Order Page</a>';
    } else {
        echo "Order failed: " . mysqli_stmt_error($stmt);
    }

    mysqli_stmt_close($stmt);
}

mysqli_close($conn);
?>
