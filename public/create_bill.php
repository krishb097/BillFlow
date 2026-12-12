<?php
// public/create_bill.php
require_once __DIR__ . '/../auth/check_auth.php';
require_once __DIR__ . '/../config/db.php';

$error = '';
$products = $pdo->query("SELECT id, name, sku, price, tax_rate, stock_qty FROM products WHERE stock_qty > 0 ORDER BY name ASC")->fetchAll();

// Handle Bill Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'Cash';
    $payment_ref = trim($_POST['payment_ref'] ?? '');
    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];

    $allowed_methods = ['Cash', 'UPI', 'Card'];
    if (!in_array($payment_method, $allowed_methods, true)) {
        $payment_method = 'Cash';
    }

    if (empty($customer_name)) {
        $error = "Customer name is required.";
    } elseif (empty($product_ids) || !is_array($product_ids)) {
        $error = "Please add at least one product.";
    } else {
        try {
            $pdo->beginTransaction();

            $subtotal = 0;
            $total_tax = 0;
            $line_items = [];
            $merged_items = [];

            for ($i = 0; $i < count($product_ids); $i++) {
                $pid = (int)$product_ids[$i];
                $qty = (int)($quantities[$i] ?? 0);
                if ($pid > 0 && $qty > 0) {
                    $merged_items[$pid] = ($merged_items[$pid] ?? 0) + $qty;
                }
            }

            if (empty($merged_items)) {
                throw new Exception("Select at least one valid product and quantity.");
            }

            $stmtProduct = $pdo->prepare("SELECT id, name, price, tax_rate, stock_qty FROM products WHERE id = :id FOR UPDATE");

            foreach ($merged_items as $pid => $qty) {
                $stmtProduct->execute([':id' => $pid]);
                $prod = $stmtProduct->fetch();

                if (!$prod) throw new Exception("Product not found.");
                if ($prod['stock_qty'] < $qty) {
                    throw new Exception("Insufficient stock for '{$prod['name']}' (Available: {$prod['stock_qty']}).");
                }

                $unit_price = (float)$prod['price'];
                $tax_rate = (float)$prod['tax_rate'];
                $base_amount = $unit_price * $qty;
                $item_tax = ($base_amount * $tax_rate) / 100;
                $line_total = $base_amount + $item_tax;

                $subtotal += $base_amount;
                $total_tax += $item_tax;

                $line_items[] = [
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'unit_price' => $unit_price,
                    'line_total' => round($line_total, 2)
                ];
            }

            $grand_total = round($subtotal + $total_tax, 2);
            $invoice_no = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

            $stmtInv = $pdo->prepare("
                INSERT INTO invoices (invoice_no, customer_name, customer_phone, subtotal, tax_amount, total_amount, payment_method, created_by)
                VALUES (:invoice_no, :customer_name, :customer_phone, :subtotal, :tax_amount, :total_amount, :payment_method, :created_by)
            ");
            $stmtInv->execute([
                ':invoice_no' => $invoice_no,
                ':customer_name' => $customer_name,
                ':customer_phone' => $customer_phone ?: null,
                ':subtotal' => round($subtotal, 2),
                ':tax_amount' => round($total_tax, 2),
                ':total_amount' => $grand_total,
                ':payment_method' => $payment_method,
                ':created_by' => $_SESSION['user_id']
            ]);
            $invoice_id = $pdo->lastInsertId();

            $stmtItem = $pdo->prepare("
                INSERT INTO invoice_items (invoice_id, product_id, quantity, unit_price, line_total)
                VALUES (:invoice_id, :product_id, :quantity, :unit_price, :line_total)
            ");
            $stmtStock = $pdo->prepare("UPDATE products SET stock_qty = stock_qty - :qty WHERE id = :id");

            foreach ($line_items as $item) {
                $stmtItem->execute([
                    ':invoice_id' => $invoice_id,
                    ':product_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':unit_price' => $item['unit_price'],
                    ':line_total' => $item['line_total']
                ]);
                $stmtStock->execute([
                    ':qty' => $item['quantity'],
                    ':id' => $item['product_id']
                ]);
            }

            $pdo->commit();

            // Stay on POS page for fast next-customer billing!
            header("Location: create_bill.php?billed=1&last_inv=" . urlencode($invoice_no));
            exit();

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$lastInv = $_GET['last_inv'] ?? '';
$pageTitle = "POS Billing — BillFlow";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<!-- QRCode.js for Dynamic UPI QR -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Top Header + Quick Last Invoice Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Point of Sale (POS)</h1>
            <p class="text-sm text-slate-500">Fast counter billing with instant UPI QR & stock sync</p>
        </div>

        <?php if ($lastInv): ?>
            <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 px-4 py-2.5 rounded-xl">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <div class="text-xs">
                    <span class="text-slate-500">Last Bill:</span>
                    <span class="font-mono font-bold text-slate-800"><?= htmlspecialchars($lastInv) ?></span>
                </div>
                <a href="invoices.php" class="text-xs font-semibold text-indigo-600 hover:underline ml-2">View Receipt &rarr;</a>
            </div>
        <?php endif; ?>
    </div>

    <form method="POST" action="" id="billingForm" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left 2 Columns -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Customer Info -->
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6">
                <h2 class="text-sm font-semibold text-slate-800 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-user-tag text-indigo-600"></i>
                    <span>Customer Details</span>
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Customer Name *</label>
                        <input type="text" name="customer_name" required placeholder="Walk-in Customer / Name"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Phone Number</label>
                        <input type="text" name="customer_phone" placeholder="e.g. 9876543210"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-basket-shopping text-indigo-600"></i>
                        <span>Cart Items</span>
                    </h2>
                    <button type="button" onclick="addItemRow()"
                        class="text-xs font-semibold bg-indigo-50 text-indigo-600 hover:bg-indigo-100 px-3.5 py-1.5 rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                        <span>Add Row</span>
                    </button>
                </div>

                <?php if (empty($products)): ?>
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 text-sm">
                        No products in stock! <a href="products.php" class="underline font-semibold">Add stock</a> first.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200/80 text-xs font-semibold text-slate-500 uppercase">
                                    <th class="pb-3 pr-3">Product</th>
                                    <th class="pb-3 px-2 w-24">Price</th>
                                    <th class="pb-3 px-2 w-16">GST</th>
                                    <th class="pb-3 px-2 w-24">Qty</th>
                                    <th class="pb-3 px-2 w-28 text-right">Total</th>
                                    <th class="pb-3 pl-2 w-8"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsContainer" class="divide-y divide-slate-100 text-sm"></tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Payment & Live QR / Card Terminal -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6 sticky top-6">
                <h2 class="text-sm font-semibold text-slate-800 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-wallet text-indigo-600"></i>
                    <span>Payment & Checkout</span>
                </h2>

                <!-- Payment Selector -->
                <div class="mb-4">
                    <label class="block text-xs font-medium text-slate-600 mb-2">Select Mode *</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="Cash" checked onchange="togglePaymentUI('Cash')" class="peer sr-only">
                            <div class="p-2.5 text-center rounded-xl border border-slate-200 peer-checked:border-indigo-600 peer-checked:bg-indigo-50/70 peer-checked:text-indigo-700 transition text-xs font-semibold">
                                <i class="fa-solid fa-money-bill-wave block text-base mb-1"></i>
                                Cash
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="UPI" onchange="togglePaymentUI('UPI')" class="peer sr-only">
                            <div class="p-2.5 text-center rounded-xl border border-slate-200 peer-checked:border-indigo-600 peer-checked:bg-indigo-50/70 peer-checked:text-indigo-700 transition text-xs font-semibold">
                                <i class="fa-solid fa-qrcode block text-base mb-1"></i>
                                UPI QR
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="Card" onchange="togglePaymentUI('Card')" class="peer sr-only">
                            <div class="p-2.5 text-center rounded-xl border border-slate-200 peer-checked:border-indigo-600 peer-checked:bg-indigo-50/70 peer-checked:text-indigo-700 transition text-xs font-semibold">
                                <i class="fa-solid fa-credit-card block text-base mb-1"></i>
                                Card
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Dynamic UPI QR Panel -->
                <div id="upiPanel" class="hidden mb-5 p-4 rounded-xl bg-slate-50 border border-slate-200 text-center">
                    <p class="text-xs font-semibold text-slate-700 mb-2">Scan with any UPI App</p>
                    <div id="qrcode" class="inline-flex p-2.5 bg-white rounded-xl shadow-xs border border-slate-100"></div>
                    <p class="text-[11px] text-slate-500 mt-2 font-mono">UPI ID: billflow.store@upi</p>
                </div>

                <!-- Dynamic Card Terminal Panel -->
                <div id="cardPanel" class="hidden mb-5 p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <p class="text-xs font-semibold text-slate-700 flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-halved text-indigo-600"></i>
                        <span>POS Card Terminal</span>
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Last 4 Digits</label>
                            <input type="text" maxlength="4" pattern="\d{4}" placeholder="4242"
                                class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white font-mono text-xs outline-none focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Auth / RRN Code</label>
                            <input type="text" name="payment_ref" placeholder="TXN9821"
                                class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white font-mono text-xs outline-none focus:border-indigo-500">
                        </div>
                    </div>
                </div>

                <!-- Totals -->
                <div class="border-t border-slate-100 pt-4 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-500">
                        <span>Subtotal</span>
                        <span id="summarySubtotal" class="font-mono font-medium text-slate-800">₹0.00</span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Total GST</span>
                        <span id="summaryTax" class="font-mono font-medium text-slate-800">₹0.00</span>
                    </div>
                    <div class="border-t border-slate-200/80 pt-3 flex justify-between items-center">
                        <span class="font-bold text-slate-800">Grand Total</span>
                        <span id="summaryGrandTotal" class="font-mono font-bold text-indigo-600 text-xl">₹0.00</span>
                    </div>
                </div>

                <button type="submit" <?= empty($products) ? 'disabled' : '' ?>
                    class="w-full mt-5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 text-white font-semibold py-3 rounded-xl shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-check-circle"></i>
                    <span>Complete & Save Bill</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
const availableProducts = <?= json_encode($products) ?>;
let currentGrandTotal = 0;
let currentPaymentMode = 'Cash';

function addItemRow() {
    if (!availableProducts.length) return;
    const container = document.getElementById('itemsContainer');
    const tr = document.createElement('tr');
    tr.className = 'item-row';

    let optionsHtml = '<option value="">-- Select Product --</option>';
    availableProducts.forEach(p => {
        optionsHtml += `<option value="${p.id}" data-price="${p.price}" data-tax="${p.tax_rate}" data-stock="${p.stock_qty}">
            ${p.name} (${p.stock_qty} left)
        </option>`;
    });

    tr.innerHTML = `
        <td class="py-3 pr-3">
            <select name="product_id[]" required onchange="updateRow(this)"
                class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:border-indigo-500 outline-none">
                ${optionsHtml}
            </select>
        </td>
        <td class="py-3 px-2 font-mono text-xs text-slate-600 row-price">₹0.00</td>
        <td class="py-3 px-2 text-xs text-slate-500 row-tax">0%</td>
        <td class="py-3 px-2">
            <input type="number" name="quantity[]" value="1" min="1" required oninput="calculateTotals()"
                class="w-20 px-2.5 py-1.5 rounded-lg border border-slate-200 font-mono text-sm outline-none focus:border-indigo-500 row-qty">
        </td>
        <td class="py-3 px-2 text-right font-mono font-semibold text-slate-800 row-total">₹0.00</td>
        <td class="py-3 pl-2 text-right">
            <button type="button" onclick="removeRow(this)" class="text-slate-400 hover:text-red-500 p-1 transition cursor-pointer">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        </td>
    `;
    container.appendChild(tr);
}

function updateRow(selectEl) {
    const tr = selectEl.closest('tr');
    const opt = selectEl.options[selectEl.selectedIndex];
    const price = parseFloat(opt.dataset.price || 0);
    const tax = parseFloat(opt.dataset.tax || 0);
    const stock = parseInt(opt.dataset.stock || 999);

    tr.querySelector('.row-price').textContent = `₹${price.toFixed(2)}`;
    tr.querySelector('.row-tax').textContent = `${tax}%`;

    const qtyInput = tr.querySelector('.row-qty');
    qtyInput.max = stock;
    if (parseInt(qtyInput.value) > stock) qtyInput.value = stock;

    calculateTotals();
}

function removeRow(btn) {
    if (document.querySelectorAll('.item-row').length > 1) {
        btn.closest('tr').remove();
        calculateTotals();
    } else {
        showToast('At least one item is required.', 'info');
    }
}

function calculateTotals() {
    let subtotal = 0;
    let totalTax = 0;

    document.querySelectorAll('.item-row').forEach(tr => {
        const select = tr.querySelector('select');
        const opt = select.options[select.selectedIndex];
        const price = parseFloat(opt?.dataset?.price || 0);
        const taxRate = parseFloat(opt?.dataset?.tax || 0);
        const qty = parseInt(tr.querySelector('.row-qty').value || 0);

        const base = price * qty;
        const tax = (base * taxRate) / 100;
        tr.querySelector('.row-total').textContent = `₹${(base + tax).toFixed(2)}`;

        subtotal += base;
        totalTax += tax;
    });

    currentGrandTotal = subtotal + totalTax;
    document.getElementById('summarySubtotal').textContent = `₹${subtotal.toFixed(2)}`;
    document.getElementById('summaryTax').textContent = `₹${totalTax.toFixed(2)}`;
    document.getElementById('summaryGrandTotal').textContent = `₹${currentGrandTotal.toFixed(2)}`;

    if (currentPaymentMode === 'UPI') renderUpiQR();
}

function togglePaymentUI(mode) {
    currentPaymentMode = mode;
    document.getElementById('upiPanel').classList.toggle('hidden', mode !== 'UPI');
    document.getElementById('cardPanel').classList.toggle('hidden', mode !== 'Card');
    if (mode === 'UPI') renderUpiQR();
}

function renderUpiQR() {
    const qrContainer = document.getElementById('qrcode');
    qrContainer.innerHTML = '';
    const amount = currentGrandTotal.toFixed(2);
    const upiUri = `upi://pay?pa=7990234132@fam&pn=BillFlow%20Store&am=${amount}&cu=INR`;
    new QRCode(qrContainer, {
        text: upiUri,
        width: 140,
        height: 140,
        colorDark: "#0f172a",
        colorLight: "#ffffff"
    });
}

document.addEventListener('DOMContentLoaded', () => addItemRow());
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
if (!empty($error)) {
    echo "<script>document.addEventListener('DOMContentLoaded', () => showToast(" . json_encode($error) . ", 'error'));</script>";
}
?>