<?php
// public/products.php
require_once __DIR__ . '/../auth/check_auth.php';
require_once __DIR__ . '/../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';

    // 1. ADD PRODUCT
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $tax_rate = (float)($_POST['tax_rate'] ?? 0);
        $stock_qty = (int)($_POST['stock_qty'] ?? 0);

        if (empty($name) || $price <= 0) {
            $error = "Product name and valid price (> 0) are required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO products (name, sku, price, tax_rate, stock_qty) VALUES (:name, :sku, :price, :tax_rate, :stock_qty)");
                $stmt->execute([
                    ':name' => $name,
                    ':sku' => $sku ?: null,
                    ':price' => $price,
                    ':tax_rate' => $tax_rate,
                    ':stock_qty' => max(0, $stock_qty)
                ]);
                header("Location: products.php?added=1");
                exit();
            } catch (PDOException $e) {
                $error = ($e->getCode() == 23000) ? "SKU already exists." : "Error adding product.";
            }
        }
    }

    // 2. UPDATE PRODUCT
    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $tax_rate = (float)($_POST['tax_rate'] ?? 0);
        $stock_qty = (int)($_POST['stock_qty'] ?? 0);

        if ($id <= 0 || empty($name) || $price <= 0) {
            $error = "Invalid product details.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE products SET name = :name, sku = :sku, price = :price, tax_rate = :tax_rate, stock_qty = :stock_qty WHERE id = :id");
                $stmt->execute([
                    ':name' => $name,
                    ':sku' => $sku ?: null,
                    ':price' => $price,
                    ':tax_rate' => $tax_rate,
                    ':stock_qty' => max(0, $stock_qty),
                    ':id' => $id
                ]);
                header("Location: products.php?updated=1");
                exit();
            } catch (PDOException $e) {
                $error = ($e->getCode() == 23000) ? "SKU already used by another product." : "Error updating product.";
            }
        }
    }

    // 3. DELETE PRODUCT
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
                $stmt->execute([':id' => $id]);
                header("Location: products.php?deleted=1");
                exit();
            } catch (PDOException $e) {
                // Foreign key constraint (23000) if product is already part of an existing invoice
                $error = ($e->getCode() == 23000)
                    ? "Cannot delete: This product is linked to existing invoices. Set stock to 0 instead."
                    : "Error deleting product.";
            }
        }
    }
}

$products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();

$pageTitle = "Products — BillFlow";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-6xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Products Catalog</h1>
        <p class="text-sm text-slate-500">Add, edit, or manage inventory & GST rates</p>
    </div>

    <!-- Add Product Card -->
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6">
        <h2 class="text-sm font-semibold text-slate-800 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-plus-circle text-indigo-600"></i>
            <span>Add New Product</span>
        </h2>
        <form method="POST" action="" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
            <input type="hidden" name="action" value="add">
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Product Name *</label>
                <input type="text" name="name" required placeholder="e.g. Wireless Mouse"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">SKU / Code</label>
                <input type="text" name="sku" placeholder="e.g. PRD-02"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Price (₹) *</label>
                <input type="number" step="0.01" min="0.01" name="price" required placeholder="499.00"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tax / GST (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="18"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
            <div class="flex gap-2">
                <div class="w-24">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Stock</label>
                    <input type="number" min="0" name="stock_qty" value="10"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                </div>
                <button type="submit" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium py-2 px-4 rounded-xl shadow-xs transition cursor-pointer h-[38px]" style="margin-top: 19.5px;">
                    Add
                </button>
            </div>
        </form>
    </div>

    <!-- Products List Table -->
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-6">Product</th>
                        <th class="py-3.5 px-6">P-Code</th>
                        <th class="py-3.5 px-6">Unit Price</th>
                        <th class="py-3.5 px-6">Tax (%)</th>
                        <th class="py-3.5 px-6">In Stock</th>
                        <th class="py-3.5 px-6 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if (empty($products)): ?>
                        <tr><td colspan="6" class="py-10 text-center text-slate-400">No products added yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-6 font-medium text-slate-800"><?= htmlspecialchars($p['name']) ?></td>
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-500"><?= htmlspecialchars($p['sku'] ?? '—') ?></td>
                                <td class="py-3.5 px-6 font-mono font-semibold text-slate-800">₹<?= number_format($p['price'], 2) ?></td>
                                <td class="py-3.5 px-6 text-slate-600"><?= number_format($p['tax_rate'], 1) ?>%</td>
                                <td class="py-3.5 px-6">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $p['stock_qty'] > 5 ? 'bg-emerald-50 text-emerald-700' : ($p['stock_qty'] > 0 ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-600') ?>">
                                        <?= (int)$p['stock_qty'] ?> units
                                    </span>
                                </td>
                                <td class="py-3.5 px-6 text-right space-x-1">
                                    <button type="button" onclick='openEditModal(<?= json_encode($p) ?>)'
                                        class="p-2 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition cursor-pointer" title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form method="POST" action="" class="inline" onsubmit="return confirm('Delete this product permanently?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                        <button type="submit" class="p-2 text-slate-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Delete">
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

<!-- Edit Product Modal -->
<div id="editModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-800 text-lg">Edit Product</h3>
            <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Product Name *</label>
                <input type="text" name="name" id="editName" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm outline-none focus:border-indigo-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">SKU</label>
                    <input type="text" name="sku" id="editSku" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Price (₹) *</label>
                    <input type="number" step="0.01" min="0.01" name="price" id="editPrice" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tax / GST (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate" id="editTax" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Stock Qty</label>
                    <input type="number" min="0" name="stock_qty" id="editStock" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-sm font-medium bg-indigo-600 hover:bg-indigo-700 text-white cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(p) {
    document.getElementById('editId').value = p.id;
    document.getElementById('editName').value = p.name;
    document.getElementById('editSku').value = p.sku || '';
    document.getElementById('editPrice').value = p.price;
    document.getElementById('editTax').value = p.tax_rate;
    document.getElementById('editStock').value = p.stock_qty;
    const modal = document.getElementById('editModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeEditModal() {
    const modal = document.getElementById('editModal');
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