<?php
// public/dashboard.php
require_once __DIR__ . '/../auth/check_auth.php';
require_once __DIR__ . '/../config/db.php';

// Aggregate Stats Queries
$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices")->fetchColumn();
$todaySales   = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$totalBills   = (int)$pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock_qty <= 5")->fetchColumn();

// Recent 5 Invoices
$recentInvoices = $pdo->query("SELECT * FROM invoices ORDER BY id DESC LIMIT 5")->fetchAll();

$pageTitle = "Dashboard — BillFlow";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Top Welcome Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h1>
            <p class="text-sm text-slate-500">Here is your billing & inventory overview for today</p>
        </div>
        <a href="create_bill.php" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2.5 rounded-xl shadow-sm transition">
            <i class="fa-solid fa-cart-plus"></i>
            <span>Create New Bill</span>
        </a>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-indian-rupee-sign"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Total Revenue</p>
                <p class="text-xl font-bold text-slate-800 mt-0.5">₹<?= number_format($totalRevenue, 2) ?></p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Today's Sales</p>
                <p class="text-xl font-bold text-slate-800 mt-0.5">₹<?= number_format($todaySales, 2) ?></p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-file-invoice"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Total Invoices</p>
                <p class="text-xl font-bold text-slate-800 mt-0.5"><?= $totalBills ?></p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Low Stock Items</p>
                <p class="text-xl font-bold text-slate-800 mt-0.5"><?= $lowStockCount ?> <span class="text-xs font-normal text-slate-400">products</span></p>
            </div>
        </div>
    </div>

    <!-- Recent Invoices Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-semibold text-slate-800 text-base">Recent Transactions</h2>
            <a href="invoices.php" class="text-xs font-medium text-indigo-600 hover:underline">View All &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                        <th class="py-3 px-6">Invoice No</th>
                        <th class="py-3 px-6">Customer</th>
                        <th class="py-3 px-6">Method</th>
                        <th class="py-3 px-6">Amount</th>
                        <th class="py-3 px-6">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if (empty($recentInvoices)): ?>
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">No transactions recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentInvoices as $inv): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-6 font-mono font-semibold text-indigo-600"><?= htmlspecialchars($inv['invoice_no']) ?></td>
                                <td class="py-3 px-6 font-medium text-slate-800"><?= htmlspecialchars($inv['customer_name']) ?></td>
                                <td class="py-3 px-6 text-slate-600"><?= htmlspecialchars($inv['payment_method']) ?></td>
                                <td class="py-3 px-6 font-semibold text-slate-800">₹<?= number_format($inv['total_amount'], 2) ?></td>
                                <td class="py-3 px-6 text-slate-500 text-xs"><?= date('d M Y, h:i A', strtotime($inv['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>