<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inspection System')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    @stack('styles')
    <style>
        /* Sidebar styling */
        .sidebar-link {
            position: relative;
            transition: background-color 0.2s ease;
        }
        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .sidebar-link.active {
            background-color: rgba(255, 255, 255, 0.2);
            border-left: 4px solid #fff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .sidebar-link.active::before {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 70%;
            background: white;
            border-radius: 3px 0 0 3px;
        }
        
        /* Sidebar collapse/expand */
        #sidebar {
            width: 16rem;
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }
        #sidebar.sidebar-collapsed {
            width: 4rem;
        }
        #sidebar.sidebar-collapsed .sidebar-text,
        #sidebar.sidebar-collapsed .section-title {
            opacity: 0;
            display: none;
        }
        #sidebar.sidebar-collapsed .sidebar-link {
            justify-content: center;
            padding-left: 1rem;
            padding-right: 1rem;
        }
        #sidebar:not(.sidebar-collapsed) .sidebar-text,
        #sidebar:not(.sidebar-collapsed) .section-title {
            opacity: 1;
            display: inline;
        }
        
        /* Main content */
        #main-content {
            margin-left: 16rem;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        #main-content.content-expanded {
            margin-left: 4rem;
        }
        
        /* Button hover effects - minimal */
        button, .btn, a[class*="bg-"] {
            transition: background-color 0.15s ease;
        }
        
        /* Loading animation */
        .loading {
            position: relative;
            pointer-events: none;
            opacity: 0.6;
        }
        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid #3b82f6;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        

        
        /* Tooltip */
        [data-tooltip] {
            position: relative;
        }
        [data-tooltip]::before {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%) translateY(-8px);
            padding: 6px 12px;
            background: rgba(0, 0, 0, 0.9);
            color: white;
            border-radius: 6px;
            font-size: 12px;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s;
            z-index: 1000;
        }
        [data-tooltip]:hover::before {
            opacity: 1;
        }
        
        @media (max-width: 1024px) {
            #sidebar {
                width: 16rem;
            }
            #sidebar.sidebar-collapsed {
                width: 4rem;
            }
            #main-content {
                margin-left: 0;
            }
            #main-content.content-expanded {
                margin-left: 0;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Top Navigation -->
    <nav class="bg-blue-600 text-white shadow-lg fixed top-0 left-0 right-0 z-50">
        <div class="px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <a href="{{ route('dashboard') }}" class="text-xl font-bold">
                        <i class="fas fa-clipboard-check mr-2"></i>Inspection System
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    @php
                        // Get unread notifications (notifications from last 24 hours)
                        $notifications = \App\Models\Activity::where('user_id', Auth::id())
                            ->whereIn('action', ['New Assignment', 'Report Approved', 'Report Rejected', 'New Submitted Report'])
                            ->where('created_at', '>=', now()->subHours(24))
                            ->latest()
                            ->take(5)
                            ->get();
                        $notificationCount = $notifications->count();
                    @endphp
                    
                    <!-- Notification Bell -->
                    <div class="relative notification-dropdown">
                        <button type="button" class="hover:text-blue-200 relative" onclick="toggleNotifications()">
                            <i class="fas fa-bell text-xl"></i>
                            @if($notificationCount > 0)
                                <span id="notificationBadge" class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-bold" style="opacity: 0;">{{ $notificationCount }}</span>
                            @endif
                        </button>
                        
                        <!-- Notification Dropdown -->
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 text-gray-800 z-50">
                            <div class="p-4 border-b border-gray-200">
                                <h3 class="font-semibold text-gray-900">Notifications</h3>
                                <p class="text-xs text-gray-500">Last 24 hours</p>
                            </div>
                            <div id="notificationList" class="max-h-96 overflow-y-auto">
                                @forelse($notifications as $notification)
                                    <div class="notification-item p-4 border-b border-gray-100 hover:bg-gray-50 transition" data-notification-id="{{ $notification->id }}">
                                        <div class="flex items-start">
                                            <div class="flex-shrink-0">
                                                @if($notification->action === 'New Assignment')
                                                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                                        <i class="fas fa-plus text-blue-600 text-sm"></i>
                                                    </div>
                                                @elseif($notification->action === 'Report Approved')
                                                    <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                                                        <i class="fas fa-check text-green-600 text-sm"></i>
                                                    </div>
                                                @elseif($notification->action === 'Report Rejected')
                                                    <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                                                        <i class="fas fa-times text-red-600 text-sm"></i>
                                                    </div>
                                                @elseif($notification->action === 'New Submitted Report')
                                                    <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                                                        <i class="fas fa-paper-plane text-yellow-600 text-sm"></i>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="ml-3 flex-1">
                                                <p class="text-sm font-medium text-gray-900">{{ $notification->action }}</p>
                                                <p class="text-xs text-gray-600 mt-1">{!! $notification->details !!}</p>
                                                <p class="text-xs text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                                            </div>
                                            <button onclick="dismissNotification({{ $notification->id }})" class="ml-2 text-gray-400 hover:text-gray-600 transition">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-6 text-center text-gray-500">
                                        <i class="fas fa-bell-slash text-3xl mb-2 text-gray-300"></i>
                                        <p class="text-sm">No new notifications</p>
                                    </div>
                                @endforelse
                            </div>
                            <div id="viewAllSection" class="{{ $notificationCount > 0 ? '' : 'hidden' }} p-3 bg-gray-50 text-center">
                                <a href="{{ route('activities.index') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                                    View All Activity
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <span class="hidden sm:inline">{{ Auth::user()->name }} ({{ ucfirst(Auth::user()->role) }})</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="hover:text-blue-200">
                            <i class="fas fa-sign-out-alt"></i> <span class="hidden sm:inline">Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <div class="flex pt-16">
        <!-- Sidebar -->
        <aside id="sidebar" class="bg-blue-700 text-white fixed left-0 top-16 bottom-0 overflow-y-auto transition-all duration-300 z-40 sidebar-collapsed">
            <div class="p-4">
                <div class="mb-6 pb-4 border-b border-blue-600">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-user text-lg"></i>
                        </div>
                        <div class="sidebar-text overflow-hidden">
                            <p class="font-semibold whitespace-nowrap">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-blue-200 whitespace-nowrap">{{ ucfirst(Auth::user()->role) }}</p>
                        </div>
                    </div>
                </div>

                <nav>
                    <!-- Dashboard -->
                    <a href="{{ route('dashboard') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="Dashboard">
                        <i class="fas fa-home w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Dashboard</span>
                    </a>

                    <!-- Inspections Section -->
                    @if(!Auth::user()->isAdmin())
                    <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                        Inspections
                    </div>
                    
                    <a href="{{ route('inspections.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('inspections.index') && !request()->has('status') && !request()->has('assigned') ? 'active' : '' }}" title="All Inspections">
                        <i class="fas fa-clipboard-list w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">All Inspections</span>
                    </a>

                    @if(Auth::user()->isManager())
                        <a href="{{ route('inspections.create') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('inspections.create') ? 'active' : '' }}" title="Create Inspection">
                            <i class="fas fa-plus-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Create Inspection</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=draft" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request('status') == 'draft' ? 'active' : '' }}" title="Draft - Inspector working">
                            <i class="fas fa-file-alt w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Draft</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=pending" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request('status') == 'pending' ? 'active' : '' }}" title="Pending - Awaiting your decision">
                            <i class="fas fa-clock w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Pending</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=approved" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request('status') == 'approved' ? 'active' : '' }}" title="Approved - You approved">
                            <i class="fas fa-check-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Approved</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=rejected" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request('status') == 'rejected' ? 'active' : '' }}" title="Rejected - You rejected">
                            <i class="fas fa-times-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Rejected</span>
                        </a>

                        <a href="{{ route('inspectors.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('inspectors.*') ? 'active' : '' }}" title="Inspectors">
                            <i class="fas fa-user w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Inspectors</span>
                        </a>
                    @endif

                    @if(Auth::user()->isInspector())
                        <a href="{{ route('inspections.index') }}?status=draft" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request('status') == 'draft' ? 'active' : '' }}" title="Unfinished Assignments - Working on it">
                            <i class="fas fa-file-alt w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Unfinished Assignments</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=pending" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request('status') == 'pending' ? 'active' : '' }}" title="Pending - Awaiting manager decision">
                            <i class="fas fa-clock w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Pending</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=approved" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request('status') == 'approved' ? 'active' : '' }}" title="Approved - Manager approved">
                            <i class="fas fa-check-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Approved</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=rejected" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request('status') == 'rejected' ? 'active' : '' }}" title="Rejected - Needs rework">
                            <i class="fas fa-times-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Rejected</span>
                        </a>
                    @endif

                    @endif

                    @if(Auth::user()->isAdmin())
                    <!-- Admin Management -->
                    <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                        User Management
                    </div>

                    <a href="{{ route('users.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('users.*') ? 'active' : '' }}" title="Manage Users">
                        <i class="fas fa-users w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Users</span>
                    </a>
                    @endif

                    <!-- Reference Section (All Users) -->
                    <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                        Reference
                    </div>

                    <a href="{{ route('plants.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('plants.*') ? 'active' : '' }}" title="Plants">
                        <i class="fas fa-industry w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Plants</span>
                    </a>

                    <a href="{{ route('equipment.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('equipment.*') ? 'active' : '' }}" title="Equipment">
                        <i class="fas fa-cogs w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Equipment</span>
                    </a>

                    <a href="{{ route('findings.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('findings.*') ? 'active' : '' }}" title="Findings Library">
                        <i class="fas fa-exclamation-triangle w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Findings</span>
                    </a>

                    <a href="{{ route('recommendations.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('recommendations.*') ? 'active' : '' }}" title="Recommendations Library">
                        <i class="fas fa-lightbulb w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Recommendations</span>
                    </a>

                    <!-- Settings -->
                    <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                        Settings
                    </div>

                    <a href="{{ route('profile.edit') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('profile.*') ? 'active' : '' }}" title="Profile">
                        <i class="fas fa-user-cog w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Profile</span>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main id="main-content" class="flex-1 p-6 transition-all duration-300">
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Enhanced Interactive Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            
            // Start with sidebar collapsed and content expanded
            sidebar.classList.add('sidebar-collapsed');
            mainContent.classList.add('content-expanded');

            // Expand sidebar on mouse enter with delay for better UX
            let expandTimeout;
            sidebar?.addEventListener('mouseenter', function() {
                clearTimeout(expandTimeout);
                expandTimeout = setTimeout(() => {
                    sidebar.classList.remove('sidebar-collapsed');
                    mainContent.classList.remove('content-expanded');
                }, 100);
            });

            // Collapse sidebar on mouse leave
            sidebar?.addEventListener('mouseleave', function() {
                clearTimeout(expandTimeout);
                sidebar.classList.add('sidebar-collapsed');
                mainContent.classList.add('content-expanded');
            });

            // Add fade-in animation to main content
            const contentElements = document.querySelectorAll('#main-content > *');
            contentElements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
                el.classList.add('fade-in');
            });

            // Add loading state to forms
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.classList.contains('loading')) {
                        submitBtn.classList.add('loading');
                        submitBtn.disabled = true;
                    }
                });
            });

            // Add hover effect to cards
            const cards = document.querySelectorAll('.bg-white, [class*="rounded-lg shadow"]');
            cards.forEach(card => {
                if (!card.classList.contains('card-hover')) {
                    card.classList.add('card-hover');
                }
            });

            // Auto-hide success/error messages after 5 seconds (only alert divs with borders, not status badges)
            const alerts = document.querySelectorAll('.bg-green-100.border, .bg-red-100.border, .bg-yellow-100.border');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateX(100%)';
                    setTimeout(() => alert.remove(), 500);
                }, 5000);
            });

            // Add confirmation dialogs with better styling
            const deleteForms = document.querySelectorAll('form[method="POST"][onsubmit*="confirm"]');
            deleteForms.forEach(form => {
                form.removeAttribute('onsubmit');
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    if (confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                        form.submit();
                    }
                });
            });

            // Add smooth scroll behavior
            document.documentElement.style.scrollBehavior = 'smooth';

            // Add tooltips to sidebar icons when collapsed
            const sidebarLinks = sidebar?.querySelectorAll('.sidebar-link');
            sidebarLinks?.forEach(link => {
                const title = link.getAttribute('title');
                if (title) {
                    link.setAttribute('data-tooltip', title);
                }
            });

            // Add ripple effect to buttons
            document.addEventListener('click', function(e) {
                const button = e.target.closest('button, a[class*="bg-"]');
                if (button) {
                    const ripple = document.createElement('span');
                    const rect = button.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.cssText = `
                        position: absolute;
                        width: ${size}px;
                        height: ${size}px;
                        border-radius: 50%;
                        background: rgba(255, 255, 255, 0.5);
                        left: ${x}px;
                        top: ${y}px;
                        transform: scale(0);
                        animation: ripple 0.6s ease-out;
                        pointer-events: none;
                    `;
                    
                    const style = document.createElement('style');
                    if (!document.querySelector('#ripple-style')) {
                        style.id = 'ripple-style';
                        style.textContent = `
                            @keyframes ripple {
                                to {
                                    transform: scale(2);
                                    opacity: 0;
                                }
                            }
                        `;
                        document.head.appendChild(style);
                    }
                    
                    button.style.position = 'relative';
                    button.style.overflow = 'hidden';
                    button.appendChild(ripple);
                    
                    setTimeout(() => ripple.remove(), 600);
                }
            });
        });
        
        // Notification functions
        function getDismissedNotifications() {
            const dismissed = localStorage.getItem('dismissedNotifications');
            return dismissed ? JSON.parse(dismissed) : [];
        }
        
        function saveDismissedNotifications(ids) {
            localStorage.setItem('dismissedNotifications', JSON.stringify(ids));
        }
        
        function dismissNotification(id) {
            const dismissed = getDismissedNotifications();
            if (!dismissed.includes(id)) {
                dismissed.push(id);
                saveDismissedNotifications(dismissed);
            }
            
            // Remove from DOM
            const item = document.querySelector(`.notification-item[data-notification-id="${id}"]`);
            if (item) {
                item.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                item.style.opacity = '0';
                item.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    item.remove();
                    updateNotificationCount();
                    checkEmptyNotifications();
                }, 300);
            }
        }
        
        function updateNotificationCount() {
            const visibleNotifications = document.querySelectorAll('.notification-item').length;
            const badge = document.getElementById('notificationBadge');
            
            if (visibleNotifications === 0 && badge) {
                badge.style.opacity = '0';
                setTimeout(() => badge.remove(), 300);
            } else if (badge) {
                badge.textContent = visibleNotifications;
                badge.style.opacity = '1';
            }
        }
        
        function checkEmptyNotifications() {
            const list = document.getElementById('notificationList');
            const visibleNotifications = document.querySelectorAll('.notification-item').length;
            const viewAllSection = document.getElementById('viewAllSection');
            
            if (visibleNotifications === 0) {
                list.innerHTML = `
                    <div class="p-6 text-center text-gray-500">
                        <i class="fas fa-bell-slash text-3xl mb-2 text-gray-300"></i>
                        <p class="text-sm">No new notifications</p>
                    </div>
                `;
                if (viewAllSection) {
                    viewAllSection.classList.add('hidden');
                }
            }
        }
        
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        // Hide already dismissed notifications on page load
        document.addEventListener('DOMContentLoaded', function() {
            const dismissed = getDismissedNotifications();
            dismissed.forEach(id => {
                const item = document.querySelector(`.notification-item[data-notification-id="${id}"]`);
                if (item) {
                    item.remove();
                }
            });
            updateNotificationCount();
            checkEmptyNotifications();
            
            // Add transition to badge for smooth appearance
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                badge.style.transition = 'opacity 0.3s ease';
            }
        });
        
        // Notification dropdown toggle
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        // Close notification dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('notificationDropdown');
            const notificationBtn = e.target.closest('.notification-dropdown');
            
            if (!notificationBtn && dropdown && !dropdown.classList.contains('hidden')) {
                dropdown.classList.add('hidden');
            }
        });
    </script>

    <!-- jQuery (required for Select2 and other plugins) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    @stack('scripts')
</body>
</html>