<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>
    <meta name="description" content="DevOps Operations Dashboard - Real-time server monitoring, deployment management, and system alerts">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap4.min.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #818cf8;
            --secondary: #0ea5e9;
            --accent: #8b5cf6;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #06b6d4;
            --dark-bg: #0f172a;
            --dark-surface: #1e293b;
            --dark-card: #334155;
            --dark-text: #e2e8f0;
            --dark-border: #475569;
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-3: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-4: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --gradient-5: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --shadow-sm: 0 1px 2px rgba(0,0,0,.05);
            --shadow: 0 4px 6px -1px rgba(0,0,0,.1), 0 2px 4px -2px rgba(0,0,0,.1);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,.1), 0 4px 6px -4px rgba(0,0,0,.1);
            --shadow-xl: 0 20px 25px -5px rgba(0,0,0,.1), 0 8px 10px -6px rgba(0,0,0,.1);
        }

        * { font-family: 'Inter', sans-serif; }

        body { font-size: 0.875rem; }

        /* ── Animations ── */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 5px rgba(99, 102, 241, 0.3); }
            50% { box-shadow: 0 0 20px rgba(99, 102, 241, 0.6); }
        }
        @keyframes spin-slow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .animate-fade-in-up { animation: fadeInUp 0.5s ease-out forwards; }
        .animate-fade-in { animation: fadeIn 0.4s ease-out forwards; }
        .animate-slide-right { animation: slideInRight 0.4s ease-out forwards; }
        .animate-pulse-hover:hover { animation: pulse 0.3s ease-in-out; }
        .animate-glow { animation: glow 2s ease-in-out infinite; }

        .animate-delay-1 { animation-delay: 0.1s; opacity: 0; }
        .animate-delay-2 { animation-delay: 0.2s; opacity: 0; }
        .animate-delay-3 { animation-delay: 0.3s; opacity: 0; }
        .animate-delay-4 { animation-delay: 0.4s; opacity: 0; }

        /* ── Navbar ── */
        .main-header.navbar {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important;
            border: none;
            box-shadow: var(--shadow-lg);
            min-height: 56px;
        }
        .main-header .nav-link { color: #cbd5e1 !important; transition: all 0.3s ease; }
        .main-header .nav-link:hover { color: #fff !important; transform: translateY(-1px); }

        /* ── Sidebar ── */
        .main-sidebar {
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%) !important;
            box-shadow: var(--shadow-xl);
        }
        .main-sidebar .brand-link {
            background: rgba(99, 102, 241, 0.1) !important;
            border-bottom: 1px solid rgba(99, 102, 241, 0.2) !important;
            padding: 14px 16px;
        }
        .main-sidebar .brand-text {
            font-weight: 700;
            background: linear-gradient(135deg, #818cf8, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 1.1rem;
        }
        .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active {
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
            border-radius: 8px;
            margin: 2px 8px;
        }
        .nav-sidebar .nav-link {
            color: #94a3b8 !important;
            border-radius: 8px;
            margin: 1px 8px;
            padding: 10px 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .nav-sidebar .nav-link:hover {
            color: #fff !important;
            background: rgba(99, 102, 241, 0.15) !important;
            transform: translateX(4px);
        }
        .nav-sidebar .nav-link .nav-icon {
            font-size: 1rem;
            width: 24px;
            text-align: center;
            margin-right: 10px;
        }
        .nav-sidebar .nav-header {
            color: #475569;
            font-size: 0.7rem;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 16px 20px 6px;
        }

        /* ── Content ── */
        .content-wrapper {
            background: #f1f5f9 !important;
            min-height: calc(100vh - 56px);
        }
        .content-header h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
        }

        /* ── Cards ── */
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: var(--shadow);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }
        .card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-2px);
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid #e2e8f0;
            padding: 16px 20px;
            font-weight: 600;
        }
        .card-body { padding: 20px; }

        /* ── Stat Cards ── */
        .stat-card {
            border-radius: 16px;
            padding: 24px;
            color: #fff;
            position: relative;
            overflow: hidden;
            border: none;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transition: all 0.5s ease;
        }
        .stat-card:hover::before { transform: scale(2); }
        .stat-card .stat-icon {
            font-size: 2.5rem;
            opacity: 0.3;
            position: absolute;
            right: 20px;
            top: 20px;
        }
        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 4px;
        }
        .stat-card .stat-label {
            font-size: 0.85rem;
            opacity: 0.85;
            font-weight: 500;
        }
        .stat-card .stat-trend {
            font-size: 0.75rem;
            margin-top: 8px;
            opacity: 0.9;
        }

        /* ── Badges ── */
        .badge {
            font-weight: 500;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
        }

        /* ── Buttons ── */
        .btn {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-primary {
            background: var(--gradient-1);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
        }

        /* ── Tables ── */
        .table thead th {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: 600;
            border-top: none;
        }
        .table tbody tr { transition: all 0.2s ease; }
        .table tbody tr:hover { background: rgba(99, 102, 241, 0.04); }

        /* ── Notification Bell ── */
        .notification-badge {
            position: absolute;
            top: 3px;
            right: 3px;
            font-size: 0.6rem;
            min-width: 16px;
            height: 16px;
            line-height: 16px;
            padding: 0 4px;
            border-radius: 8px;
            background: var(--danger);
            color: #fff;
            font-weight: 600;
            animation: pulse 2s infinite;
        }

        /* ── Notification Dropdown ── */
        .notification-dropdown {
            width: 360px;
            max-height: 420px;
            overflow-y: auto;
            border: none;
            border-radius: 12px;
            box-shadow: var(--shadow-xl);
        }
        .notification-dropdown .dropdown-header {
            font-weight: 700;
            font-size: 0.9rem;
            color: #1e293b;
            padding: 12px 16px;
            border-bottom: 1px solid #e2e8f0;
        }
        .notification-item {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .notification-item:hover { background: #f8fafc; }
        .notification-item.unread { background: rgba(99, 102, 241, 0.04); border-left: 3px solid var(--primary); }
        .notification-item .notif-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .notification-item .notif-title { font-weight: 600; font-size: 0.8rem; color: #1e293b; }
        .notification-item .notif-body { font-size: 0.75rem; color: #64748b; line-height: 1.4; }
        .notification-item .notif-time { font-size: 0.65rem; color: #94a3b8; }

        /* ── Progress Bars ── */
        .progress {
            height: 6px;
            border-radius: 3px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .progress-bar {
            border-radius: 3px;
            transition: width 1s ease-in-out;
        }

        /* ── Pipeline Steps ── */
        .pipeline-step {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 8px;
            background: #f8fafc;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
        }
        .pipeline-step:hover { transform: translateX(4px); border-color: var(--primary-light); }
        .pipeline-step .step-icon { font-size: 1.2rem; margin-right: 12px; }
        .pipeline-step .step-name { font-weight: 600; font-size: 0.85rem; }
        .pipeline-step .step-time { font-size: 0.75rem; color: #94a3b8; margin-left: auto; }

        /* ── Server Status Dot ── */
        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .status-dot.online { background: var(--success); box-shadow: 0 0 6px rgba(16, 185, 129, 0.5); }
        .status-dot.offline { background: var(--danger); }
        .status-dot.maintenance { background: var(--warning); }
        .status-dot.degraded { background: var(--info); animation: pulse 2s infinite; }

        /* ── Dark Theme ── */
        [data-theme="dark"] .content-wrapper { background: var(--dark-bg) !important; }
        [data-theme="dark"] .card { background: var(--dark-surface); box-shadow: 0 4px 6px rgba(0,0,0,.3); }
        [data-theme="dark"] .card-header { border-bottom-color: var(--dark-border); color: var(--dark-text); }
        [data-theme="dark"] .card-body { color: var(--dark-text); }
        [data-theme="dark"] .table { color: var(--dark-text); }
        [data-theme="dark"] .table thead th { color: #94a3b8; }
        [data-theme="dark"] .table tbody tr:hover { background: rgba(99, 102, 241, 0.08); }
        [data-theme="dark"] .content-header h1 { color: var(--dark-text); }
        [data-theme="dark"] .breadcrumb-item, [data-theme="dark"] .breadcrumb-item a { color: #94a3b8; }
        [data-theme="dark"] .form-control { background: var(--dark-card); border-color: var(--dark-border); color: var(--dark-text); }
        [data-theme="dark"] .pipeline-step { background: var(--dark-card); border-color: var(--dark-border); }
        [data-theme="dark"] .modal-content { background: var(--dark-surface); color: var(--dark-text); }
        [data-theme="dark"] .modal-header { border-bottom-color: var(--dark-border); }
        [data-theme="dark"] .page-link { background: var(--dark-card); border-color: var(--dark-border); color: var(--dark-text); }

        /* ── Theme Toggle ── */
        .theme-toggle {
            cursor: pointer;
            padding: 6px 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .theme-toggle:hover { background: rgba(255,255,255,0.1); }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #64748b; }

        /* ── Responsive ── */
        @media (max-width: 768px) {
            .stat-card .stat-value { font-size: 1.5rem; }
            .notification-dropdown { width: 300px; }
        }

        /* ── Misc ── */
        .text-gradient {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .border-left-primary { border-left: 4px solid var(--primary) !important; }
        .border-left-success { border-left: 4px solid var(--success) !important; }
        .border-left-warning { border-left: 4px solid var(--warning) !important; }
        .border-left-danger { border-left: 4px solid var(--danger) !important; }
        .border-left-info { border-left: 4px solid var(--info) !important; }

        .main-footer {
            background: #1e293b;
            color: #94a3b8;
            border: none;
            padding: 16px;
        }
        .main-footer a { color: var(--primary-light); }
    </style>
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-dark">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="{{ route('dashboard') }}" class="nav-link">
                    <i class="fas fa-home mr-1"></i> Dashboard
                </a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <!-- Theme Toggle -->
            <li class="nav-item">
                <a class="nav-link theme-toggle" href="#" onclick="toggleTheme()" title="Toggle Dark/Light Mode">
                    <i class="fas fa-moon" id="themeIcon"></i>
                </a>
            </li>

            <!-- Notifications -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#" style="position: relative;">
                    <i class="fas fa-bell fa-lg"></i>
                    <span class="notification-badge" id="notifCount" style="display: none;">0</span>
                </a>
                <div class="dropdown-menu dropdown-menu-right notification-dropdown" id="notifDropdown">
                    <div class="dropdown-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-bell mr-1"></i> Notifications</span>
                        <a href="#" onclick="markAllRead()" class="text-primary" style="font-size: 0.75rem;">Mark all read</a>
                    </div>
                    <div id="notifList">
                        <div class="text-center py-3 text-muted">
                            <i class="fas fa-spinner fa-spin"></i> Loading...
                        </div>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="dropdown-item text-center text-primary" style="font-size: 0.8rem; font-weight: 600; border-top: 1px solid #e2e8f0; padding: 10px;">
                        View All Notifications
                    </a>
                </div>
            </li>

            <!-- User Menu -->
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#">
                    <i class="fas fa-user-circle fa-lg mr-1"></i>
                    <span class="d-none d-md-inline">{{ Auth::user()->name }}</span>
                </a>
                <div class="dropdown-menu dropdown-menu-right" style="border-radius: 10px; box-shadow: var(--shadow-lg);">
                    <div class="dropdown-item-text" style="padding: 10px 16px; border-bottom: 1px solid #e2e8f0;">
                        <strong>{{ Auth::user()->name }}</strong><br>
                        <small class="text-muted">{{ Auth::user()->email }}</small><br>
                        <span class="badge badge-primary mt-1">{{ Auth::user()->roles->first()->name ?? 'User' }}</span>
                    </div>
                    <a class="dropdown-item" href="{{ route('dashboard') }}"><i class="fas fa-tachometer-alt mr-2"></i> Dashboard</a>
                    <a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="fas fa-bell mr-2"></i> Notifications</a>
                    <div class="dropdown-divider"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                        </button>
                    </form>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar -->
    <aside class="main-sidebar elevation-4">
        <!-- Brand Logo -->
        <a href="{{ route('dashboard') }}" class="brand-link text-center">
            <i class="fas fa-rocket mr-2" style="color: #818cf8; font-size: 1.3rem;"></i>
            <span class="brand-text">DevOps Hub</span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar user panel -->
            <div class="user-panel mt-3 pb-3 mb-3 d-flex" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div class="image">
                    <div style="width: 34px; height: 34px; border-radius: 10px; background: var(--gradient-1); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-user" style="color: #fff; font-size: 0.85rem;"></i>
                    </div>
                </div>
                <div class="info">
                    <a href="#" class="d-block" style="color: #e2e8f0; font-weight: 600; font-size: 0.85rem;">
                        {{ Auth::user()->name }}
                    </a>
                    <small style="color: #94a3b8;">{{ Auth::user()->roles->first()->name ?? 'User' }}</small>
                </div>
            </div>

            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu">
                    <li class="nav-header">MAIN</li>
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-header">INFRASTRUCTURE</li>
                    <li class="nav-item">
                        <a href="{{ route('servers.index') }}" class="nav-link {{ request()->routeIs('servers.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-server"></i>
                            <p>Servers</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('deployments.index') }}" class="nav-link {{ request()->routeIs('deployments.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-rocket"></i>
                            <p>Deployments</p>
                        </a>
                    </li>

                    <li class="nav-header">MONITORING</li>
                    <li class="nav-item">
                        <a href="{{ route('logs.index') }}" class="nav-link {{ request()->routeIs('logs.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-alt"></i>
                            <p>System Logs</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('alerts.index') }}" class="nav-link {{ request()->routeIs('alerts.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-exclamation-triangle"></i>
                            <p>Alerts
                                @php $activeAlertCount = \App\Models\Alert::where('status', 'active')->count(); @endphp
                                @if($activeAlertCount > 0)
                                    <span class="badge badge-danger right">{{ $activeAlertCount }}</span>
                                @endif
                            </p>
                        </a>
                    </li>

                    <li class="nav-header">NOTIFICATIONS</li>
                    <li class="nav-item">
                        <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-bell"></i>
                            <p>Notifications</p>
                        </a>
                    </li>

                    @if(Auth::user()->hasRole('Admin'))
                    <li class="nav-header">ADMIN</li>
                    <li class="nav-item">
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users-cog"></i>
                            <p>User Management</p>
                        </a>
                    </li>
                    @endif
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>@yield('page-title', 'Dashboard')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            @yield('breadcrumb')
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <!-- Flash Messages -->
                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show animate-fade-in" role="alert" style="border-radius: 10px; border: none; box-shadow: var(--shadow);">
                    <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                @endif
                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show animate-fade-in" role="alert" style="border-radius: 10px; border: none; box-shadow: var(--shadow);">
                    <i class="fas fa-exclamation-circle mr-2"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                @endif
                @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show animate-fade-in" role="alert" style="border-radius: 10px; border: none; box-shadow: var(--shadow);">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                @endif

                @yield('content')
            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="float-right d-none d-sm-block">
            <span style="color: #475569;">Powered by</span>
            <strong style="color: #818cf8;">Laravel {{ app()->version() }}</strong>
        </div>
        <strong>&copy; {{ date('Y') }} <a href="{{ route('dashboard') }}" style="color: #818cf8;">DevOps Hub</a>.</strong>
        All rights reserved.
    </footer>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
    // CSRF Token setup
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    // ── Theme Toggle ──
    function toggleTheme() {
        const html = document.documentElement;
        const current = html.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        document.getElementById('themeIcon').className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }

    // Restore theme
    (function() {
        const saved = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', saved);
        const icon = document.getElementById('themeIcon');
        if (icon) icon.className = saved === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    })();

    // ── Notification Polling ──
    function loadNotifications() {
        $.get('{{ route("notifications.unread") }}', function(data) {
            const badge = $('#notifCount');
            if (data.count > 0) {
                badge.text(data.count > 99 ? '99+' : data.count).show();
            } else {
                badge.hide();
            }

            let html = '';
            if (data.notifications.length === 0) {
                html = '<div class="text-center py-3 text-muted"><i class="fas fa-check-circle mr-1"></i> All caught up!</div>';
            } else {
                data.notifications.forEach(function(n) {
                    const iconBg = n.type === 'alert' ? '#fee2e2' : n.type === 'warning' ? '#fef3c7' : n.type === 'success' ? '#d1fae5' : '#dbeafe';
                    const iconColor = n.type === 'alert' ? '#ef4444' : n.type === 'warning' ? '#f59e0b' : n.type === 'success' ? '#10b981' : '#3b82f6';
                    const icon = n.icon || 'fas fa-bell';
                    const timeAgo = timeSince(new Date(n.created_at));

                    html += `<div class="notification-item unread" onclick="markRead(${n.id})">
                        <div class="d-flex align-items-start">
                            <div class="notif-icon mr-3" style="background: ${iconBg}; color: ${iconColor};">
                                <i class="${icon}"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="notif-title">${n.title}</div>
                                <div class="notif-body mt-1">${n.body}</div>
                                <div class="notif-time mt-1"><i class="far fa-clock mr-1"></i>${timeAgo}</div>
                            </div>
                        </div>
                    </div>`;
                });
            }
            $('#notifList').html(html);
        }).fail(function() {
            // Silently fail for notification loading
        });
    }

    function markRead(id) {
        $.ajax({
            url: '/notifications/' + id + '/read',
            method: 'PUT',
            success: function() { loadNotifications(); }
        });
    }

    function markAllRead() {
        $.ajax({
            url: '{{ route("notifications.readAll") }}',
            method: 'PUT',
            success: function() { loadNotifications(); }
        });
    }

    function timeSince(date) {
        const seconds = Math.floor((new Date() - date) / 1000);
        if (seconds < 60) return 'Just now';
        const intervals = [
            { label: 'year', seconds: 31536000 },
            { label: 'month', seconds: 2592000 },
            { label: 'day', seconds: 86400 },
            { label: 'hour', seconds: 3600 },
            { label: 'minute', seconds: 60 }
        ];
        for (const interval of intervals) {
            const count = Math.floor(seconds / interval.seconds);
            if (count > 0) return count + ' ' + interval.label + (count > 1 ? 's' : '') + ' ago';
        }
        return 'Just now';
    }

    // Load notifications on page load and every 30 seconds
    $(document).ready(function() {
        loadNotifications();
        setInterval(loadNotifications, 30000);

        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            $('.alert-dismissible').fadeOut(500);
        }, 5000);
    });
</script>

@stack('scripts')
</body>
</html>
