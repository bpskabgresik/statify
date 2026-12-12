<!-- Sidebar Component -->
<nav class="sidebar">
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    <div class="sidebar-logo">
        <img src="../assets/img/statifyPutih.png" alt="Logo" class="sidebar-logo-img">
    </div>
    <ul class="sidebar-menu">
        <li>
            <a href="dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </span> 
                <span class="text">Dashboard</span>
            </a>
        </li>
        <li>
            <a href="manage_events.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_events.php' || basename($_SERVER['PHP_SELF']) == 'attendance_list.php' || basename($_SERVER['PHP_SELF']) == 'event_participants.php') ? 'active' : ''; ?>">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </span> 
                <span class="text">Kelola Event</span>
            </a>
        </li>
        <li>
            <a href="manage_users.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? 'active' : ''; ?>">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span> 
                <span class="text">Kelola Pengguna</span>
            </a>
        </li>
        
        <li>
            <a href="manage_officials.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_officials.php') ? 'active' : ''; ?>">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                    </svg>
                </span>
                <span class="text">Kelola Pejabat BPS</span>
            </a>
        </li>

        <li class="dropdown">
            <a href="#" class="dropdown-toggle <?php echo (basename($_SERVER['PHP_SELF']) == 'global_forms.php') ? 'active' : ''; ?>" onclick="toggleDropdown(event)">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                </span> 
                <span class="text">Kelola Formulir</span>
            </a>
            <ul class="dropdown-menu" id="formDropdown" style="display:<?php echo (basename($_SERVER['PHP_SELF']) == 'global_forms.php') ? 'block' : 'none'; ?>; padding-left: 20px; list-style:none;">
                <li><a href="global_forms.php?type=attendance" style="color:rgba(255,255,255,0.7); text-decoration:none; display:block; padding:5px 0;">• Form Absensi</a></li>
                <li><a href="global_forms.php?type=participant" style="color:rgba(255,255,255,0.7); text-decoration:none; display:block; padding:5px 0;">• Form Partisipan</a></li>
            </ul>
        </li>

        <li>
            <a href="../index.php" target="_blank">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="2" y1="12" x2="22" y2="12"></line>
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                    </svg>
                </span> 
                <span class="text">Lihat Website</span>
            </a>
        </li>
        <li>
            <a href="../auth/logout.php" style="color: #ff6b6b;">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </span> 
                <span class="text">Logout</span>
            </a>
        </li>
    </ul>
</nav>
