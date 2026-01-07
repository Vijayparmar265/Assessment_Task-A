<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Task A - Bulk Import & Image Upload')</title>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            /* Professional Color Palette - Navy Blue & Teal */
            --primary: #0F4C81;
            --primary-light: #1565C0;
            --primary-dark: #0A3A5F;
            --secondary: #14B8A6;
            --secondary-light: #2DD4BF;
            --secondary-dark: #0F766E;
            --success: #059669;
            --warning: #F59E0B;
            --danger: #DC2626;
            --info: #0284C7;
            
            /* Neutral Colors */
            --dark: #1E293B;
            --dark-light: #334155;
            --light: #F8FAFC;
            --light-dark: #F1F5F9;
            --border: #E2E8F0;
            --border-dark: #CBD5E1;
            --text: #334155;
            --text-dark: #1E293B;
            --text-light: #64748B;
            --text-muted: #94A3B8;
            
            /* Professional Gradients */
            --gradient-primary: linear-gradient(135deg, #0F4C81 0%, #1565C0 100%);
            --gradient-secondary: linear-gradient(135deg, #14B8A6 0%, #2DD4BF 100%);
            --gradient-hero: linear-gradient(135deg, #0A3A5F 0%, #0F4C81 50%, #14B8A6 100%);
            --gradient-card: linear-gradient(145deg, #ffffff 0%, #F8FAFC 100%);
            
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            background: var(--gradient-hero);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Navigation */
        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px) saturate(180%);
            box-shadow: var(--shadow);
            padding: 0.875rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid var(--border);
            transition: all 0.3s ease;
        }

        .navbar:hover {
            box-shadow: var(--shadow-md);
        }

        .navbar-content {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-decoration: none;
            letter-spacing: -0.025em;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .navbar-brand:hover {
            opacity: 0.8;
            transform: translateY(-1px);
        }

        .navbar-menu {
            display: flex;
            gap: 0.5rem;
            list-style: none;
            align-items: center;
        }

        .navbar-menu a {
            text-decoration: none;
            color: var(--text);
            font-weight: 500;
            font-size: 0.9375rem;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
            position: relative;
            overflow: hidden;
        }

        .navbar-menu a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .navbar-menu a:hover {
            background: var(--light);
            color: var(--primary);
            transform: translateY(-1px);
        }

        .navbar-menu a:hover::before {
            width: 70%;
        }

        .navbar-menu a.active {
            background: var(--gradient-primary);
            color: white;
            box-shadow: var(--shadow);
        }

        .navbar-menu a.active::before {
            display: none;
        }

        /* Container */
        .container {
            max-width: 1280px;
            margin: 2.5rem auto;
            padding: 0 2rem;
        }

        /* Cards */
        .card {
            background: var(--gradient-card);
            border-radius: 1rem;
            box-shadow: var(--shadow-md);
            padding: 2rem;
            margin-bottom: 2rem;
            animation: fadeInUp 0.5s ease-out;
            border: 1px solid rgba(255, 255, 255, 0.8);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-2px);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-header {
            margin-bottom: 1.75rem;
            padding-bottom: 1.25rem;
            border-bottom: 2px solid var(--border);
        }

        .card-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        .card-subtitle {
            color: var(--text-light);
            margin-top: 0.5rem;
            font-size: 0.9375rem;
            line-height: 1.5;
        }

        /* Buttons */
        .btn {
            padding: 0.75rem 1.75rem;
            border: none;
            border-radius: 0.625rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-size: 0.9375rem;
            letter-spacing: 0.025em;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            box-shadow: var(--shadow);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary:active {
            transform: translateY(0);
            box-shadow: var(--shadow);
        }

        .btn-success {
            background: var(--success);
            color: white;
            box-shadow: var(--shadow);
        }

        .btn-success:hover {
            background: #047857;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            box-shadow: var(--shadow);
        }

        .btn-danger:hover {
            background: #B91C1C;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-secondary {
            background: var(--light-dark);
            color: var(--text);
            box-shadow: var(--shadow-sm);
        }

        .btn-secondary:hover {
            background: var(--border-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            box-shadow: none;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.75rem;
            box-shadow: var(--shadow);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--border);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card.primary::before { background: var(--primary); }
        .stat-card.success::before { background: var(--success); }
        .stat-card.warning::before { background: var(--warning); }
        .stat-card.danger::before { background: var(--danger); }
        .stat-card.info::before { background: var(--info); }

        .stat-value {
            font-size: 2.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.075em;
            font-weight: 600;
        }

        /* Table */
        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .table th {
            background: var(--light);
            padding: 1.125rem 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-dark);
            border-bottom: 2px solid var(--border-dark);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }

        .table th:first-child {
            border-top-left-radius: 0.5rem;
        }

        .table th:last-child {
            border-top-right-radius: 0.5rem;
        }

        .table td {
            padding: 1.125rem 1rem;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        .table tr {
            transition: all 0.2s ease;
        }

        .table tbody tr:hover {
            background: var(--light);
            box-shadow: var(--shadow-sm);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Badge */
        .badge {
            padding: 0.375rem 0.875rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            letter-spacing: 0.025em;
            transition: all 0.2s ease;
        }

        .badge-success {
            background: #D1FAE5;
            color: #065F46;
            border: 1px solid #A7F3D0;
        }

        .badge-warning {
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
        }

        .badge-danger {
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        .badge-info {
            background: #DBEAFE;
            color: #1E40AF;
            border: 1px solid #BFDBFE;
        }

        .badge-primary {
            background: #DBEAFE;
            color: var(--primary-dark);
            border: 1px solid #93C5FD;
        }

        /* Alerts */
        .alert {
            padding: 1.25rem 1.5rem;
            border-radius: 0.75rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid;
            font-size: 0.9375rem;
            line-height: 1.6;
            box-shadow: var(--shadow-sm);
        }

        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border-left-color: var(--success);
        }

        .alert-danger {
            background: #FEE2E2;
            color: #991B1B;
            border-left-color: var(--danger);
        }

        .alert-info {
            background: #DBEAFE;
            color: #1E40AF;
            border-left-color: var(--info);
        }

        .alert-warning {
            background: #FEF3C7;
            color: #92400E;
            border-left-color: var(--warning);
        }

        /* Progress Bar */
        .progress {
            background: var(--border);
            border-radius: 9999px;
            height: 0.625rem;
            overflow: hidden;
            margin: 1rem 0;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .progress-bar {
            background: var(--gradient-primary);
            height: 100%;
            transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 9999px;
            box-shadow: 0 0 10px rgba(15, 76, 129, 0.3);
        }

        /* Drag & Drop Zone */
        .drop-zone {
            border: 3px dashed var(--border-dark);
            border-radius: 1rem;
            padding: 3.5rem 2rem;
            text-align: center;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            background: var(--light);
        }

        .drop-zone:hover,
        .drop-zone.drag-over {
            border-color: var(--primary);
            background: rgba(15, 76, 129, 0.05);
            transform: scale(1.01);
            box-shadow: var(--shadow);
        }

        .drop-zone-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .drop-zone:hover .drop-zone-icon {
            transform: scale(1.1);
        }

        .drop-zone-text {
            color: var(--text-dark);
            font-size: 1.125rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .drop-zone-hint {
            color: var(--text-light);
            font-size: 0.9375rem;
        }

        /* Loader */
        .loader {
            border: 4px solid var(--border);
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            width: 48px;
            height: 48px;
            animation: spin 0.8s linear infinite;
            margin: 2rem auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Utility Classes */
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .mt-1 { margin-top: 0.5rem; }
        .mt-2 { margin-top: 1rem; }
        .mt-3 { margin-top: 1.5rem; }
        .mb-1 { margin-bottom: 0.5rem; }
        .mb-2 { margin-bottom: 1rem; }
        .mb-3 { margin-bottom: 1.5rem; }
        .flex { display: flex; }
        .justify-between { justify-content: space-between; }
        .items-center { align-items: center; }
        .gap-1 { gap: 0.5rem; }
        .gap-2 { gap: 1rem; }
        .gap-3 { gap: 1.5rem; }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            .navbar-menu {
                flex-direction: column;
                width: 100%;
                gap: 0.5rem;
            }
            
            .navbar-menu a {
                width: 100%;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 0 1rem;
                margin: 1.5rem auto;
            }
            
            .card {
                padding: 1.5rem;
            }
        }
    </style>
    
    @yield('styles')
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-content">
            <a href="{{ route('task-dashboard') }}" class="navbar-brand">
                Task A - Bulk Import System
            </a>
            <ul class="navbar-menu">
                <li><a href="{{ route('task-dashboard') }}" class="{{ Request::routeIs('task-dashboard') ? 'active' : '' }}">Dashboard</a></li>
                <li><a href="{{ route('products.index') }}" class="{{ Request::routeIs('products.*') ? 'active' : '' }}">Products</a></li>
                <li><a href="{{ route('import.index') }}" class="{{ Request::routeIs('import.index') ? 'active' : '' }}">Import CSV</a></li>
                <li><a href="{{ route('import.history') }}" class="{{ Request::routeIs('import.history') ? 'active' : '' }}">Import History</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        @yield('content')
    </div>

    <script>
        // CSRF token for AJAX requests
        window.csrfToken = '{{ csrf_token() }}';
    </script>
    
    @yield('scripts')
</body>
</html>
