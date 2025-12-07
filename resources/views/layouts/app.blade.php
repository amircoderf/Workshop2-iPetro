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
            transition: width 0.3s ease;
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
        #main-content {
            margin-left: 16rem;
            transition: margin-left 0.3s ease;
        }
        #main-content.content-expanded {
            margin-left: 4rem;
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
        <aside id="sidebar" class="bg-blue-700 text-white min-h-screen fixed left-0 top-16 overflow-y-auto transition-all duration-300 z-40 sidebar-collapsed">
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

                    @if(Auth::user()->isManager())
                        <a href="{{ route('inspections.create') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('inspections.create') ? 'active' : '' }}" title="Create Inspection">
                            <i class="fas fa-plus-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Create Inspection</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=pending" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Pending Completion">
                            <i class="fas fa-clock w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Pending Completion</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=completed" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Completed">
                            <i class="fas fa-check-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Completed</span>
                        </a>
                    @endif

                    @if(Auth::user()->isInspector())
                        <a href="{{ route('inspections.index') }}?assigned=me" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Assigned to Me">
                            <i class="fas fa-user-check w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Assigned to Me</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=in_progress" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="In Progress">
                            <i class="fas fa-tasks w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">In Progress</span>
                        </a>

                        <a href="{{ route('inspections.index') }}?status=completed" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1" title="Completed">
                            <i class="fas fa-check-circle w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Completed</span>
                        </a>
                    @endif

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

                        <a href="{{ route('plants.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('plants.*') ? 'active' : '' }}" title="Plants">
                            <i class="fas fa-industry w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Plants</span>
                        </a>

                        <a href="{{ route('equipment.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('equipment.*') ? 'active' : '' }}" title="Equipment">
                            <i class="fas fa-cogs w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Equipment</span>
                        </a>

                        <a href="{{ route('recommendations.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('recommendations.*') ? 'active' : '' }}" title="Recommendations">
                            <i class="fas fa-lightbulb w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Recommendations</span>
                        </a>
                    @endif

                    @if(Auth::user()->isInspector())
                        <!-- Inspector Tools -->
                        <div class="section-title mt-6 mb-2 px-4 text-xs font-semibold text-blue-200 uppercase tracking-wider">
                            Tools
                        </div>

                        <a href="{{ route('recommendations.index') }}" class="sidebar-link flex items-center px-4 py-3 rounded-lg mb-1 {{ request()->routeIs('recommendations.*') ? 'active' : '' }}" title="Recommendations">
                            <i class="fas fa-lightbulb w-6 text-center"></i>
                            <span class="ml-3 sidebar-text">Recommendations</span>
                        </a>
                    @endif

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

    <!-- Sidebar Hover Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            
            // Start with sidebar collapsed and content expanded
            sidebar.classList.add('sidebar-collapsed');
            mainContent.classList.add('content-expanded');

            // Expand sidebar on mouse enter
            sidebar?.addEventListener('mouseenter', function() {
                sidebar.classList.remove('sidebar-collapsed');
                mainContent.classList.remove('content-expanded');
            });

            // Collapse sidebar on mouse leave
            sidebar?.addEventListener('mouseleave', function() {
                sidebar.classList.add('sidebar-collapsed');
                mainContent.classList.add('content-expanded');
            });
        });
    </script>

    @stack('scripts')
</body>
</html>