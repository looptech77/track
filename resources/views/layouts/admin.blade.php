<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'trackPOS') }} - @yield('title', 'Dashboard')</title>
    
    <!-- PWA Meta Tags -->
    <meta name="theme-color" content="#007bff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="TrackPOS">
    <meta name="description" content="Comprehensive Point of Sale system with inventory management, sales tracking, and customer loyalty programs">
    
    <!-- PWA Icons -->
    <link rel="icon" type="image/svg+xml" href="/images/icon.svg">
    <link rel="apple-touch-icon" href="/images/icon-192x192.png">
    <link rel="mask-icon" href="/images/icon.svg" color="#007bff">
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="/manifest.json">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            /* Exact Velok Colors from Reference Image */
            --bs-primary: #00D084;
            --bs-primary-rgb: 0, 208, 132;
            --bs-secondary: #6c757d;
            --bs-success: #00D084;
            --bs-info: #00D084;
            --bs-warning: #00D084;
            --bs-danger: #dc3545;
            --bs-light: #f8f9fa;
            --bs-dark: #343a40;
            
            /* Exact Velok Theme Colors from Image */
            --velok-primary: #00D084;
            --velok-green: #00D084;
            --velok-gray: #8B9CB5;
            --velok-light-gray: #F8FAFB;
            --velok-dark-gray: #6C7B8A;
            --velok-white: #FFFFFF;
            --velok-card-shadow: rgba(0, 0, 0, 0.04);
            
            /* Custom variables matching Velok design */
            --sidebar-width: 280px;
            --sidebar-collapsed-width: 80px;
            --topbar-height: 70px;
            --bg-body: #F8FAFB;
            --bg-sidebar: #FFFFFF;
            --bg-topbar: #FFFFFF;
            --text-primary: #374151;
            --text-secondary: #6B7280;
            --text-muted: #94a3b8;
            --border-color: #e2e8f0;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }
        
        [data-theme="dark"] {
            --bg-body: #0f172a;
            --bg-sidebar: #1e293b;
            --bg-topbar: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #64748b;
            --border-color: #334155;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
        }
        
        .sidebar-header {
            padding: 1.5rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .sidebar-header .logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--bs-primary), #8b5cf6);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
            font-weight: 600;
            flex-shrink: 0;
        }
        
        .sidebar-header .brand-text {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            transition: opacity 0.3s ease;
        }
        
        .sidebar.collapsed .brand-text {
            opacity: 0;
            width: 0;
            overflow: hidden;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .nav-section {
            margin-bottom: 2rem;
        }
        
        .nav-section-title {
            padding: 0 1.25rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            transition: opacity 0.3s ease;
        }
        
        .sidebar.collapsed .nav-section-title {
            opacity: 0;
        }
        
        .nav-item {
            margin: 0.25rem 0.75rem;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.2s ease;
            position: relative;
            gap: 0.75rem;
        }
        
        .nav-link:hover {
            background: rgba(99, 102, 241, 0.1);
            color: var(--bs-primary);
            transform: translateX(2px);
        }
        
        .nav-link.active {
            background: var(--bs-primary);
            color: white;
            box-shadow: var(--shadow);
        }
        
        .nav-link .nav-icon {
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1.1rem;
        }
        
        .nav-link .nav-text {
            flex: 1;
            transition: opacity 0.3s ease;
        }
        
        .sidebar.collapsed .nav-text {
            opacity: 0;
            width: 0;
            overflow: hidden;
        }
        
        .nav-link .nav-badge {
            background: var(--bs-danger);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 50px;
            min-width: 18px;
            text-align: center;
            transition: opacity 0.3s ease;
        }
        
        .sidebar.collapsed .nav-badge {
            opacity: 0;
        }
        
        /* Dropdown Navigation */
        .nav-dropdown {
            position: relative;
        }
        
        .nav-dropdown-toggle {
            position: relative;
        }
        
        .nav-dropdown-toggle .dropdown-arrow {
            margin-left: auto;
            transition: transform 0.2s ease;
            font-size: 0.8rem;
        }
        
        .nav-dropdown-toggle[aria-expanded="true"] .dropdown-arrow {
            transform: rotate(180deg);
        }
        
        .nav-submenu {
            padding-left: 1rem;
            margin-top: 0.25rem;
        }
        
        .nav-sublink {
            display: flex;
            align-items: center;
            padding: 0.5rem 1rem;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.2s ease;
            gap: 0.5rem;
            font-size: 0.9rem;
            margin: 0.125rem 0;
        }
        
        .nav-sublink:hover {
            background: rgba(99, 102, 241, 0.05);
            color: var(--bs-primary);
            transform: translateX(2px);
        }
        
        .nav-sublink.active {
            background: rgba(99, 102, 241, 0.1);
            color: var(--bs-primary);
            font-weight: 500;
        }
        
        .nav-sublink .nav-icon {
            width: 16px;
            height: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.9rem;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }
        
        .sidebar.collapsed + .main-content {
            margin-left: var(--sidebar-collapsed-width);
        }
        
        /* Topbar */
        .topbar {
            height: var(--topbar-height);
            background: var(--bg-topbar);
            border-bottom: 1px solid var(--border-color);
            padding: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 999;
        }
        
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .sidebar-toggle {
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 1.25rem;
            padding: 0.5rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .sidebar-toggle:hover {
            background: rgba(99, 102, 241, 0.1);
            color: var(--bs-primary);
        }
        
        .breadcrumb-nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .breadcrumb-nav .breadcrumb-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .breadcrumb-nav .breadcrumb-item:not(:last-child)::after {
            content: '/';
            margin-left: 0.5rem;
            color: var(--text-muted);
        }
        
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .theme-toggle {
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 1.1rem;
            padding: 0.5rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .theme-toggle:hover {
            background: rgba(99, 102, 241, 0.1);
            color: var(--bs-primary);
        }
        
        .user-dropdown .dropdown-toggle {
            background: none;
            border: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem;
            border-radius: 10px;
            transition: all 0.2s ease;
        }
        
        .user-dropdown .dropdown-toggle:hover {
            background: rgba(99, 102, 241, 0.1);
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--bs-primary), #8b5cf6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .user-info {
            text-align: left;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.875rem;
            line-height: 1.2;
        }
        
        .user-role {
            font-size: 0.75rem;
            color: var(--text-muted);
            line-height: 1.2;
        }
        
        /* Content Area */
        .content-area {
            padding: 1.5rem;
        }
        
        /* Cards */
        .card {
            background: var(--bg-topbar);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }
        
        .card:hover {
            box-shadow: var(--shadow);
        }
        
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* Stats Cards */
        .stats-card {
            background: var(--bg-topbar);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--accent-color, var(--bs-primary));
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .stats-card.primary::before { background: var(--bs-primary); }
        .stats-card.success::before { background: var(--bs-success); }
        .stats-card.info::before { background: var(--bs-info); }
        .stats-card.warning::before { background: var(--bs-warning); }
        .stats-card.danger::before { background: var(--bs-danger); }
        
        .stats-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .stats-icon.primary { background: rgba(99, 102, 241, 0.1); color: var(--bs-primary); }
        .stats-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--bs-success); }
        .stats-icon.info { background: rgba(6, 182, 212, 0.1); color: var(--bs-info); }
        .stats-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--bs-warning); }
        .stats-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--bs-danger); }
        
        .stats-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-weight: 500;
        }
        
        /* Exact Velok Metric Cards */
        .velok-metric-card {
            background: var(--velok-white);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
            height: 160px;
        }
        
        .velok-metric-card:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
        }
        
        .velok-metric-label {
            font-size: 14px;
            color: var(--velok-dark-gray);
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .velok-metric-value {
            font-size: 28px;
            font-weight: 700;
            color: #2C3E50;
            line-height: 1.1;
        }
        
        .velok-metric-value.velok-green {
            color: var(--velok-green);
        }
        
        .velok-metric-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }
        
        .velok-metric-icon.velok-green-bg {
            background: var(--velok-green);
        }
        
        .velok-chart-area {
            margin-top: 16px;
            height: 60px;
            position: relative;
        }
        
        /* Velok Color Classes */
        .velok-green {
            color: var(--velok-green) !important;
        }
        
        .velok-green-bg {
            background-color: var(--velok-green) !important;
        }
        
        /* Buttons */
        .btn {
            border-radius: 8px;
            font-weight: 500;
            padding: 0.625rem 1.25rem;
            transition: all 0.2s ease;
            border: none;
        }
        
        .btn-primary {
            background: var(--velok-green);
            color: white;
            border: none;
        }
        
        .btn-primary:hover {
            background: #00B56F;
            transform: translateY(-1px);
            box-shadow: var(--shadow);
        }
        
        /* Tables */
        .table {
            color: var(--text-primary);
        }
        
        .table th {
            border-top: none;
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.875rem;
            padding: 1rem 0.75rem;
        }
        
        .table td {
            border-top: 1px solid var(--border-color);
            padding: 1rem 0.75rem;
            vertical-align: middle;
        }
        
        /* Alerts */
        .alert {
            border: none;
            border-radius: 10px;
            padding: 1rem 1.25rem;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--bs-success);
        }
        
        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--bs-danger);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar.collapsed + .main-content {
                margin-left: 0;
            }
        }
        
        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 3px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--text-muted);
        }
        
        /* Dashboard Specific Styles */
        .dashboard-header {
            margin-bottom: 2rem;
        }
        
        .dashboard-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }
        
        .dashboard-subtitle {
            color: var(--text-muted);
            margin-bottom: 0;
            font-size: 1rem;
        }
        
        .dashboard-date {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        /* Metrics Section */
        .metrics-section {
            margin-bottom: 3rem;
        }
        
        .metric-card {
            background: var(--velok-white);
            border: none;
            border-radius: 12px;
            padding: 1.5rem;
            height: 100%;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 1px 3px 0 var(--velok-card-shadow);
        }
        
        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px 0 rgba(0, 0, 0, 0.08);
        }
        
        .metric-card-primary {
            /* No border - clean Velok style */
        }
        
        .metric-card-success {
            /* No border - clean Velok style */
        }
        
        .metric-card-info {
            /* No border - clean Velok style */
        }
        
        .metric-card-warning {
            /* No border - clean Velok style */
        }
        
        .metric-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .metric-info {
            flex: 1;
        }
        
        .metric-label {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .metric-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        
        .metric-change {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .metric-change.positive {
            color: #10b981;
        }
        
        .metric-change.negative {
            color: #ef4444;
        }
        
        .metric-change.neutral {
            color: var(--text-muted);
        }
        
        .metric-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background: rgba(0, 208, 132, 0.1);
            color: var(--velok-green);
        }
        
        .metric-chart {
            margin-top: 1rem;
            height: 60px;
        }
        
        /* Dashboard Content */
        .dashboard-content {
            margin-bottom: 3rem;
        }
        
        .dashboard-card {
            background: var(--velok-white);
            border: none;
            border-radius: 12px;
            box-shadow: 0 1px 3px 0 var(--velok-card-shadow);
            transition: all 0.2s ease;
            height: 100%;
        }
        
        .dashboard-card:hover {
            box-shadow: 0 4px 12px 0 rgba(0, 0, 0, 0.08);
        }
        
        .dashboard-card .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 1.5rem;
            border-radius: 16px 16px 0 0;
        }
        
        .dashboard-card .card-body {
            padding: 1.5rem;
        }
        
        .card-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }
        
        .card-actions .badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
        }
        
        .chart-container {
            position: relative;
            height: 320px;
        }
        
        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid var(--border-color);
            background: var(--bg-body);
            min-height: 100px;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
            text-decoration: none;
        }
        
        .quick-action-btn.primary {
            background: linear-gradient(135deg, var(--velok-green), #00B574);
            color: white;
            border: none;
        }
        
        .quick-action-btn.success {
            background: linear-gradient(135deg, var(--velok-green), #00B574);
            color: white;
            border: none;
        }
        
        .quick-action-btn.info {
            background: linear-gradient(135deg, var(--velok-green), #00B574);
            color: white;
            border: none;
        }
        
        .quick-action-btn.warning {
            background: linear-gradient(135deg, var(--velok-green), #00B574);
            color: white;
            border: none;
        }
        
        .action-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            background: rgba(255, 255, 255, 0.2);
        }
        
        .action-text {
            font-size: 0.875rem;
            font-weight: 600;
            text-align: center;
        }
        
        /* Data Section */
        .data-section {
            margin-bottom: 2rem;
        }
        
        .sales-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .sales-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .sales-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .sales-table tr:hover {
            background: var(--bg-body);
        }
        
        .sale-badge {
            background: var(--velok-green);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .customer-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .customer-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
            color: #374151;
        }
        
        .customer-name {
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .sale-amount {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .sale-date {
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .cashier-name {
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        /* Products List */
        .products-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .product-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-radius: 12px;
            background: var(--bg-body);
            transition: all 0.2s ease;
        }
        
        .product-item:hover {
            background: var(--border-color);
        }
        
        .product-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: rgba(0, 208, 132, 0.1);
            color: var(--velok-green);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        
        .product-info {
            flex: 1;
        }
        
        .product-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }
        
        .product-category {
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .product-stats {
            text-align: right;
        }
        
        .product-sold {
            font-weight: 600;
            color: var(--velok-green);
            font-size: 1.125rem;
        }
        
        .product-label {
            color: var(--text-muted);
            font-size: 0.75rem;
        }
        
        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        
        .empty-content {
            color: var(--text-muted);
        }
        
        .empty-content i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }
        
        .empty-content p {
            margin: 0;
            font-size: 0.875rem;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .quick-actions-grid {
                grid-template-columns: 1fr;
            }
            
            .metric-value {
                font-size: 1.5rem;
            }
            
            .dashboard-title {
                font-size: 1.5rem;
            }
        }
    </style>
    
    {{-- @vite(['resources/sass/app.scss', 'resources/js/app.js']) --}}
    @stack('styles')
</head>
<body>
    <div id="app">
        @auth
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="bi bi-shop"></i>
                </div>
                <div class="brand-text">trackPOS</div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <div class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-speedometer2"></i></div>
                            <div class="nav-text">Dashboard</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('pos.index') }}" class="nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-calculator"></i></div>
                            <div class="nav-text">Point of Sale</div>
                        </a>
                    </div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Inventory</div>
                    <div class="nav-item">
                        <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-box-seam"></i></div>
                            <div class="nav-text">Products</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-tags"></i></div>
                            <div class="nav-text">Categories</div>
                        </a>
                    </div>
                    @if(auth()->user()->isAdmin() || auth()->user()->isManager())
                    <div class="nav-item">
                        <a href="{{ route('inventory.automation.index') }}" class="nav-link {{ request()->routeIs('inventory.automation.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-robot"></i></div>
                            <div class="nav-text">Automation</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('stock.transfers.index') }}" class="nav-link {{ request()->routeIs('stock.transfers.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-arrow-left-right"></i></div>
                            <div class="nav-text">Stock Transfers</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('stock.adjustments.index') }}" class="nav-link {{ request()->routeIs('stock.adjustments.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-sliders"></i></div>
                            <div class="nav-text">Stock Adjustments</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('locations.index') }}" class="nav-link {{ request()->routeIs('locations.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-geo-alt"></i></div>
                            <div class="nav-text">Locations</div>
                        </a>
                    </div>
                    @endif
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Sales & Customers</div>
                    <div class="nav-item">
                        <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-people"></i></div>
                            <div class="nav-text">Customers</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('sales.index') }}" class="nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-receipt"></i></div>
                            <div class="nav-text">Sales History</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('loyalty.index') }}" class="nav-link {{ request()->routeIs('loyalty.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-star-fill"></i></div>
                            <div class="nav-text">Loyalty Program</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('payments.index') }}" class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-credit-card"></i></div>
                            <div class="nav-text">Payments</div>
                        </a>
                    </div>
                </div>
                
                @if(auth()->user()->isAdmin() || auth()->user()->isManager())
                <div class="nav-section">
                    <div class="nav-section-title">Reports</div>
                    <div class="nav-item nav-dropdown">
                        <a href="#" class="nav-link nav-dropdown-toggle {{ request()->routeIs('report.*') ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#reportsDropdown" aria-expanded="{{ request()->routeIs('report.*') ? 'true' : 'false' }}">
                            <div class="nav-icon"><i class="bi bi-graph-up"></i></div>
                            <div class="nav-text">Reports</div>
                            <i class="bi bi-chevron-down dropdown-arrow"></i>
                        </a>
                        <div class="collapse {{ request()->routeIs('report.*') ? 'show' : '' }}" id="reportsDropdown">
                            <div class="nav-submenu">
                                <a href="{{ route('report.sales') }}" class="nav-sublink {{ request()->routeIs('report.sales') ? 'active' : '' }}">
                                    <div class="nav-icon"><i class="bi bi-graph-up"></i></div>
                                    <div class="nav-text">Sales Report</div>
                                </a>
                                <a href="{{ route('report.stock.alerts') }}" class="nav-sublink {{ request()->routeIs('report.stock.alerts') ? 'active' : '' }}">
                                    <div class="nav-icon"><i class="bi bi-exclamation-triangle"></i></div>
                                    <div class="nav-text">Stock Alerts</div>
                                    @if(isset($low_stock_count) && $low_stock_count > 0)
                                    <div class="nav-badge">{{ $low_stock_count }}</div>
                                    @endif
                                </a>
                                <a href="{{ route('report.stockins') }}" class="nav-sublink {{ request()->routeIs('report.stockins') ? 'active' : '' }}">
                                    <div class="nav-icon"><i class="bi bi-box-arrow-in-down"></i></div>
                                    <div class="nav-text">Stock In Report</div>
                                </a>
                                <a href="{{ route('report.associates.customers') }}" class="nav-sublink {{ request()->routeIs('report.associates.customers') ? 'active' : '' }}">
                                    <div class="nav-icon"><i class="bi bi-person-lines-fill"></i></div>
                                    <div class="nav-text">Customer Report</div>
                                </a>
                                <a href="{{ route('report.associates.suppliers') }}" class="nav-sublink {{ request()->routeIs('report.associates.suppliers') ? 'active' : '' }}">
                                    <div class="nav-icon"><i class="bi bi-truck"></i></div>
                                    <div class="nav-text">Supplier Report</div>
                                </a>
                                <a href="{{ route('report.stock.location') }}" class="nav-sublink {{ request()->routeIs('report.stock.location') ? 'active' : '' }}">
                                    <div class="nav-icon"><i class="bi bi-pin-map"></i></div>
                                    <div class="nav-text">Stock Location</div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
                
                @if(auth()->user()->isAdmin() || auth()->user()->isManager())
                <div class="nav-section">
                    <div class="nav-section-title">Management</div>
                    <div class="nav-item nav-dropdown">
                        <a href="#" class="nav-link nav-dropdown-toggle {{ request()->routeIs('settings.*') ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#settingsDropdown" aria-expanded="{{ request()->routeIs('settings.*') ? 'true' : 'false' }}">
                            <div class="nav-icon"><i class="bi bi-gear"></i></div>
                            <div class="nav-text">Settings</div>
                            <i class="bi bi-chevron-down dropdown-arrow"></i>
                        </a>
                        <div class="collapse {{ request()->routeIs('settings.*') ? 'show' : '' }}" id="settingsDropdown">
                            <div class="nav-submenu">
                                <a href="{{ route('settings.index') }}#company" class="nav-sublink">
                                    <div class="nav-icon"><i class="bi bi-building"></i></div>
                                    <div class="nav-text">Company</div>
                                </a>
                                <a href="{{ route('settings.index') }}#general" class="nav-sublink">
                                    <div class="nav-icon"><i class="bi bi-sliders"></i></div>
                                    <div class="nav-text">General</div>
                                </a>
                                <a href="{{ route('settings.index') }}#receipt" class="nav-sublink">
                                    <div class="nav-icon"><i class="bi bi-receipt"></i></div>
                                    <div class="nav-text">Receipt</div>
                                </a>
                                <a href="{{ route('settings.index') }}#payment" class="nav-sublink">
                                    <div class="nav-icon"><i class="bi bi-credit-card"></i></div>
                                    <div class="nav-text">Payment</div>
                                </a>
                                <a href="{{ route('settings.index') }}#inventory" class="nav-sublink">
                                    <div class="nav-icon"><i class="bi bi-boxes"></i></div>
                                    <div class="nav-text">Inventory</div>
                                </a>
                            </div>
                        </div>
                    </div>
                    @if(auth()->user()->isAdmin())
                    <div class="nav-item">
                        <a href="{{ route('stores.index') }}" class="nav-link {{ request()->routeIs('stores.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-shop"></i></div>
                            <div class="nav-text">Stores</div>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <div class="nav-icon"><i class="bi bi-person-gear"></i></div>
                            <div class="nav-text">Users</div>
                        </a>
                    </div>
                    @endif
                </div>
                @endif
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="bi bi-list"></i>
                    </button>
                    <div class="breadcrumb-nav">
                        <div class="breadcrumb-item">
                            <i class="bi bi-house"></i>
                            <span>@yield('breadcrumb', 'Dashboard')</span>
                        </div>
                    </div>
                </div>
                
                <div class="topbar-right">
                    <!-- Store Selector -->
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" id="storeSelector">
                            <i class="bi bi-shop me-1"></i>
                            <span id="currentStoreName">Loading...</span>
                        </button>
                        <ul class="dropdown-menu" id="storeDropdown">
                            <li><h6 class="dropdown-header">Select Store</h6></li>
                            <li><hr class="dropdown-divider"></li>
                            <!-- Stores will be loaded here -->
                        </ul>
                    </div>
                    
                    <!-- Theme Toggle -->
                    <button class="theme-toggle" id="themeToggle">
                        <i class="bi bi-sun-fill" id="themeIcon"></i>
                    </button>
                    
                    <!-- User Dropdown -->
                    <div class="dropdown user-dropdown">
                        <button class="dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <div class="user-avatar">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </div>
                            <div class="user-info d-none d-md-block">
                                <div class="user-name">{{ Auth::user()->name }}</div>
                                <div class="user-role">{{ ucfirst(Auth::user()->role) }}</div>
                            </div>
                            <i class="bi bi-chevron-down ms-1"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('profile.edit') }}">
                                <i class="bi bi-person me-2"></i>Profile
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="{{ route('logout') }}"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Content Area -->
            <div class="content-area">
                <!-- Alerts -->
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                
                @yield('content')
            </div>
        </div>
        @else
        <!-- Guest Layout -->
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand fw-bold" href="{{ url('/') }}">
                    <i class="bi bi-shop me-2"></i>trackPOS
                </a>
                <div class="navbar-nav ms-auto">
                    @if (Route::has('login'))
                        <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                    @endif
                </div>
            </div>
        </nav>
        
        <main class="py-4">
            @yield('content')
        </main>
        @endauth
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    @auth
    <script>
        // Sidebar Toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('collapsed');
            
            // Save state to localStorage
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
        
        // Restore sidebar state
        document.addEventListener('DOMContentLoaded', function() {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                document.getElementById('sidebar').classList.add('collapsed');
            }
        });
        
        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const html = document.documentElement;
        
        // Load saved theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        html.setAttribute('data-theme', savedTheme);
        updateThemeIcon(savedTheme);
        
        themeToggle.addEventListener('click', function() {
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });
        
        function updateThemeIcon(theme) {
            themeIcon.className = theme === 'light' ? 'bi bi-moon-fill' : 'bi bi-sun-fill';
        }
        
        // Mobile Sidebar Toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }
        
        // Close mobile sidebar when clicking outside
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target) && 
                sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        });
        
        // Store Selector functionality
        $(document).ready(function() {
            loadStores();
        });

        function loadStores() {
            $.get('/test-stores', function(data) {
                const dropdown = $('#storeDropdown');
                const currentStoreName = $('#currentStoreName');
                
                // Clear existing items except header
                dropdown.find('li:not(:first-child):not(:nth-child(2))').remove();
                
                if (data.stores && data.stores.length > 0) {
                    data.stores.forEach(function(store) {
                        const isActive = store.id === data.current_store_id;
                        const item = $(`
                            <li>
                                <a class="dropdown-item ${isActive ? 'active' : ''}" href="#" data-store-id="${store.id}">
                                    <i class="bi bi-shop me-2"></i>${store.name}
                                    ${store.is_default ? '<span class="badge bg-primary ms-1">Default</span>' : ''}
                                    ${isActive ? '<i class="bi bi-check-circle ms-2"></i>' : ''}
                                </a>
                            </li>
                        `);
                        dropdown.append(item);
                        
                        if (isActive) {
                            currentStoreName.text(store.name);
                        }
                    });
                    
                    // Add click handlers
                    dropdown.find('a[data-store-id]').click(function(e) {
                        e.preventDefault();
                        const storeId = $(this).data('store-id');
                        switchStore(storeId);
                    });
                } else {
                    dropdown.append('<li><span class="dropdown-item text-muted">No stores available</span></li>');
                    currentStoreName.text('No Store');
                }
            }).fail(function() {
                $('#currentStoreName').text('Error Loading');
            });
        }

        function switchStore(storeId) {
            $.post('{{ route("stores.switch") }}', {
                store_id: storeId,
                _token: '{{ csrf_token() }}'
            }, function(response) {
                if (response.success) {
                    // Show success message
                    showAlert('success', response.message);
                    // Reload the page to reflect the store change
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                }
            }).fail(function(xhr) {
                const response = xhr.responseJSON;
                showAlert('danger', response.error || 'Failed to switch store');
            });
        }

        function showAlert(type, message) {
            const alert = $(`
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            
            // Insert at the top of content area
            $('.content-area').prepend(alert);
            
            // Auto dismiss after 3 seconds
            setTimeout(function() {
                alert.alert('close');
            }, 3000);
        }
    </script>
    @endauth
    
    <!-- PWA Installation and Offline Support -->
    <script src="/js/pos-offline.js"></script>
    <script>
        // PWA Installation
        let deferredPrompt;
        let installButton = null;
        
        // Create install button
        function createInstallButton() {
            if (installButton) return;
            
            installButton = document.createElement('button');
            installButton.className = 'btn btn-primary btn-sm position-fixed';
            installButton.style.cssText = 'bottom: 20px; right: 20px; z-index: 9999; border-radius: 25px;';
            installButton.innerHTML = '<i class="bi bi-download"></i> Install App';
            installButton.onclick = installPWA;
            document.body.appendChild(installButton);
        }
        
        // Install PWA
        async function installPWA() {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                console.log('PWA install outcome:', outcome);
                deferredPrompt = null;
                if (installButton) {
                    installButton.remove();
                    installButton = null;
                }
            }
        }
        
        // Listen for install prompt
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            createInstallButton();
        });
        
        // Handle app installed
        window.addEventListener('appinstalled', () => {
            console.log('PWA was installed');
            if (installButton) {
                installButton.remove();
                installButton = null;
            }
            
            // Show success notification
            const notification = document.createElement('div');
            notification.className = 'alert alert-success position-fixed';
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
            notification.innerHTML = '<i class="bi bi-check-circle"></i> TrackPOS installed successfully!';
            document.body.appendChild(notification);
            
            setTimeout(() => notification.remove(), 5000);
        });
        
        // Register service worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', async () => {
                try {
                    const registration = await navigator.serviceWorker.register('/sw.js');
                    console.log('SW registered: ', registration);
                } catch (registrationError) {
                    console.log('SW registration failed: ', registrationError);
                }
            });
        }
        
        // Handle service worker updates
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('controllerchange', () => {
                window.location.reload();
            });
        }
        
        // Mobile optimization
        function optimizeForMobile() {
            if (window.innerWidth <= 768) {
                document.body.classList.add('mobile-optimized');
                
                // Add mobile-specific styles
                const mobileStyles = document.createElement('style');
                mobileStyles.innerHTML = `
                    .mobile-optimized .sidebar {
                        transform: translateX(-100%);
                        transition: transform 0.3s ease;
                    }
                    
                    .mobile-optimized .sidebar.show {
                        transform: translateX(0);
                    }
                    
                    .mobile-optimized .main-content {
                        margin-left: 0;
                        padding: 10px;
                    }
                    
                    .mobile-optimized .card {
                        margin-bottom: 15px;
                    }
                    
                    .mobile-optimized .btn {
                        padding: 12px 16px;
                        font-size: 16px;
                    }
                    
                    .mobile-optimized .table-responsive {
                        font-size: 14px;
                    }
                    
                    .mobile-optimized .modal-dialog {
                        margin: 10px;
                        max-width: calc(100% - 20px);
                    }
                `;
                document.head.appendChild(mobileStyles);
            }
        }
        
        // Initialize mobile optimization
        optimizeForMobile();
        window.addEventListener('resize', optimizeForMobile);
        
        // Add touch gestures for mobile
        if ('ontouchstart' in window) {
            let startX, startY, endX, endY;
            
            document.addEventListener('touchstart', (e) => {
                startX = e.touches[0].clientX;
                startY = e.touches[0].clientY;
            });
            
            document.addEventListener('touchend', (e) => {
                endX = e.changedTouches[0].clientX;
                endY = e.changedTouches[0].clientY;
                
                const diffX = startX - endX;
                const diffY = startY - endY;
                
                // Swipe right to open sidebar
                if (diffX < -100 && Math.abs(diffY) < 100) {
                    const sidebar = document.querySelector('.sidebar');
                    if (sidebar) {
                        sidebar.classList.add('show');
                    }
                }
                
                // Swipe left to close sidebar
                if (diffX > 100 && Math.abs(diffY) < 100) {
                    const sidebar = document.querySelector('.sidebar');
                    if (sidebar) {
                        sidebar.classList.remove('show');
                    }
                }
            });
        }
        
        // Offline notification system
        function showOfflineCapabilities() {
            if (!navigator.onLine) {
                const notification = document.createElement('div');
                notification.className = 'alert alert-info position-fixed';
                notification.style.cssText = 'top: 70px; right: 20px; z-index: 9999; max-width: 300px;';
                notification.innerHTML = `
                    <i class="bi bi-info-circle"></i>
                    <strong>Offline Mode</strong><br>
                    You can continue using TrackPOS offline. Data will sync when connection is restored.
                    <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
                `;
                document.body.appendChild(notification);
            }
        }
        
        // Show offline capabilities on page load if offline
        window.addEventListener('load', showOfflineCapabilities);
        
        // Handle online/offline events
        window.addEventListener('online', () => {
            const notification = document.createElement('div');
            notification.className = 'alert alert-success position-fixed';
            notification.style.cssText = 'top: 70px; right: 20px; z-index: 9999;';
            notification.innerHTML = '<i class="bi bi-wifi"></i> Connection restored! Syncing data...';
            document.body.appendChild(notification);
            
            setTimeout(() => notification.remove(), 3000);
        });
        
        window.addEventListener('offline', () => {
            showOfflineCapabilities();
        });
    </script>
    
    @stack('scripts')
</body>
</html>