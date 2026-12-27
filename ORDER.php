
<?php
session_start();

if (empty($_SESSION['order_form_token'])) {
    $_SESSION['order_form_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Grillopolis - Place Your Order</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{
    font-family:Poppins,sans-serif;
    background:linear-gradient(135deg,#ff9a62,#ff6347);
    color:#333;min-height:100vh;padding:24px
}
.header{text-align:center;color:white;margin:10px auto 28px}
.header h1{font-size:42px;font-weight:700}
.layout{
    max-width:1050px;margin:auto;
    display:grid;grid-template-columns:1.15fr .85fr;gap:26px
}
.panel{
    background:white;border-radius:20px;padding:30px;
    box-shadow:0 15px 40px #0002
}
.panel h2{
    color:#e85b3e;margin-bottom:20px;
    padding-bottom:12px;border-bottom:3px solid #ffecd9
}
.field{margin-bottom:17px}
.field label{display:block;margin-bottom:7px;font-weight:600}
.field input{
    width:100%;padding:13px;border:2px solid #eee;
    border-radius:10px;font:inherit
}
.primary{
    width:100%;border:0;border-radius:10px;
    background:#ff5733;color:white;padding:14px;
    font:700 17px Poppins;cursor:pointer;margin-top:10px
}
.primary:disabled{opacity:.6;cursor:not-allowed}
.order-line{
    display:flex;justify-content:space-between;gap:12px;
    border-bottom:1px solid #eee;padding:10px 0
}
.total-row{display:flex;justify-content:space-between;margin:10px 0}
.totals{border-top:1px dashed #ccc;padding-top:14px;margin-top:15px}
.grand{font-size:21px;font-weight:700;color:#198754}
.error{display:none;color:#b42318;background:#fff1f0;padding:12px;margin-bottom:15px}
@media(max-width:760px){
    .layout{grid-template-columns:1fr}
    .panel{padding:20px}
}
</style>
</head>

<body>

<header class="header">
    <h1>🍔 GRILLOPOLIS</h1>
    <p>Crafting the Finest Burgers Since 2010</p>
</header>

<main class="layout">

<section class="panel">
    <h2>Place Your Order</h2>

    <div id="form-error" class="error"></div>

    <form id="order-form" action="submit_order.php" method="POST">

        <input type="hidden" name="form_token"
        value="<?php echo htmlspecialchars($_SESSION['order_form_token'], ENT_QUOTES, 'UTF-8'); ?>">

        <input type="hidden" name="cart_json" id="cart-json">

        <div class="field">
            <label>Full Name *</label>
            <input name="customer_name" type="text" maxlength="100" required>
        </div>

        <div class="field">
            <label>Email Address *</label>
            <input name="email" type="email" maxlength="150" required>
        </div>

        <div class="field">
            <label>Phone Number *</label>
            <input name="phone" type="tel" maxlength="20"
            pattern="[0-9+() -]{10,20}" required>
        </div>

        <h2>Delivery Information</h2>

        <div class="field">
            <label>Delivery Address *</label>
            <input name="address" type="text" maxlength="255" required>
        </div>

        <div class="field">
            <label>City *</label>
            <input name="city" type="text" maxlength="80" required>
        </div>

        <div class="field">
            <label>PIN Code *</label>
            <input name="pincode" type="text" inputmode="numeric"
            maxlength="6" pattern="[0-9]{6}" required>
        </div>

        <button type="submit" class="primary" id="submit-order">
            PLACE ORDER
        </button>

    </form>
</section>

<aside class="panel">
    <h2>Your Order Summary</h2>

    <div id="order-lines">Loading your cart...</div>

    <div class="totals">
        <div class="total-row">
            <span>Subtotal</span>
            <strong id="subtotal">₹0.00</strong>
        </div>

        <div class="total-row">
            <span>Tax (18%)</span>
            <strong id="tax">₹0.00</strong>
        </div>

        <div class="total-row">
            <span>Delivery Fee</span>
            <strong>₹100.00</strong>
        </div>

        <div class="total-row grand">
            <span>Total</span>
            <span id="total">₹0.00</span>
        </div>
    </div>

    <p style="margin-top:20px;font-size:14px">
        Need to change your items?
        <a href="menu.html">Return to Menu</a>
    </p>
</aside>

</main>


<script>
(() => {
    const form = document.getElementById('order-form');
    const lines = document.getElementById('order-lines');
    const errorBox = document.getElementById('form-error');
    const submitButton = document.getElementById('submit-order');

    let cart = [];

    try {
        cart = JSON.parse(localStorage.getItem('cart') || '[]');
    } catch (e) {
        cart = [];
    }

    const money = n => '₹' + Number(n).toFixed(2);

    if (!Array.isArray(cart) || cart.length === 0) {
        lines.textContent = 'Your cart is empty. Please return to the menu.';
        submitButton.disabled = true;
        errorBox.textContent = 'Please add products before placing your order.';
        errorBox.style.display = 'block';
        return;
    }

    const orderItems = [];
    let subtotal = 0;

    lines.innerHTML = '';

    cart.forEach(item => {
        const id = String(item.id);
        const qty = Number(item.qty);
        const price = Number(item.price);

        if (!id || !Number.isInteger(qty) || qty < 1 ||
            !Number.isFinite(price) || price < 0) {
            return;
        }

        orderItems.push({ id: id, qty: qty });

        const amount = price * qty;
        subtotal += amount;

        const row = document.createElement('div');
        row.className = 'order-line';

        const name = document.createElement('span');
        name.textContent = (item.name || 'Item') + ' × ' + qty;

        const value = document.createElement('strong');
        value.textContent = money(amount);

        row.append(name, value);
        lines.appendChild(row);
    });

    if (orderItems.length === 0) {
        lines.textContent = 'Your cart contains invalid items.';
        submitButton.disabled = true;
        return;
    }

    const tax = Math.round(subtotal * 18) / 100;
    const total = subtotal + tax + 100;

    document.getElementById('subtotal').textContent = money(subtotal);
    document.getElementById('tax').textContent = money(tax);
    document.getElementById('total').textContent = money(total);

    form.addEventListener('submit', function(event) {
        document.getElementById('cart-json').value =
            JSON.stringify(orderItems);

        submitButton.disabled = true;
        submitButton.textContent = 'Submitting Order...';
    });
})();
</script>


</body>
</html>
