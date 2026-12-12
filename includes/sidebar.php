<?php
// includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="min-h-screen flex flex-col md:flex-row">
    <!-- Hover-Expandable Sidebar -->
    <aside class="group w-full md:w-20 md:hover:w-64 bg-slate-900 text-slate-300 flex flex-col justify-between shrink-0 transition-all duration-300 ease-in-out overflow-hidden z-30 shadow-xl">
        <div>
            <!-- Brand -->
            <div class="p-4 flex items-center gap-3.5 border-b border-slate-800 h-[76px]">
                <div class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-lg shadow shrink-0">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div class="opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap">
                    <h2 class="text-white font-bold text-lg leading-tight">BillFlow</h2>
                    <span class="text-xs text-slate-400">Accounter Panel</span>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="p-3 space-y-2">
                <a href="dashboard.php" class="flex items-center gap-4 px-3.5 py-3 rounded-xl transition <?= $currentPage === 'dashboard.php' ? 'bg-indigo-600 text-white font-medium shadow-md shadow-indigo-950/40' : 'hover:bg-slate-800 hover:text-white' ?>">
                    <i class="fa-solid fa-chart-pie w-6 text-center text-base shrink-0"></i>
                    <span class="opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap">Dashboard</span>
                </a>
                <a href="create_bill.php" class="flex items-center gap-4 px-3.5 py-3 rounded-xl transition <?= $currentPage === 'create_bill.php' ? 'bg-indigo-600 text-white font-medium shadow-md shadow-indigo-950/40' : 'hover:bg-slate-800 hover:text-white' ?>">
                    <i class="fa-solid fa-cart-plus w-6 text-center text-base shrink-0"></i>
                    <span class="opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap">Create New Bill</span>
                </a>
                <a href="products.php" class="flex items-center gap-4 px-3.5 py-3 rounded-xl transition <?= $currentPage === 'products.php' ? 'bg-indigo-600 text-white font-medium shadow-md shadow-indigo-950/40' : 'hover:bg-slate-800 hover:text-white' ?>">
                    <i class="fa-solid fa-boxes-stacked w-6 text-center text-base shrink-0"></i>
                    <span class="opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap">Products</span>
                </a>
                <a href="invoices.php" class="flex items-center gap-4 px-3.5 py-3 rounded-xl transition <?= $currentPage === 'invoices.php' ? 'bg-indigo-600 text-white font-medium shadow-md shadow-indigo-950/40' : 'hover:bg-slate-800 hover:text-white' ?>">
                    <i class="fa-solid fa-file-invoice-dollar w-6 text-center text-base shrink-0"></i>
                    <span class="opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity duration-200 whitespace-nowrap">Invoices History</span>
                </a>
            </nav>
        </div>

        <!-- User Info & Logout -->
        <div class="p-3 border-t border-slate-800">
            <div class="flex items-center justify-center md:group-hover:justify-between bg-slate-800/70 p-2 rounded-xl transition-all">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-indigo-600/20 border border-indigo-500/30 text-indigo-400 flex items-center justify-center font-bold shrink-0">
                        <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                    </div>
                    <div class="hidden md:group-hover:block truncate">
                        <p class="text-sm font-medium text-white truncate"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                        <p class="text-xs text-slate-400 truncate"><?= htmlspecialchars($_SESSION['user_email']) ?></p>
                    </div>
                </div>
                <a href="../auth/logout.php" title="Logout" class="hidden md:group-hover:inline-flex p-2 text-red-400 hover:bg-red-500/10 hover:text-red-300 rounded-lg transition shrink-0">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content Area Starts -->
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">