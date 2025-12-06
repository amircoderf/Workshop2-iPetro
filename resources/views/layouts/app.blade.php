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
        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .sidebar-link.active {
            background-color: rgba(255, 255, 255, 0.15);
            border-left: 4px solid #fff;
        }
        #sidebar {
            width: 16rem;
        }
        #sidebar.sidebar-collapsed {
            width: 4rem !important;
        }
        #sidebar.sidebar-collapsed .sidebar-text,
        #sidebar.sidebar-collapsed .section-title {
            display: none;
        }
        #sidebar.sidebar-collapsed .sidebar-link {
            justify-content: center;
            padding-left: 1rem;
            padding-right: 1rem;
        }
        #main-content {
            margin-left: 16rem;
        }
        #main-content.content-expanded {
            margin-left: 4rem !important;
        }
        @media (max-width: 1024px) {
            #sidebar {
                width: 16rem;
            }
            #sidebar.sidebar-collapsed {
                width: 16rem !important;
            }
            #main-content {
                margin-left: 0;
            }
            #main-content.content-expanded {
                margin-left: 0 !important;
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
                    <button id="sidebar-toggle" class="lg:hidden text-white hover:text-blue-200">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <button id="sidebar-collapse" class="hidden lg:block text-white hover:text-blue-200">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <a href="{{ route('dashboard') }}" class="text-xl font-bold">
                        <i class="fas fa-clipboard-check mr-2"></i>Inspection System
                    </a>
                </div>
                <div class="flex items-center space-x-4">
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
        <aside id="sidebar" class="bg-blue-700 text-white min-h-screen fixed left-0 top-16 overflow-y-auto transition-all duration-300 transform lg:translate-x-0 -translate-x-full z-40">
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
                    <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                        Inspections
                    </div>
                    
                    <a href="{{ route('inspections.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('inspections.index') ? 'active' : '' }}" title="All Inspections">
                        <i class="fas fa-clipboard-list w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">All Inspections</span>
                    </a>

                    @if(Auth::user()->isInspector())
                        <a href="{{ route('inspections.create') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('inspections.create') ? 'active' : '' }}" title="New Inspection">
                            <i class="fas fa-plus-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">New Inspection</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=draft" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="My Drafts">
                            <i class="fas fa-edit w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">My Drafts</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=pending" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Pending Review">
                            <i class="fas fa-clock w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Pending Review</span>
                        </a>
                    @endif

                    @if(Auth::user()->isManager())
                        <a href="{{ route('inspections.index') }}?status=pending" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Pending Approval">
                            <i class="fas fa-tasks w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Pending Approval</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=rejected" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Rejected">
                            <i class="fas fa-times-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Rejected</span>
                        </a>
                    @endif

                    <a href="{{ route('inspections.index') }}?status=approved" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Approved">
                        <i class="fas fa-check-circle w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Approved</span>
                    </a>

                    <!-- Reports Section -->
                    <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                        Reports
                    </div>

                    <a href="{{ route('photo-reports.bulk-edit') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('photo-reports.bulk-edit') ? 'active' : '' }}" title="Photo Reports">
                        <i class="fas fa-images w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Photo Reports</span>
                    </a>

                    @if(Auth::user()->isManager())
                        <!-- Management Section (Manager Only) -->
                        <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                            Management
                        </div>

                        <a href="#" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Analytics">
                            <i class="fas fa-chart-bar w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Analytics</span>
                        </a>

                        <a href="#" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Plants">
                            <i class="fas fa-industry w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Plants</span>
                        </a>

                        <a href="#" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Equipment">
                            <i class="fas fa-cogs w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Equipment</span>
                        </a>

                        <a href="#" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Inspectors">
                            <i class="fas fa-users w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Inspectors</span>
                        </a>
                    @endif

                    @if(Auth::user()->isInspector())
                        <!-- Inspector Tools -->
                        <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                            Tools
                        </div>

                        <a href="#" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Photo Upload">
                            <i class="fas fa-camera w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Photo Upload</span>
                        </a>

                        <a href="#" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Finding Library">
                            <i class="fas fa-search w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Finding Library</span>
                        </a>
                    @endif

                    <!-- Settings -->
                    <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                        Settings
                    </div>

                    <a href="#" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Profile">
                        <i class="fas fa-user-cog w-6 text-center"></i>
                        <span class="ml-3 sidebar-text">Profile</span>
                    </a>

                    @if(Auth::user()->isManager())
                        <a href="#" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="System Settings">
                            <i class="fas fa-cog w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">System Settings</span>
                        </a>
                    @endif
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

    <!-- Sidebar Toggle Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('sidebar-toggle');
            const collapseBtn = document.getElementById('sidebar-collapse');
            const mainContent = document.getElementById('main-content');
            
            // Mobile toggle (show/hide sidebar)
            toggleBtn?.addEventListener('click', function() {
                sidebar.classList.toggle('-translate-x-full');
            });

            // Desktop collapse (expand/collapse sidebar)
            collapseBtn?.addEventListener('click', function() {
                sidebar.classList.toggle('sidebar-collapsed');
                mainContent.classList.toggle('content-expanded');
                
                // Save state to localStorage
                const isCollapsed = sidebar.classList.contains('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            });

            // Restore sidebar state from localStorage
            const savedState = localStorage.getItem('sidebarCollapsed');
            if (savedState === 'true' && window.innerWidth >= 1024) {
                sidebar.classList.add('sidebar-collapsed');
                mainContent.classList.add('content-expanded');
            }

            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                if (window.innerWidth < 1024) {
                    if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
                        sidebar.classList.add('-translate-x-full');
                    }
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>