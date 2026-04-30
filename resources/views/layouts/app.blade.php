<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EPAG — @yield('title')</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #fdf5f7; display: flex; height: 100vh; }
        .sidebar {
            width: 220px; background: #2d0a17;
            border-right: 1px solid rgba(224,24,94,0.2);
            display: flex; flex-direction: column; height: 100vh; position: fixed;
        }
        .sidebar-brand {
            padding: 16px;
            border-bottom: 1px solid rgba(224,24,94,0.2);
            display: flex; flex-direction: column; align-items: center; gap: 8px;
        }
        .sidebar-brand img { width: 70px; height: auto; }
        .sidebar-brand h1 { font-size: 11px; font-weight: 600; color: white; text-align: center; line-height: 1.4; }
        .sidebar-brand p  { font-size: 10px; color: rgba(255,255,255,0.4); text-align: center; }
        .sidebar-nav { padding: 10px 0; flex: 1; }
        .sidebar-nav a {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 16px; font-size: 13px; color: rgba(255,255,255,0.6);
            text-decoration: none; border-left: 3px solid transparent;
            transition: all .15s;
        }
        .sidebar-nav a:hover { background: rgba(224,24,94,0.1); color: white; }
        .sidebar-nav a.active {
            background: rgba(224,24,94,0.2); color: #e0185e;
            border-left-color: #e0185e; font-weight: 500;
        }
        .sidebar-footer {
            padding: 14px 16px;
            border-top: 1px solid rgba(224,24,94,0.2);
            display: flex; align-items: center; gap: 10px;
        }
        .avatar {
            width: 30px; height: 30px; border-radius: 50%;
            background: rgba(224,24,94,0.2); color: #e0185e;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 600;
        }
        .sidebar-footer span { font-size: 13px; color: rgba(255,255,255,0.6); }
        .main { margin-left: 220px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
        .topbar {
            background: white; border-bottom: 1px solid #f4c0d1;
            padding: 0 24px;
            display: flex; justify-content: space-between; align-items: center;
            height: 56px;
        }
        .topbar h2 { font-size: 15px; font-weight: 600; color: #111; }
        .topbar img { height: 38px; width: auto; object-fit: contain; }
        .content { padding: 24px; overflow-y: auto; flex: 1; }
        .footer-bar {
            background: white;
            border-top: 1px solid #f4c0d1;
            padding: 10px 24px;
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 8px;
        }
        .footer-site { font-size: 11px; color: #555; }
        .footer-site strong { color: #e0185e; }
        .footer-divider { width: 1px; height: 24px; background: #f4c0d1; }
        .footer-contact { font-size: 11px; color: #888; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <img src="/images/logo_epag.jpg" alt="EPAG Logo">
        <h1>École Professionnelle<br>d'Audiovisuel et de Graphisme</h1>
        <p>Espace administrateur</p>
    </div>
    <nav class="sidebar-nav">
        <a href="/dashboard" class="{{ request()->is('dashboard') ? 'active' : '' }}">▦ Dashboard</a>
        <a href="/absence"   class="{{ request()->is('absence')   ? 'active' : '' }}">✗ Absences</a>
        <a href="/moyenne"   class="{{ request()->is('moyenne')   ? 'active' : '' }}">◈ Moyennes</a>
        <a href="/pfe"       class="{{ request()->is('pfe')       ? 'active' : '' }}">◎ Suivi PFE/PFA</a>
    </nav>
    <div class="sidebar-footer">
        <div class="avatar">AD</div>
        <span>Admin</span>
        <form method="POST" action="/logout" style="margin-left:auto">
            @csrf
            <button type="submit" style="background:none;border:none;color:#e0185e;font-size:12px;cursor:pointer;">
                Deconnexion
            </button>
        </form>
    </div>
</div>

<div class="main">
    <div class="topbar">
        <h2>@yield('title')</h2>
        <img src="/images/logo_epag.jpg" alt="EPAG">
    </div>

    <div class="content">
        @yield('content')
    </div>

    <div class="footer-bar">
        <div class="footer-site">
            <strong>Site 1 :</strong> 285, Avenue Mohammed V - Rabat &nbsp;|&nbsp;
            <strong>+212 (05) 37 66 13 01</strong>
        </div>
        <div class="footer-divider"></div>
        <div class="footer-site">
            <strong>Site 2 :</strong> 28, Rue Oujda, Hassan - Rabat &nbsp;|&nbsp;
            <strong>+212 (05) 37 20 06 81</strong>
        </div>
        <div class="footer-divider"></div>
        <div class="footer-contact">
            contact@epag.ac.ma &nbsp;|&nbsp; www.epag.ac.ma &nbsp;|&nbsp; @epagrabat
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
@stack('scripts')

</body>
</html>