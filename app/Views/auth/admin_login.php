<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title><?= esc($portalTitle ?? 'Admin') ?> Login | NATOPERA</title>
    <link rel="shortcut icon" href="<?= base_url('assets/images/favicon.ico') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    <style>
    *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

    :root {
        --purple-deep:   #1e2127;
        --purple-mid:    #0c4a6e;
        --purple-bright: #0ea5e9;
        --purple-light:  #38bdf8;
        --pink:          #64748b;
        --gold:          #F59E0B;
        --gold-light:    #FCD34D;
        --white:         #FFFFFF;
        --gray-50:       #F9FAFB;
        --gray-100:      #F3F4F6;
        --gray-200:      #E5E7EB;
        --gray-400:      #9CA3AF;
        --gray-600:      #4B5563;
        --gray-800:      #1F2937;
    }

    html, body { height: 100%; }

    body {
        font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;
        background: var(--gray-50);
    }

    /* ─── Page Layout ─── */
    .page {
        display: flex;
        min-height: 100vh;
        animation: pageIn 0.5s ease both;
    }

    @keyframes pageIn {
        from { opacity: 0; }
        to   { opacity: 1; }
    }

    /* ══════════════════════════════════════
       LEFT PANEL — Dance Hero
    ══════════════════════════════════════ */
    .hero {
        flex: 1;
        position: relative;
        overflow: hidden;
        background: #070809;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 4rem 3rem;
    }

    /* Deep multi-layer gradient */
    .hero-bg {
        position: absolute;
        inset: 0;
        background:
            radial-gradient(ellipse 90% 70%  at 15% 100%,  rgba(14, 165, 233, 0.55) 0%, transparent 55%),
            radial-gradient(ellipse 60% 70%  at 85%   5%,  rgba(100, 116, 139, 0.35) 0%, transparent 55%),
            radial-gradient(ellipse 80% 100% at 50%  50%,  rgba(12, 74, 110, 0.85) 0%, #070809 65%);
        animation: breathe 9s ease-in-out infinite alternate;
    }

    @keyframes breathe {
        from { opacity: 0.85; transform: scale(1);    }
        to   { opacity: 1;    transform: scale(1.03); }
    }

    /* Dot grid */
    .hero-grid {
        position: absolute;
        inset: 0;
        background-image: radial-gradient(circle, rgba(255,255,255,0.045) 1px, transparent 1px);
        background-size: 38px 38px;
    }

    /* Stage curtain vignette edges */
    .hero-vignette {
        position: absolute;
        inset: 0;
        background:
            linear-gradient(to right,  rgba(0,0,0,.35) 0%, transparent 18%, transparent 82%, rgba(0,0,0,.35) 100%),
            linear-gradient(to bottom, rgba(0,0,0,.25) 0%, transparent 20%);
    }

    /* Glowing ambient orbs */
    .orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(80px);
        pointer-events: none;
    }
    .orb-1 {
        width: 450px; height: 450px;
        background: radial-gradient(circle, rgba(14, 165, 233,.45), transparent 70%);
        bottom: -120px; left: -120px;
        animation: orbDrift 11s ease-in-out infinite;
    }
    .orb-2 {
        width: 320px; height: 320px;
        background: radial-gradient(circle, rgba(100, 116, 139,.32), transparent 70%);
        top: -60px; right: 40px;
        animation: orbDrift 15s ease-in-out infinite reverse;
    }
    .orb-3 {
        width: 220px; height: 220px;
        background: radial-gradient(circle, rgba(245,158,11,.22), transparent 70%);
        top: 42%; right: 12%;
        animation: orbDrift 8s ease-in-out infinite;
        animation-delay: 3s;
    }
    @keyframes orbDrift {
        0%,100% { transform: translate(0,0);      }
        33%     { transform: translate(22px,-32px); }
        66%     { transform: translate(-16px,18px); }
    }

    /* Decorative rings */
    .ring {
        position: absolute;
        border-radius: 50%;
        top: 50%; left: 50%;
        pointer-events: none;
    }
    .ring-1 {
        width: 640px; height: 640px;
        border: 1px solid rgba(14, 165, 233,.07);
        margin: -320px 0 0 -320px;
        animation: spin 30s linear infinite;
    }
    .ring-2 {
        width: 420px; height: 420px;
        border: 1px solid rgba(100, 116, 139,.06);
        margin: -210px 0 0 -210px;
        animation: spin 20s linear infinite reverse;
    }
    .ring-3 {
        width: 240px; height: 240px;
        border: 1px solid rgba(245,158,11,.08);
        margin: -120px 0 0 -120px;
        animation: spin 12s linear infinite;
    }
    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* Floating musical particles */
    .particles { position: absolute; inset: 0; pointer-events: none; }
    .particle {
        position: absolute;
        color: rgba(255,255,255,.14);
        animation: floatUp linear infinite;
        user-select: none;
        line-height: 1;
    }
    @keyframes floatUp {
        0%   { transform: translateY(110vh) rotate(0deg);   opacity: 0; }
        6%   { opacity: 1; }
        94%  { opacity: 1; }
        100% { transform: translateY(-8vh)  rotate(360deg); opacity: 0; }
    }

    /* ── Ballerina arabesque silhouette ── */
    .dancer-main {
        position: absolute;
        bottom: 0; right: 20px;
        width: 370px;
        opacity: 0.09;
        pointer-events: none;
        filter: blur(0.3px);
        animation: dancerFloat 6s ease-in-out infinite;
    }
    .dancer-secondary {
        position: absolute;
        top: 8%; left: -18px;
        width: 195px;
        opacity: 0.055;
        pointer-events: none;
        transform: scaleX(-1);
        animation: dancerFloat 8s ease-in-out infinite;
        animation-delay: 2s;
    }
    @keyframes dancerFloat {
        0%,100% { transform: translateY(0px);  }
        50%     { transform: translateY(-8px); }
    }
    .dancer-secondary { animation-name: dancerFloatMirror; }
    @keyframes dancerFloatMirror {
        0%,100% { transform: scaleX(-1) translateY(0px);  }
        50%     { transform: scaleX(-1) translateY(-6px); }
    }

    /* ── Hero copy ── */
    .hero-content {
        position: relative;
        z-index: 10;
        max-width: 490px;
        text-align: center;
    }

    .hero-pill {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        background: rgba(245,158,11,.1);
        border: 1px solid rgba(245,158,11,.28);
        border-radius: 50px;
        padding: 7px 20px;
        margin-bottom: 1.85rem;
        backdrop-filter: blur(8px);
    }
    .hero-pill-dot {
        width: 7px; height: 7px;
        background: #F59E0B;
        border-radius: 50%;
        box-shadow: 0 0 8px rgba(245,158,11,.9);
        animation: dotPulse 2.2s ease-in-out infinite;
    }
    @keyframes dotPulse {
        0%,100% { transform: scale(1);    box-shadow: 0 0 8px rgba(245,158,11,.9); }
        50%     { transform: scale(.7);   box-shadow: 0 0 3px rgba(245,158,11,.4); }
    }
    .hero-pill-text {
        font-size: calc(.7rem + 2px);
        font-weight: 700;
        letter-spacing: 2.2px;
        text-transform: uppercase;
        color: #F59E0B;
    }

    .hero-title {
        font-family: 'EB Garamond', Georgia, serif;
        font-size: clamp(2.1rem, 3.2vw, 3.4rem);
        font-weight: 700;
        color: #FFF;
        line-height: 1.15;
        margin-bottom: 1.2rem;
    }
    .hero-title-accent {
        font-style: italic;
        background: linear-gradient(130deg, #F59E0B 0%, #64748b 48%, #38bdf8 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .hero-sub {
        font-size: calc(.97rem + 2px);
        color: rgba(255,255,255,.52);
        line-height: 1.85;
        margin-bottom: 2.6rem;
        font-weight: 300;
        letter-spacing: .15px;
    }

    .hero-sep {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 14px;
        margin-bottom: 2.4rem;
    }
    .hero-sep-line {
        height: 1px;
        width: 70px;
        background: linear-gradient(90deg, transparent, rgba(245,158,11,.45));
    }
    .hero-sep-line.r { background: linear-gradient(90deg, rgba(245,158,11,.45), transparent); }
    .hero-sep-icon { color: rgba(245,158,11,.7); }

    .hero-stats {
        display: flex;
        justify-content: center;
        gap: 3rem;
    }
    .hero-stat { text-align: center; }
    .hero-stat-num {
        display: block;
        font-family: 'EB Garamond', serif;
        font-size: calc(2rem + 2px);
        font-weight: 700;
        color: #F59E0B;
        line-height: 1;
        margin-bottom: 5px;
    }
    .hero-stat-lbl {
        font-size: calc(.68rem + 2px);
        font-weight: 600;
        letter-spacing: 1.6px;
        text-transform: uppercase;
        color: rgba(255,255,255,.32);
    }

    /* ══════════════════════════════════════
       RIGHT PANEL — Login Form
    ══════════════════════════════════════ */
    .login-panel {
        width: 40%;
        min-width: 510px;
        background: var(--white);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 4rem 3.5rem;
        position: relative;
        overflow-y: auto;
        box-shadow: -24px 0 64px rgba(0,0,0,.1);
    }

    /* Gradient accent bar at top */
    .login-panel::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: linear-gradient(90deg,#7dd3fc,#0ea5e9,#0369a1);
    }

    /* Subtle corner flourish */
    .login-panel::after {
        content: '';
        position: absolute;
        bottom: 0; right: 0;
        width: 220px; height: 220px;
        background: radial-gradient(circle at 100% 100%, rgba(56, 189, 248,.06) 0%, transparent 70%);
        pointer-events: none;
    }

    .login-inner {
        width: 100%;
        max-width: 400px;
        animation: slideUp .55s ease .08s both;
    }
    @keyframes slideUp {
        from { opacity: 0; transform: translateY(18px); }
        to   { opacity: 1; transform: translateY(0);    }
    }

    /* Logo */
    .login-logo {
        margin-bottom: 2.8rem;
        display: flex;
        align-items: center;
    }
    .login-logo img {
        height: 42px;
        width: auto;
        max-width: 200px;
        object-fit: contain;
    }

    /* Heading */
    .login-heading { margin-bottom: 2rem; }
    .login-chip {
        display: inline-block;
        font-size: calc(.68rem + 2px);
        font-weight: 700;
        letter-spacing: 2.8px;
        text-transform: uppercase;
        color: var(--purple-light);
        margin-bottom: .65rem;
    }
    .login-title {
        font-family: 'EB Garamond', serif;
        font-size: calc(2.1rem + 2px);
        font-weight: 700;
        color: var(--purple-deep);
        line-height: 1.18;
        margin-bottom: .6rem;
    }
    .login-desc {
        font-size: calc(.875rem + 2px);
        color: var(--gray-400);
        line-height: 1.7;
        font-weight: 300;
    }

    /* Error alert */
    .error-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 16px;
        background: #FEF2F2;
        border: 1px solid #FECACA;
        border-left: 3px solid #EF4444;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        color: #B91C1C;
        font-size: calc(.85rem + 2px);
        line-height: 1.55;
    }
    .error-alert svg { flex-shrink: 0; margin-top: 1px; }

    /* Form field */
    .field { margin-bottom: 1.2rem; }
    .field-label {
        display: block;
        font-size: calc(.79rem + 2px);
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 7px;
        letter-spacing: .2px;
    }
    .field-wrap { position: relative; }

    .field-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #7dd3fc;
        pointer-events: none;
        display: flex;
        align-items: center;
        transition: color .22s;
    }
    .field:focus-within .field-icon { color: var(--purple-light); }

    .field-input {
        width: 100%;
        height: 50px;
        padding: 0 46px;
        border: 1.5px solid var(--gray-200);
        border-radius: 12px;
        font-size: calc(.9rem + 2px);
        color: var(--gray-800);
        background: var(--white);
        font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;
        outline: none;
        transition: border-color .22s, box-shadow .22s, background .22s;
    }
    .field-input:focus {
        border-color: var(--purple-light);
        box-shadow: 0 0 0 4px rgba(56, 189, 248,.12);
        background: #FDFBFF;
    }
    .field-input::placeholder {
        color: #bae6fd;
        font-weight: 300;
        font-size: calc(.875rem + 2px);
    }

    .btn-eye {
        position: absolute;
        right: 14px; top: 50%;
        transform: translateY(-50%);
        background: none; border: none;
        cursor: pointer;
        color: #7dd3fc;
        padding: 2px;
        display: flex;
        align-items: center;
        transition: color .2s;
        border-radius: 6px;
        outline: none;
    }
    .btn-eye:hover, .btn-eye:focus { color: var(--purple-bright); }

    /* Options row */
    .options {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: .3rem 0 1.75rem;
    }
    .check-label {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        user-select: none;
    }
    .check-label input[type="checkbox"] {
        width: 16px; height: 16px;
        accent-color: var(--purple-bright);
        cursor: pointer;
    }
    .check-text {
        font-size: calc(.83rem + 2px);
        color: var(--gray-600);
    }

    /* Submit button */
    .btn-submit {
        width: 100%;
        height: 52px;
        background: linear-gradient(135deg,#111111,#2b2f36);
        background-size: 220% 100%;
        background-position: 0% 50%;
        border: none;
        border-radius: 12px;
        color: #FFF;
        font-size: calc(.95rem + 2px);
        font-weight: 600;
        font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;
        cursor: pointer;
        letter-spacing: .4px;
        position: relative;
        overflow: hidden;
        transition: background-position .45s ease, transform .18s, box-shadow .18s;
    }
    .btn-submit:hover {
        background-position: 100% 50%;
        transform: translateY(-2px);
        box-shadow: 0 10px 32px rgba(17,17,17,.38);
    }
    .btn-submit:active { transform: translateY(0); }
    .btn-submit-inner {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
    }

    /* Footer */
    .login-foot {
        margin-top: 2.5rem;
        text-align: center;
    }
    .login-foot p {
        font-size: calc(.77rem + 2px);
        color: #D1D5DB;
    }

    /* ─── Responsive ─── */
    @media (max-width: 1080px) {
        .login-panel { width: 460px; min-width: 460px; padding: 3rem 2.5rem; }
    }
    @media (max-width: 860px) {
        .hero { display: none; }
        .login-panel { width: 100%; min-width: 0; box-shadow: none; }
    }
    @media (max-width: 480px) {
        .login-panel { padding: 2.5rem 1.5rem; }
        .login-title { font-size: calc(1.8rem + 2px); }
    }
    </style>
</head>
<body>
<div class="page">

    <!-- ════════════════════════════════
         LEFT — Dance Hero Panel
    ════════════════════════════════ -->
    <section class="hero" aria-hidden="true">
        <div class="hero-bg"></div>
        <div class="hero-grid"></div>
        <div class="hero-vignette"></div>

        <!-- Ambient orbs -->
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>

        <!-- Decorative rings -->
        <div class="ring ring-1"></div>
        <div class="ring ring-2"></div>
        <div class="ring ring-3"></div>

        <!-- Floating musical notes -->
        <div class="particles">
            <span class="particle" style="left:7%;  font-size:calc(1.4rem + 2px); animation-duration:17s; animation-delay:0s">♪</span>
            <span class="particle" style="left:21%; font-size:calc(.85rem + 2px); animation-duration:23s; animation-delay:5s">♫</span>
            <span class="particle" style="left:38%; font-size:calc(1.1rem + 2px); animation-duration:19s; animation-delay:9s">♩</span>
            <span class="particle" style="left:55%; font-size:calc(1.3rem + 2px); animation-duration:25s; animation-delay:2s">♬</span>
            <span class="particle" style="left:70%; font-size:calc(.75rem + 2px); animation-duration:14s; animation-delay:7s">✦</span>
            <span class="particle" style="left:85%; font-size:calc(1rem + 2px);  animation-duration:20s; animation-delay:11s">♪</span>
            <span class="particle" style="left:14%; font-size:calc(.7rem + 2px);  animation-duration:22s; animation-delay:15s">✧</span>
            <span class="particle" style="left:48%; font-size:calc(1.2rem + 2px); animation-duration:16s; animation-delay:4s">♫</span>
            <span class="particle" style="left:92%; font-size:calc(.9rem + 2px);  animation-duration:18s; animation-delay:8s">♩</span>
        </div>

        <!-- Ballerina arabesque silhouette (main) -->
        <svg class="dancer-main" viewBox="0 0 350 620" xmlns="http://www.w3.org/2000/svg" fill="white">
            <!-- Head -->
            <ellipse cx="118" cy="66" rx="25" ry="28"/>
            <!-- Hair bun -->
            <ellipse cx="118" cy="41" rx="15" ry="11"/>
            <!-- Neck -->
            <path d="M111 92 L125 92 L127 115 L109 115 Z"/>
            <!-- Torso -->
            <path d="M98 114 Q118 108 138 114 L145 178 Q132 186 118 184 Q104 186 91 178 Z"/>
            <!-- Tutu — top tier -->
            <path d="M78 180 Q98 170 118 174 Q138 170 158 180 Q166 193 162 204 Q142 212 118 209 Q94 212 74 204 Q70 193 78 180 Z"/>
            <!-- Tutu — lower tier -->
            <path d="M68 196 Q90 185 118 189 Q146 185 168 196 Q178 211 171 224 Q147 234 118 231 Q89 234 65 224 Q58 211 68 196 Z" opacity=".65"/>
            <!-- Left arm extended forward -->
            <path d="M100 128 Q70 138 42 152 Q34 156 36 149 Q62 133 98 121 Z"/>
            <!-- Right arm extended back/up -->
            <path d="M136 131 Q168 120 202 110 Q210 107 208 113 Q176 127 138 142 Z"/>
            <!-- Standing leg (left — en pointe) -->
            <path d="M106 205 L101 292 L98 365 L95 428 Q93 437 101 439 Q110 439 111 430 L113 365 L115 292 L117 205 Z"/>
            <!-- Arabesque leg (raised right, extended back-up ~100°) -->
            <path d="M122 201 Q132 233 156 268 Q185 310 218 344 Q226 352 230 344 Q234 336 227 332 Q197 300 170 262 Q148 224 135 195 Z"/>
            <!-- Pointe shoe base -->
            <ellipse cx="100" cy="441" rx="10" ry="6"/>
            <path d="M91 441 Q100 448 109 441 Q109 450 100 453 Q91 450 91 441 Z"/>
        </svg>

        <!-- Smaller dancer silhouette (left side) -->
        <svg class="dancer-secondary" viewBox="0 0 200 400" xmlns="http://www.w3.org/2000/svg" fill="white">
            <!-- Grand jeté pose: leaping with legs split -->
            <!-- Head -->
            <ellipse cx="100" cy="55" rx="18" ry="20"/>
            <!-- Neck + torso -->
            <path d="M93 73 L107 73 L110 100 L90 100 Z"/>
            <path d="M82 99 Q100 93 118 99 L122 148 Q112 155 100 153 Q88 155 78 148 Z"/>
            <!-- Left arm raised up-left -->
            <path d="M84 112 Q60 90 40 74 Q33 69 35 74 Q54 93 82 118 Z"/>
            <!-- Right arm raised up-right -->
            <path d="M116 112 Q140 90 160 74 Q167 69 165 74 Q146 93 118 118 Z"/>
            <!-- Left leg extended forward-down -->
            <path d="M90 150 Q72 190 55 230 Q42 262 38 285 Q35 292 42 294 Q49 294 51 287 Q56 264 69 233 Q88 192 97 152 Z"/>
            <!-- Right leg extended backward-up -->
            <path d="M110 150 Q128 180 148 208 Q165 232 175 252 Q180 260 175 265 Q170 270 165 262 Q156 242 138 218 Q118 188 103 155 Z"/>
        </svg>

        <!-- Hero Copy -->
        <div class="hero-content">
            <div class="hero-pill">
                <span class="hero-pill-dot"></span>
                <span class="hero-pill-text">Dance Academy Portal</span>
            </div>

            <h1 class="hero-title">
                Where <span class="hero-title-accent">Art Meets</span><br>
                Excellence
            </h1>

            <p class="hero-sub">
                Manage your dance academy with grace and precision.<br>
                Streamline classes, enrollment, and performances<br>
                all in one elegant platform.
            </p>

            <div class="hero-sep">
                <div class="hero-sep-line"></div>
                <svg class="hero-sep-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
                <div class="hero-sep-line r"></div>
            </div>

            <div class="hero-stats">
                <div class="hero-stat">
                    <span class="hero-stat-num">500+</span>
                    <span class="hero-stat-lbl">Students</span>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-num">30+</span>
                    <span class="hero-stat-lbl">Classes</span>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-num">15+</span>
                    <span class="hero-stat-lbl">Instructors</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ════════════════════════════════
         RIGHT — Login Form
    ════════════════════════════════ -->
    <main class="login-panel">
        <div class="login-inner">

            <!-- Logo -->
            <div class="login-logo">
                <img
                    src="<?= base_url('assets/images/logo-sm.png') ?>"
                    alt="NATOPERA"
                >
            </div>

            <!-- Heading -->
            <div class="login-heading">
                <span class="login-chip"><?= esc($portalTitle ?? 'Admin Portal') ?></span>
                <h1 class="login-title">Welcome<br>Back</h1>
                <p class="login-desc"><?= esc($portalDesc ?? "Sign in to manage your dance academy's operations, schedules, and performances.") ?></p>
            </div>

            <!-- Error message -->
            <?php if (session()->getFlashdata('error')): ?>
            <div class="error-alert" role="alert">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
            <?php endif; ?>

            <!-- Login form -->
            <?php
            // CSRF-403 fix (all portal logins share this one view): the CSRF
            // and session cookies are scoped to whatever host/port the
            // browser actually used to load this page. base_url() instead
            // always emits app.baseURL verbatim, regardless of the request's
            // real host. If a visitor reaches the app via any hostname/port
            // that differs from the hardcoded baseURL (127.0.0.1 vs
            // localhost, a different port, a reverse proxy in
            // staging/production), an absolute cross-origin form action
            // makes this a cross-site POST — browsers correctly withhold
            // SameSite=Lax cookies (Config/Cookie.php) on it, so neither the
            // CSRF cookie nor the session cookie reach the server, and
            // Security::verify() throws SecurityException (403) even though
            // the token itself was rendered correctly moments earlier.
            // Posting to a root-relative, host-free path instead makes the
            // browser submit back to whatever origin actually served the
            // page, so the cookies it just set are always included. Only the
            // action target changes here — CSRF stays fully enforced
            // (csrf_field() below, Security::verify() unchanged).
            $loginActionPath = parse_url(base_url($loginAction ?? 'admin/login'), PHP_URL_PATH);
            ?>
            <form action="<?= esc($loginActionPath) ?>" method="POST" novalidate>
                <?= csrf_field() ?>

                <!-- Email -->
                <div class="field">
                    <label class="field-label" for="adm-email">Email Address</label>
                    <div class="field-wrap">
                        <span class="field-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                        </span>
                        <input
                            type="email"
                            id="adm-email"
                            name="email"
                            class="field-input"
                            placeholder="admin@danceacademy.com"
                            required
                            autocomplete="username"
                            value="<?= esc(get_cookie('remember_email') ?? '') ?>"
                        >
                    </div>
                </div>

                <!-- Password -->
                <div class="field">
                    <label class="field-label" for="adm-password">Password</label>
                    <div class="field-wrap">
                        <span class="field-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input
                            type="password"
                            id="adm-password"
                            name="password"
                            class="field-input"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="btn-eye" id="btn-eye" aria-label="Show/hide password">
                            <svg id="icon-eye" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="icon-eye-off" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Remember me -->
                <div class="options">
                    <label class="check-label">
                        <input type="checkbox" name="remember" <?= get_cookie('remember_email') ? 'checked' : '' ?>>
                        <span class="check-text">Remember me</span>
                    </label>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-submit">
                    <span class="btn-submit-inner">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <polyline points="10 17 15 12 10 7"/>
                            <line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>
                        Sign In to Portal
                    </span>
                </button>

            </form>

            <!-- Footer -->
            <div class="login-foot">
                <p>&copy; <span id="yr"></span> Dance Academy. All rights reserved.</p>
            </div>

        </div>
    </main>

</div>
<script>
    document.getElementById('yr').textContent = new Date().getFullYear();

    (function () {
        var inp    = document.getElementById('adm-password');
        var btn    = document.getElementById('btn-eye');
        var eyeOn  = document.getElementById('icon-eye');
        var eyeOff = document.getElementById('icon-eye-off');
        btn.addEventListener('click', function () {
            var visible = inp.type === 'text';
            inp.type         = visible ? 'password' : 'text';
            eyeOn.style.display  = visible ? '' : 'none';
            eyeOff.style.display = visible ? 'none' : '';
        });
    })();
</script>
</body>
</html>
