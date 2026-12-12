<?php
// public/invoices.php
require_once __DIR__ . '/../auth/check_auth.php';
require_once __DIR__ . '/../config/db.php';

$error = '';

// Handle Invoice Delete + Automatic Stock Restore
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_invoice') {
    $invId = (int)($_POST['invoice_id'] ?? 0);
    if ($invId > 0) {
        try {
            $pdo->beginTransaction();

            // 1. Fetch items to restore stock
            $stmtItems = $pdo->prepare("SELECT product_id, quantity FROM invoice_items WHERE invoice_id = :id");
            $stmtItems->execute([':id' => $invId]);
            $items = $stmtItems->fetchAll();

            $stmtRestore = $pdo->prepare("UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :pid");
            foreach ($items as $it) {
                $stmtRestore->execute([':qty' => $it['quantity'], ':pid' => $it['product_id']]);
            }

            // 2. Delete invoice (invoice_items cascades automatically)
            $stmtDel = $pdo->prepare("DELETE FROM invoices WHERE id = :id");
            $stmtDel->execute([':id' => $invId]);

            $pdo->commit();
            header("Location: invoices.php?deleted=1");
            exit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Failed to delete invoice: " . $e->getMessage();
        }
    } else {
        $error = "Invalid invoice ID.";
    }
}

// Fetch all invoices with accounter name
$stmt = $pdo->query("
    SELECT i.*, u.name AS created_by_name 
    FROM invoices i 
    JOIN users u ON i.created_by = u.id 
    ORDER BY i.id DESC
");
$invoices = $stmt->fetchAll();

// Fetch all invoice items grouped by invoice_id for instant receipt preview
$itemsStmt = $pdo->query("
    SELECT ii.*, p.name AS product_name, p.tax_rate 
    FROM invoice_items ii 
    JOIN products p ON ii.product_id = p.id
");
$allItems = $itemsStmt->fetchAll();

$itemsByInvoice = [];
foreach ($allItems as $item) {
    $itemsByInvoice[$item['invoice_id']][] = $item;
}

$pageTitle = "Invoices History — BillFlow";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Invoices History</h1>
            <p class="text-sm text-slate-500">View, verify, and print generated customer bills</p>
        </div>
        <a href="create_bill.php" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-xl shadow-sm transition">
            <i class="fa-solid fa-plus"></i>
            <span>New Bill</span>
        </a>
    </div>

    <!-- Invoices Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                        <th class="py-3.5 px-6">Invoice No</th>
                        <th class="py-3.5 px-6">Customer</th>
                        <th class="py-3.5 px-6">Payment</th>
                        <th class="py-3.5 px-6">Total Amount</th>
                        <th class="py-3.5 px-6">Date</th>
                        <th class="py-3.5 px-6 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                No invoices generated yet. Create your first bill!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-6 font-mono font-semibold text-indigo-600">
                                    <?= htmlspecialchars($inv['invoice_no']) ?>
                                </td>
                                <td class="py-3.5 px-6">
                                    <p class="font-medium text-slate-800"><?= htmlspecialchars($inv['customer_name']) ?></p>
                                    <?php if (!empty($inv['customer_phone'])): ?>
                                        <p class="text-xs text-slate-400"><?= htmlspecialchars($inv['customer_phone']) ?></p>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-6">
                                    <?php
                                        $badge = match($inv['payment_method']) {
                                            'UPI' => 'bg-purple-50 text-purple-700',
                                            'Card' => 'bg-blue-50 text-blue-700',
                                            default => 'bg-emerald-50 text-emerald-700'
                                        };
                                    ?>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $badge ?>">
                                        <?= htmlspecialchars($inv['payment_method']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-6 font-bold text-slate-800">
                                    ₹<?= number_format($inv['total_amount'], 2) ?>
                                </td>
                                <td class="py-3.5 px-6 text-slate-500 text-xs">
                                    <?= date('d M Y, h:i A', strtotime($inv['created_at'])) ?>
                                </td>
                                <td class="py-3.5 px-6 text-right space-x-1">
                                    <button type="button" onclick='openReceipt(<?= json_encode($inv) ?>)'
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-600 text-xs font-medium transition cursor-pointer">
                                        <i class="fa-solid fa-eye"></i>
                                        <span>View</span>
                                    </button>
                                    <form method="POST" action="" class="inline" onsubmit="return confirm('Delete this invoice? Stock will be restored automatically.');">
                                        <input type="hidden" name="action" value="delete_invoice">
                                        <input type="hidden" name="invoice_id" value="<?= (int)$inv['id'] ?>">
                                        <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition cursor-pointer" title="Delete & Restore Stock">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Receipt Preview Modal -->
<div id="receiptModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden items-center justify-center p-4">
    <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden animate-fade-in">
        <!-- Modal Header (Hidden on Print) -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between print:hidden">
            <span class="font-semibold text-slate-700 text-sm">Invoice Receipt</span>
            <div class="flex items-center gap-2">
                <button onclick="window.print()" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-print"></i>
                    <span>Print</span>
                </button>
                <button onclick="closeReceipt()" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
        </div>

        <!-- Printable Receipt Body -->
        <div id="printableArea" class="p-6 space-y-5 text-sm">
            <div class="flex justify-between items-start border-b border-slate-200 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">BillFlow Store</h2>
                    <p class="text-xs text-slate-500">Tax Invoice / Cash Memo</p>
                </div>
                <div class="text-right">
                    <p id="recInvoiceNo" class="font-mono font-bold text-indigo-600"></p>
                    <p id="recDate" class="text-xs text-slate-500"></p>
                </div>
            </div>

            <div class="flex justify-between text-xs bg-slate-50 p-3 rounded-xl">
                <div>
                    <p class="text-slate-400 uppercase font-semibold">Billed To</p>
                    <p id="recCustomer" class="font-bold text-slate-800 text-sm mt-0.5"></p>
                    <p id="recPhone" class="text-slate-500"></p>
                </div>
                <div class="text-right">
                    <p class="text-slate-400 uppercase font-semibold">Payment Mode</p>
                    <p id="recPayment" class="font-bold text-slate-800 text-sm mt-0.5"></p>
                    <p id="recBilledBy" class="text-slate-500"></p>
                </div>
            </div>

            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase">
                        <th class="py-2">Item</th>
                        <th class="py-2 text-center">Qty</th>
                        <th class="py-2 text-right">Rate</th>
                        <th class="py-2 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody id="recItemsBody" class="divide-y divide-slate-100"></tbody>
            </table>

            <div class="border-t border-slate-200 pt-3 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span id="recSubtotal"></span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Total GST</span>
                    <span id="recTax"></span>
                </div>
                <div class="flex justify-between text-base font-bold text-slate-800 pt-2 border-t border-slate-200">
                    <span>Grand Total</span>
                    <span id="recGrandTotal" class="text-indigo-600"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const itemsByInvoice = <?= json_encode($itemsByInvoice) ?>;

function openReceipt(inv) {
    document.getElementById('recInvoiceNo').textContent = inv.invoice_no;
    document.getElementById('recDate').textContent = inv.created_at;
    document.getElementById('recCustomer').textContent = inv.customer_name;
    document.getElementById('recPhone').textContent = inv.customer_phone || 'No phone provided';
    document.getElementById('recPayment').textContent = inv.payment_method;
    document.getElementById('recBilledBy').textContent = 'By: ' + inv.created_by_name;

    document.getElementById('recSubtotal').textContent = '₹' + parseFloat(inv.subtotal).toFixed(2);
    document.getElementById('recTax').textContent = '₹' + parseFloat(inv.tax_amount).toFixed(2);
    document.getElementById('recGrandTotal').textContent = '₹' + parseFloat(inv.total_amount).toFixed(2);

    const tbody = document.getElementById('recItemsBody');
    tbody.innerHTML = '';
    const items = itemsByInvoice[inv.id] || [];

    items.forEach(item => {
        tbody.innerHTML += `
            <tr>
                <td class="py-2.5 font-medium text-slate-800">${item.product_name} <span class="text-slate-400">(${item.tax_rate}% GST)</span></td>
                <td class="py-2.5 text-center">${item.quantity}</td>
                <td class="py-2.5 text-right">₹${parseFloat(item.unit_price).toFixed(2)}</td>
                <td class="py-2.5 text-right font-semibold">₹${parseFloat(item.line_total).toFixed(2)}</td>
            </tr>
        `;
    });

    const modal = document.getElementById('receiptModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeReceipt() {
    const modal = document.getElementById('receiptModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
if (!empty($error)) {
    echo "<script>document.addEventListener('DOMContentLoaded', () => showToast(" . json_encode($error) . ", 'error'));</script>";
}
?>