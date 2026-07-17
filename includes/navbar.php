<!-- Top Navbar -->
<header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6 flex-shrink-0">
    <!-- Search -->
    <div class="flex-1 max-w-lg">
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="text" class="block w-full pl-10 pr-3 py-2 border border-slate-200 rounded-lg bg-slate-50 text-sm placeholder-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#064e3b] focus:border-transparent transition-colors" placeholder="Qidirish...">
        </div>
    </div>
    
    <!-- Right Actions -->
    <div class="flex items-center space-x-4 ml-6">
        <button class="text-slate-400 hover:text-slate-600 transition-colors relative">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
            <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
        </button>
        
        <div class="relative group">
            <button class="flex items-center space-x-3 pl-4 border-l border-slate-200 focus:outline-none">
                <div class="w-8 h-8 rounded-full bg-[#064e3b] text-white flex items-center justify-center font-bold text-sm">
                    <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
                </div>
                <div class="hidden sm:block text-left">
                    <div class="text-sm font-semibold text-slate-700 leading-tight"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Foydalanuvchi'); ?></div>
                    <div class="text-xs text-slate-500 capitalize"><?php echo htmlspecialchars($_SESSION['user_role'] ?? 'user'); ?></div>
                </div>
                <svg class="w-4 h-4 text-slate-400 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-200 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50">
                <div class="py-1">
                    <a href="../index.php" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                        <i class="fas fa-home w-5 text-slate-400"></i> Bosh sahifaga qaytish
                    </a>
                    <hr class="border-slate-100 my-1">
                    <a href="../logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                        <i class="fas fa-sign-out-alt w-5 text-red-400"></i> Chiqish
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
