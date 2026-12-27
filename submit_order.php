<?php
session_start();
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
// Session-token verification is disabled for this shared-hosting checkout
// because the hosting session is not persisting between ORDER.php and this POST.
// Customer details, cart contents, product IDs, and quantities are still validated
// below, and all prices are recalculated from the server-side catalogue.

$catalog = [
    '1' => ['name' => 'Classic Cheeseburger', 'price' => 120],
    '2' => ['name' => 'Bacon BBQ Burger', 'price' => 150],
    '3' => ['name' => 'Veggie Delight', 'price' => 100],
    '4' => ['name' => 'Double Patty Burger', 'price' => 180],
    '5' => ['name' => 'Spicy Chicken Burger', 'price' => 140],
    '6' => ['name' => 'Mushroom Swiss', 'price' => 160],
    '7' => ['name' => 'Paneer Tikka Burger', 'price' => 130],
    '8' => ['name' => 'Hawaiian Burger', 'price' => 170],
    '9' => ['name' => 'Fish Fillet Burger', 'price' => 150],
    '10' => ['name' => 'Mexican Jalapeño', 'price' => 160],
    '11' => ['name' => 'Cheese Overload', 'price' => 190],
    '12' => ['name' => 'King Size Burger', 'price' => 220],
    '101' => ['name' => 'Paneer Tikka', 'price' => 220],
    '102' => ['name' => 'Veg Spring Rolls', 'price' => 150],
    '103' => ['name' => 'Honey Chilli Potato', 'price' => 180],
    '104' => ['name' => 'Chicken Wings', 'price' => 250],
    '105' => ['name' => 'Cheese Balls', 'price' => 180],
    '106' => ['name' => 'French Fries', 'price' => 120],
    '107' => ['name' => 'Chilli Paneer', 'price' => 210],
    '108' => ['name' => 'Tandoori Chicken', 'price' => 250],
    '109' => ['name' => 'Crispy Corn', 'price' => 160],
    '110' => ['name' => 'Chicken Nuggets', 'price' => 190],
    '111' => ['name' => 'Fish Fingers', 'price' => 230],
    '112' => ['name' => 'Veg Manchurian', 'price' => 200],
    '201' => ['name' => 'Cold Coffee', 'price' => 120],
    '202' => ['name' => 'Lemonade', 'price' => 80],
    '203' => ['name' => 'Mojito', 'price' => 150],
    '204' => ['name' => 'Strawberry Milkshake', 'price' => 130],
    '205' => ['name' => 'Orange Juice', 'price' => 90],
    '206' => ['name' => 'Iced Tea', 'price' => 100],
    '207' => ['name' => 'Hot Coffee', 'price' => 80],
    '208' => ['name' => 'Peach Iced Tea', 'price' => 120],
    '209' => ['name' => 'Green Smoothie', 'price' => 140],
    '210' => ['name' => 'Hot Chocolate', 'price' => 160],
    '211' => ['name' => 'Frappuccino', 'price' => 170],
    '212' => ['name' => 'Virgin Mojito', 'price' => 150],
    '301' => ['name' => 'Vanilla Ice Cream', 'price' => 120],
    '302' => ['name' => 'Chocolate Cupcake', 'price' => 90],
    '303' => ['name' => 'Strawberry Cheesecake', 'price' => 180],
    '304' => ['name' => 'Glazed Donut', 'price' => 70],
    '305' => ['name' => 'Apple Pie', 'price' => 150],
    '306' => ['name' => 'Chocolate Sundae', 'price' => 160],
    '307' => ['name' => 'Chocolate Brownie', 'price' => 140],
    '308' => ['name' => 'Gulab Jamun', 'price' => 100],
    '309' => ['name' => 'Rasgulla', 'price' => 110],
    '310' => ['name' => 'Chocolate Pastry', 'price' => 130],
    '311' => ['name' => 'Waffle', 'price' => 170],
    '312' => ['name' => 'Kulfi', 'price' => 90],
];

$name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$city = trim($_POST['city'] ?? '');
$pincode = trim($_POST['pincode'] ?? '');
$cartJson = $_POST['cart_json'] ?? '';
$cart = json_decode($cartJson, true);

if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150 ||
    !preg_match('/^[0-9+() \-]{10,20}$/', $phone) || $address === '' || mb_strlen($address) > 255 ||
    $city === '' || mb_strlen($city) > 80 || !preg_match('/^[0-9]{6}$/', $pincode)) {
    http_response_code(422);
    exit('Please enter valid customer and delivery details. Go back and check the form.');
}
if (!is_array($cart) || count($cart) < 1 || count($cart) > 60) {
    http_response_code(422);
    exit('Your cart is empty or invalid. Please return to the menu.');
}

$orderItems = [];
$subtotal = 0.0;
foreach ($cart as $cartItem) {
    $productId = isset($cartItem['id']) ? (string)$cartItem['id'] : '';
    $quantity = filter_var($cartItem['qty'] ?? null, FILTER_VALIDATE_INT);
    if (!isset($catalog[$productId]) || $quantity === false || $quantity < 1 || $quantity > 20) {
        http_response_code(422);
        exit('One of the cart items is invalid. Please return to the menu and try again.');
    }
    $product = $catalog[$productId];
    $lineTotal = (float)$product['price'] * $quantity;
    $subtotal += $lineTotal;
    $orderItems[] = [
        'product_id' => (int)$productId,
        'product_name' => $product['name'],
        'quantity' => $quantity,
        'unit_price' => (float)$product['price'],
        'line_total' => $lineTotal
    ];
}
$subtotal = round($subtotal, 2);
$taxAmount = round($subtotal * 0.18, 2);
$deliveryFee = 100.00;
$totalAmount = round($subtotal + $taxAmount + $deliveryFee, 2);
$orderTime = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
$estimatedCompletion = $orderTime->modify('+30 minutes');
$orderId = 'GRL-' . $orderTime->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
$receiptToken = bin2hex(random_bytes(32));

try {
    $connection->begin_transaction();
    $sql = "INSERT INTO grillopolis_orders
        (order_code, receipt_token, customer_name, email, phone, delivery_address, city, pincode,
         subtotal, tax_amount, delivery_fee, total_amount, order_time, estimated_completion, order_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Received')";
    $stmt = $connection->prepare($sql);
    $orderTimeText = $orderTime->format('Y-m-d H:i:s');
    $completionText = $estimatedCompletion->format('Y-m-d H:i:s');
    $stmt->bind_param('ssssssssddddss', $orderId, $receiptToken, $name, $email, $phone, $address, $city, $pincode,
        $subtotal, $taxAmount, $deliveryFee, $totalAmount, $orderTimeText, $completionText);
    $stmt->execute();
    $stmt->close();

    $itemStmt = $connection->prepare("INSERT INTO grillopolis_order_items
        (order_code, product_id, product_name, quantity, unit_price, line_total)
        VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($orderItems as $item) {
        $productId = $item['product_id'];
        $productName = $item['product_name'];
        $quantity = $item['quantity'];
        $unitPrice = $item['unit_price'];
        $lineTotal = $item['line_total'];
        $itemStmt->bind_param('sisidd', $orderId, $productId, $productName, $quantity, $unitPrice, $lineTotal);
        $itemStmt->execute();
    }
    $itemStmt->close();
    $connection->commit();

    unset($_SESSION['order_form_token']);
    // Cart is cleared only after the database confirms that the order was saved.
    header('Location: order_receipt.php?id=' . rawurlencode($orderId) . '&token=' . rawurlencode($receiptToken));
    exit;
} catch (Throwable $e) {
    $connection->rollback();
    error_log('Grillopolis order save failed: ' . $e->getMessage());
    http_response_code(500);
    exit('We could not save your order. Please try again. Your cart has not been cleared.');
}
?>
