<?php
require_once '../config.php';
require_once '../includes/auth.php';

require_login();
check_role_access('teacher');

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col min-w-0 bg-slate-50">
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Main Content Area -->
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        <div class="flex flex-col xl:flex-row gap-6">
            
            <!-- Left Content (Main) -->
            <div class="flex-1 flex flex-col gap-6">
                <!-- Welcome Banner -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900 mb-2">Xush kelibsiz (O'qituvchi)!</h1>
                        <p class="text-slate-500">Test System platformasiga xush kelibsiz.<br>O'quvchilar uchun testlar yarating va jarayonni nazorat qiling.</p>
                    </div>
                    <div class="hidden md:block">
                        <img src="https://ui-avatars.com/api/?name=Banner&background=ecfdf5&color=064e3b&size=120&bold=true" alt="Banner" class="w-32 h-32 object-contain rounded-xl">
                    </div>
                </div>

                <!-- Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    
                    <!-- Card 1 -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-md transition-shadow group cursor-pointer" onclick="window.location.href='contests.php'">
                        <div class="flex justify-between items-start mb-4">
                            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                            </div>
                            <span class="px-2.5 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded-md">Tanlovlar</span>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 mb-1">Tanlovlar yaratish</h3>
                        <p class="text-xs text-slate-500 mb-4 line-clamp-2">Test jarayonlari uchun yangi tanlov tadbirlari yaratish va boshqarish.</p>
                        <a href="contests.php" class="inline-flex items-center text-xs font-medium text-blue-600 hover:text-blue-800 transition-colors">
                            Boshqarish <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </a>
                    </div>

                    <!-- Card 2 -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-md transition-shadow group cursor-pointer" onclick="window.location.href='tests.php'">
                        <div class="flex justify-between items-start mb-4">
                            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                            </div>
                            <span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-md">Testlar</span>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 mb-1">Testlar tuzish</h3>
                        <p class="text-xs text-slate-500 mb-4 line-clamp-2">Tanlovlar uchun test savollarini shakllantirish va ularni yoqish/o'chirish.</p>
                        <a href="tests.php" class="inline-flex items-center text-xs font-medium text-emerald-600 hover:text-emerald-800 transition-colors">
                            Boshqarish <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </a>
                    </div>

                    <!-- Card 3 -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-md transition-shadow group cursor-pointer" onclick="window.location.href='ratings.php'">
                        <div class="flex justify-between items-start mb-4">
                            <div class="w-10 h-10 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                            </div>
                            <span class="px-2.5 py-1 bg-orange-100 text-orange-700 text-xs font-semibold rounded-md">Reytinglar</span>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 mb-1">O'quvchilar reytingi</h3>
                        <p class="text-xs text-slate-500 mb-4 line-clamp-2">Test yechgan o'quvchilar natijalari va o'zlashtirish reytinglari hisoboti.</p>
                        <a href="ratings.php" class="inline-flex items-center text-xs font-medium text-orange-600 hover:text-orange-800 transition-colors">
                            Ko'rish <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </a>
                    </div>

                </div>
            </div>

            <!-- Right Sidebar (Stats) -->
            <div class="w-full xl:w-80 flex flex-col gap-6">
                
                <!-- Statistika -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                    <h3 class="text-sm font-bold text-slate-900 mb-4">Umumiy ko'rsatkichlar</h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between items-center py-2 border-b border-slate-100 last:border-0">
                            <span class="text-slate-500">Jami o'quvchilar</span>
                            <span class="font-semibold text-slate-900">120</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-slate-100 last:border-0">
                            <span class="text-slate-500">Jami testlar</span>
                            <span class="font-semibold text-slate-900">45</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-slate-100 last:border-0">
                            <span class="text-slate-500">O'rtacha o'zlashtirish</span>
                            <span class="font-semibold text-emerald-500">82%</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
