
<?php
session_start();
require_once __DIR__ . '/db.php';

date_default_timezone_set('Asia/Kolkata');

$orderCode = $_GET['id'] ?? '';
$token = $_GET['token'] ?? '';

if ($orderCode === '' || $token === '') {
    http_response_code(404);
    exit('Invalid receipt link.');
}

$stmt = $connection->prepare(
    'SELECT * FROM grillopolis_orders WHERE order_code = ? LIMIT 1'
);
$stmt->bind_param('s', $orderCode);
$stmt->execute();

$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order || !hash_equals($order['receipt_token'], $token)) {
    http_response_code(404);
    exit('Receipt not found or receipt link is invalid.');
}

$itemStmt = $connection->prepare(
    'SELECT product_name, quantity, unit_price, line_total
     FROM grillopolis_order_items
     WHERE order_code = ? ORDER BY id'
);
$itemStmt->bind_param('s', $orderCode);
$itemStmt->execute();

$items = $itemStmt->get_result();

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function inr($value) {
    return '₹' . number_format((float)$value, 2);
}

$orderDate = new DateTimeImmutable(
    $order['order_time'],
    new DateTimeZone('Asia/Kolkata')
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Receipt - <?php echo h($orderCode); ?></title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    background: #f3f4f6;
    font-family: Poppins, sans-serif;
    color: #333;
}

.receipt {
    max-width: 760px;
    margin: auto;
    background: white;
    padding: 35px;
    border-radius: 15px;
    box-shadow: 0 8px 30px #00000012;
}

.header {
    text-align: center;
    border-bottom: 2px dashed #ccc;
    padding-bottom: 22px;
}

.header h1 {
    color: #e85b3e;
    font-size: 32px;
    margin: 0;
}

.header p {
    margin: 5px 0;
    color: #777;
}

.success {
    text-align: center;
    color: #198754;
    font-weight: 600;
    margin: 20px 0;
}

h3 {
    color: #e85b3e;
    margin-top: 25px;
    margin-bottom: 12px;
}

.info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.info div {
    background: #fff8f4;
    padding: 12px;
    border-radius: 8px;
    overflow-wrap: anywhere;
}

.info strong {
    display: block;
    font-size: 12px;
    color: #777;
    margin-bottom: 4px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 12px;
    min-width: 440px;
}

th, td {
    padding: 12px 8px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #fff1e9;
    color: #b94d32;
}

td:last-child, th:last-child {
    text-align: right;
}

.totals {
    max-width: 340px;
    margin: 20px 0 0 auto;
}

.total-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 8px 0;
}

.grand {
    border-top: 2px solid #e85b3e;
    margin-top: 8px;
    padding-top: 15px;
    font-size: 20px;
    font-weight: 700;
    color: #198754;
}

.thanks {
    text-align: center;
    border-top: 2px dashed #ccc;
    margin-top: 28px;
    padding-top: 20px;
    color: #777;
}

.actions {
    display: flex;
    justify-content: center;
    gap: 12px;
    margin-top: 25px;
    flex-wrap: wrap;
}

button, .home {
    border: none;
    padding: 13px 22px;
    border-radius: 8px;
    font: 600 15px Poppins;
    cursor: pointer;
    text-decoration: none;
}

button {
    background: #e85b3e;
    color: white;
}

.home {
    background: #eee;
    color: #333;
}

@media(max-width:550px) {
    .receipt {
        padding: 20px 15px;
    }

    .info {
        grid-template-columns: 1fr;
    }
}

@media print {
    body {
        background: white;
        padding: 0;
    }

    .receipt {
        box-shadow: none;
        max-width: 100%;
        padding: 10px;
    }

    .actions {
        display: none;
    }
}
</style>
</head>

<body>

<div class="receipt">

    <header class="header">
        <h1>🍔 GRILLOPOLIS</h1>
        <p>Crafting the Finest Burgers Since 2010</p>
        <p>ORDER RECEIPT</p>
    </header>

    <div class="success">
        ✓ Your order has been placed successfully!
    </div>

    <h3>Order Information</h3>

    <div class="info">
        <div>
            <strong>Order ID</strong>
            <?php echo h($order['order_code']); ?>
        </div>

        <div>
            <strong>Order Date</strong>
            <?php echo $orderDate->format('d M Y'); ?>
        </div>

        <div>
            <strong>Order Time</strong>
            <?php echo $orderDate->format('h:i:s A'); ?> IST
        </div>

        <div>
            <strong>Customer Name</strong>
            <?php echo h($order['customer_name']); ?>
        </div>

        <div>
            <strong>Email</strong>
            <?php echo h($order['email']); ?>
        </div>

        <div>
            <strong>Phone</strong>
            <?php echo h($order['phone']); ?>
        </div>

        <div style="grid-column:1/-1">
            <strong>Delivery Address</strong>
            <?php
            echo h($order['delivery_address']) . ', ' .
                 h($order['city']) . ' - ' .
                 h($order['pincode']);
            ?>
        </div>
    </div>

    <h3>Ordered Items</h3>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Amount</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($item = $items->fetch_assoc()): ?>
            <tr>
                <td><?php echo h($item['product_name']); ?></td>
                <td><?php echo (int)$item['quantity']; ?></td>
                <td><?php echo inr($item['unit_price']); ?></td>
                <td><?php echo inr($item['line_total']); ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>

    <div class="totals">
        <div class="total-row">
            <span>Subtotal</span>
            <strong><?php echo inr($order['subtotal']); ?></strong>
        </div>

        <div class="total-row">
            <span>Tax (18%)</span>
            <strong><?php echo inr($order['tax_amount']); ?></strong>
        </div>

        <div class="total-row">
            <span>Delivery Fee</span>
            <strong><?php echo inr($order['delivery_fee']); ?></strong>
        </div>

        <div class="total-row grand">
            <span>Grand Total</span>
            <span><?php echo inr($order['total_amount']); ?></span>
        </div>
    </div>

    <div class="thanks">
        <p>Please keep your Order ID for future reference.</p>
        <strong>Thank you for choosing Grillopolis!</strong>
    </div>

    <div class="actions">
        <button onclick="window.print()">Print / Save as PDF</button>
        <a class="home" href="index.html">Back to Home</a>
    </div>

</div>

</body>
</html>
