<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EPAG — Connexion</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: sans-serif;
            background: #460f23ff;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .page {
            display: flex;
            width: 820px;
            height: 520px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0,0,0,0.4);
        }

        /* ---- GAUCHE ---- */
        .left {
            flex: 1;
            background: #1a0a10;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }
        .left::before {
            content: '';
            position: absolute; top: -80px; left: -80px;
            width: 320px; height: 320px; border-radius: 50%;
            background: rgba(224,24,94,0.15);
        }
        .left::after {
            content: '';
            position: absolute; bottom: -80px; right: -60px;
            width: 260px; height: 260px; border-radius: 50%;
            background: rgba(224,24,94,0.1);
        }
        .left-inner {
            position: relative; z-index: 1;
            text-align: center;
        }
        .logo-wrap {
            width: 90px; height: 90px;
            border: 2px solid rgba(224,24,94,0.5);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
            background: rgba(224,24,94,0.08);
        }
        .logo-wrap img { width: 64px; height: auto; }
        .school-name {
            font-size: 13px;
            color: rgba(255,255,255,0.65);
            line-height: 1.6;
        }
        .school-name strong {
            color: #e0185e;
            font-size: 14px;
            display: block;
            margin-bottom: 4px;
        }
        .tagline {
            font-size: 10px;
            color: rgba(255,255,255,0.3);
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-top: 28px;
        }
        .dots {
            display: flex; gap: 6px;
            justify-content: center;
            margin-top: 20px;
        }
        .dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: rgba(255,255,255,0.15);
        }
        .dot.active {
            background: #e0185e;
            width: 22px; border-radius: 3px;
        }

        /* ---- DROITE ---- */
        .right {
            width: 360px;
            background: #f4f0f2;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 44px 40px;
        }
        .accent-line {
            width: 40px; height: 3px;
            background: #e0185e;
            border-radius: 2px;
            margin-bottom: 20px;
        }
        .welcome {
            font-size: 24px;
            font-weight: 700;
            color: #1a0a10;
            margin-bottom: 4px;
        }
        .sub {
            font-size: 13px;
            color: #888;
            margin-bottom: 32px;
        }
        .field { margin-bottom: 18px; }
        .field label {
            font-size: 12px;
            font-weight: 500;
            color: #555;
            display: block;
            margin-bottom: 7px;
        }
        .input-wrap {
            display: flex; align-items: center;
            border: 1.5px solid #ddd;
            border-radius: 8px;
            padding: 0 12px;
            height: 44px;
            gap: 10px;
            background: white;
            transition: border-color .2s;
        }
        .input-wrap:focus-within {
            border-color: #e0185e;
            box-shadow: 0 0 0 3px rgba(224,24,94,0.08);
        }
        .input-wrap svg {
            width: 16px; height: 16px;
            flex-shrink: 0; opacity: 0.4;
            stroke: #888;
        }
        .input-wrap input {
            border: none; outline: none;
            font-size: 13px; color: #111;
            flex: 1; background: transparent;
            width: 100%;
        }
        .input-wrap input::placeholder { color: #bbb; }
        .error-msg {
            background: #fef2f2;
            color: #dc2626;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 16px;
            border: 1px solid #fecaca;
        }
        .btn-login {
            width: 100%; height: 46px;
            background: #e0185e;
            border: none; border-radius: 8px;
            color: white; font-size: 14px;
            font-weight: 600; cursor: pointer;
            margin-top: 6px;
            letter-spacing: 0.3px;
            transition: background .2s;
        }
        .btn-login:hover { background: #c01450; }
        .footer-note {
            font-size: 11px; color: #aaa;
            text-align: center; margin-top: 24px;
        }
    </style>
</head>
<body>
<div class="page">

    {{-- GAUCHE --}}
    <div class="left">
        <div class="left-inner">
            <div class="logo-wrap">
                <img src="/images/logo_epag.jpg" alt="EPAG">
            </div>
            <div class="school-name">
                <strong>École Professionnelle</strong>
                d'Audiovisuel<br>et de Graphisme
            </div>
            <div class="tagline">Transform your passion</div>
            <div class="dots">
                <div class="dot active"></div>
                <div class="dot"></div>
                <div class="dot"></div>
            </div>
        </div>
    </div>

    {{-- DROITE --}}
    <div class="right">
        <div class="accent-line"></div>
        <div class="welcome">Bienvenue</div>
        <div class="sub">Connectez-vous a votre espace admin</div>

        @if($errors->any())
        <div class="error-msg">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="/login">
            @csrf

            <div class="field">
                <label>Identifiant</label>
                <div class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
                    </svg>
                    <input type="text" name="username" placeholder="admin" required>
                </div>
            </div>

            <div class="field">
                <label>Mot de passe</label>
                <div class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn-login">Se connecter</button>
        </form>

        <div class="footer-note">
            Plateforme de gestion des rapports scolaires — EPAG Rabat
        </div>
    </div>

</div>
</body>
</html>