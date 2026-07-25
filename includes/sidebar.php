<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['user_role'] ?? 'user';
?>
<!-- Sidebar -->
<aside class="w-64 bg-[#064e3b] text-white hidden md:flex flex-col shadow-xl flex-shrink-0 transition-all duration-300 relative z-[1100]">
    <div class="h-16 flex items-center px-6 border-b border-green-800/50">
        <svg class="w-6 h-6 text-green-300 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
        <span class="text-lg font-bold tracking-tight">Test System</span>
    </div>
    
    <div class="flex-1 overflow-y-auto py-4">
        <nav class="space-y-1 px-3">
            <a href="<?php echo BASE_URL . $role; ?>/dashboard.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo $current_page == 'dashboard.php' ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                <svg class="w-5 h-5 mr-3 <?php echo $current_page == 'dashboard.php' ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Bosh sahifa
            </a>
            
            <?php if($role === 'user'): ?>
            <a href="#" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-green-800/50 text-green-100">
                <svg class="w-5 h-5 mr-3 text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                Tanlovda ishtirok etish
            </a>
            <a href="#" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-green-800/50 text-green-100">
                <svg class="w-5 h-5 mr-3 text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                Test ishlash
            </a>
            <a href="<?php echo BASE_URL; ?>videos.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-green-800/50 text-green-100">
                <svg class="w-5 h-5 mr-3 text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                Video darsliklar
            </a>
            <a href="#" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-green-800/50 text-green-100">
                <svg class="w-5 h-5 mr-3 text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                Reyting
            </a>
            <?php endif; ?>

            <?php if($role === 'teacher'): ?>
            <div class="pt-4 mt-4 border-t border-green-800/50">
                <p class="px-3 text-xs font-semibold text-green-400 uppercase tracking-wider mb-2">Boshqaruv</p>
                <a href="<?php echo BASE_URL; ?>teacher/contests.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo $current_page == 'contests.php' ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                    <svg class="w-5 h-5 mr-3 <?php echo $current_page == 'contests.php' ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                    Tanlovlar
                </a>
                <a href="<?php echo BASE_URL; ?>teacher/tests.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo $current_page == 'tests.php' ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                    <svg class="w-5 h-5 mr-3 <?php echo $current_page == 'tests.php' ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    Testlar
                </a>
                <a href="<?php echo BASE_URL; ?>teacher/question_categories.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo (strpos($current_page, 'question') !== false) ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                    <svg class="w-5 h-5 mr-3 <?php echo (strpos($current_page, 'question') !== false) ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    Savollar Bazasi
                </a>
                <a href="<?php echo BASE_URL; ?>teacher/ratings.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo $current_page == 'ratings.php' ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                    <svg class="w-5 h-5 mr-3 <?php echo $current_page == 'ratings.php' ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    Reytinglar
                </a>
                <a href="<?php echo BASE_URL; ?>teacher/video_lessons.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo $current_page == 'video_lessons.php' ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                    <svg class="w-5 h-5 mr-3 <?php echo $current_page == 'video_lessons.php' ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                    Video darslar
                </a>
            </div>
            <?php endif; ?>

            <?php if($role === 'admin'): ?>
            <div class="pt-4 mt-4 border-t border-green-800/50">
                <p class="px-3 text-xs font-semibold text-green-400 uppercase tracking-wider mb-2">Tizim</p>
                <a href="<?php echo BASE_URL; ?>admin/users.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo $current_page == 'users.php' ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                    <svg class="w-5 h-5 mr-3 <?php echo $current_page == 'users.php' ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    Foydalanuvchilar
                </a>
                <a href="<?php echo BASE_URL; ?>admin/all_contests.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo $current_page == 'all_contests.php' ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                    <svg class="w-5 h-5 mr-3 <?php echo $current_page == 'all_contests.php' ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    Barcha Tanlovlar
                </a>
                <a href="<?php echo BASE_URL; ?>admin/results.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors sidebar-menu-item <?php echo $current_page == 'results.php' ? 'active' : 'hover:bg-green-800/50 text-green-100'; ?>">
                    <svg class="w-5 h-5 mr-3 <?php echo $current_page == 'results.php' ? 'text-white' : 'text-green-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    Natijalar
                </a>
            </div>
            <?php endif; ?>
        </nav>
    </div>
    
    <div class="p-4 border-t border-green-800/50">
        <a href="<?php echo BASE_URL; ?>logout.php" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-red-500/20 text-red-200">
            <svg class="w-5 h-5 mr-3 text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Chiqish
        </a>
    </div>
</aside>

<!-- Mobile Bottom Navigation -->
<div class="md:hidden fixed bottom-0 left-0 right-0 bg-[#064e3b] text-green-100 z-[1100] shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)] pb-safe border-t border-green-800">
    <div class="flex justify-around items-center h-16">
        <a href="<?php echo BASE_URL . $role; ?>/dashboard.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $current_page == 'dashboard.php' ? 'text-white font-semibold' : 'text-green-300 hover:text-white'; ?>">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span class="text-[10px]">Bosh sahifa</span>
        </a>
        
        <?php if($role === 'teacher'): ?>
        <a href="<?php echo BASE_URL; ?>teacher/contests.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $current_page == 'contests.php' ? 'text-white font-semibold' : 'text-green-300 hover:text-white'; ?>">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
            <span class="text-[10px]">Tanlovlar</span>
        </a>
        <a href="<?php echo BASE_URL; ?>teacher/tests.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $current_page == 'tests.php' || strpos($current_page, 'question') !== false ? 'text-white font-semibold' : 'text-green-300 hover:text-white'; ?>">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            <span class="text-[10px]">Testlar</span>
        </a>
        <a href="<?php echo BASE_URL; ?>teacher/ratings.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $current_page == 'ratings.php' ? 'text-white font-semibold' : 'text-green-300 hover:text-white'; ?>">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
            <span class="text-[10px]">Reyting</span>
        </a>
        <a href="<?php echo BASE_URL; ?>teacher/video_lessons.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $current_page == 'video_lessons.php' ? 'text-white font-semibold' : 'text-green-300 hover:text-white'; ?>">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
            <span class="text-[10px]">Videolar</span>
        </a>
        <?php endif; ?>
        
        <?php if($role === 'admin'): ?>
        <a href="<?php echo BASE_URL; ?>admin/users.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $current_page == 'users.php' ? 'text-white font-semibold' : 'text-green-300 hover:text-white'; ?>">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            <span class="text-[10px]">Userlar</span>
        </a>
        <a href="<?php echo BASE_URL; ?>admin/all_contests.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $current_page == 'all_contests.php' ? 'text-white font-semibold' : 'text-green-300 hover:text-white'; ?>">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            <span class="text-[10px]">Tanlovlar</span>
        </a>
        <a href="<?php echo BASE_URL; ?>admin/results.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $current_page == 'results.php' ? 'text-white font-semibold' : 'text-green-300 hover:text-white'; ?>">
            <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
            <span class="text-[10px]">Natijalar</span>
        </a>
        <?php endif; ?>
    </div>
</div>
