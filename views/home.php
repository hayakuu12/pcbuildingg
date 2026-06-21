<?php
if (session_status() == PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/../config/database.php";
$db = Database::getConnection();

// Active flash sale with countdown
$flashOffer = null;
$activeBanners = [];
$hotDealProducts = [];
try {
    $flashOffer = $db->query("SELECT * FROM offers WHERE is_active=1 AND type='flash_sale' AND (ends_at IS NULL OR ends_at>NOW()) ORDER BY discount_percent DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $activeBanners = $db->query("SELECT * FROM marketing_banners WHERE is_active=1 ORDER BY display_order LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $hotDealProducts = $db->query("SELECT p.* FROM featured_products fp JOIN produits p ON p.id=fp.product_id WHERE fp.type='hot_deal' LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    if (empty($hotDealProducts)) {
        $hotDealProducts = $db->query("SELECT * FROM produits WHERE stock>0 ORDER BY prix ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(Exception $e) {}
?>
<?php include "layout/header.php"; ?>

<style>
/* ── HOME HERO OVERRIDE ─────────────────────────────── */
.hero-home {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    padding: 0 7vw;
    gap: 40px;
    position: relative;
    overflow: hidden;
    background:
        linear-gradient(rgba(11,15,26,.75), rgba(11,15,26,.96)),
        url("/pcbuilding/public/images/homebg.jpg") center/cover no-repeat;
}

/* extra neon blobs specific to home */
.hero-home::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
        radial-gradient(ellipse 50% 60% at 75% 40%, rgba(124,58,237,.22) 0%, transparent 70%),
        radial-gradient(ellipse 35% 45% at 20% 70%, rgba(224,64,251,.14) 0%, transparent 60%);
    pointer-events: none;
    z-index: 0;
}

/* ── LEFT PANEL ─────────────────────────────────────── */
.hero-left {
    position: relative;
    z-index: 2;
    padding: 120px 0 80px;
    max-width: 560px;
}

.hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-family: 'Orbitron', sans-serif;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 4px;
    text-transform: uppercase;
    color: var(--cyan);
    margin-bottom: 22px;
}
.hero-eyebrow::before {
    content: '';
    display: block;
    width: 28px; height: 2px;
    background: var(--cyan);
    box-shadow: 0 0 8px var(--cyan);
}

.hero-title {
    font-family: 'Orbitron', sans-serif;
    font-size: clamp(40px, 5vw, 68px);
    font-weight: 900;
    line-height: 1.06;
    letter-spacing: -1px;
    margin-bottom: 10px;
}
.hero-title .g1 {
    background: linear-gradient(135deg, #fff 0%, var(--blue) 50%, var(--pink) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.hero-sub {
    font-family: 'Orbitron', sans-serif;
    font-size: 13px;
    letter-spacing: 4px;
    color: rgba(255,255,255,.35);
    text-transform: uppercase;
    margin-bottom: 24px;
}

.hero-desc {
    font-size: 17px;
    line-height: 1.85;
    color: var(--muted);
    max-width: 440px;
    margin-bottom: 42px;
}

.hero-actions {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 56px;
    flex-wrap: wrap;
}

.btn-outline-hero {
    padding: 14px 30px;
    border-radius: 50px;
    border: 1px solid rgba(168,85,247,.45);
    color: var(--blue);
    font-family: 'Orbitron', sans-serif;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-decoration: none;
    transition: .3s;
    background: transparent;
}
.btn-outline-hero:hover {
    background: rgba(168,85,247,.14);
    border-color: var(--pink);
    color: white;
    box-shadow: 0 0 20px rgba(224,64,251,.2);
}

.hero-stats {
    display: flex;
    gap: 0;
    padding-top: 32px;
    border-top: 1px solid rgba(168,85,247,.1);
}
.hstat {
    flex: 1;
    padding-right: 28px;
    position: relative;
}
.hstat:not(:last-child)::after {
    content: '';
    position: absolute;
    right: 14px; top: 10%; height: 80%;
    width: 1px;
    background: rgba(255,255,255,.07);
}
.hstat-num {
    font-family: 'Orbitron', sans-serif;
    font-size: 26px;
    font-weight: 900;
    background: linear-gradient(135deg, #fff, var(--blue));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 4px;
}
.hstat-lbl {
    font-size: 11px;
    color: var(--muted);
    letter-spacing: 2px;
    text-transform: uppercase;
}

/* ── RIGHT PANEL ────────────────────────────────────── */
.hero-right {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 80px 0;
}

/* ── FEATURE BADGES ─────────────────────────────────── */
.feat-badge {
    position: absolute;
    background: rgba(13,17,32,.82);
    backdrop-filter: blur(18px);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 50px;
    padding: 10px 18px;
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    box-shadow: 0 8px 28px rgba(0,0,0,.35);
    z-index: 10;
    text-decoration: none;
    color: white;
    transition: .3s;
}
.feat-badge:hover {
    transform: scale(1.06);
    border-color: rgba(224,64,251,.4);
    box-shadow: 0 0 20px rgba(224,64,251,.2);
}
.feat-badge .bi { font-size: 16px; }

.fb1 { top: 8%;  left: -5%;  animation: fb-float 5s ease-in-out infinite 0s; }
.fb2 { top: 8%;  right: -8%; animation: fb-float 6s ease-in-out infinite .7s; }
.fb3 { bottom: 10%; left: -8%;  animation: fb-float 5.5s ease-in-out infinite 1.2s; }
.fb4 { bottom: 10%; right: -5%; animation: fb-float 7s ease-in-out infinite .3s; }

.fb-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

@keyframes fb-float {
    0%,100% { transform: translateY(0); }
    50%      { transform: translateY(-10px); }
}

/* ── ARCADE PANEL ───────────────────────────────────── */
.arcade-wrap {
    position: relative;
    perspective: 800px;
}

.arcade-panel {
    width: 380px;
    background: linear-gradient(160deg, #0e1222, #0b0f1a);
    border: 2px solid rgba(168,85,247,.4);
    border-radius: 22px;
    padding: 22px 28px 28px;
    box-shadow:
        0 0 0 1px rgba(224,64,251,.1),
        0 0 50px rgba(168,85,247,.2),
        0 0 100px rgba(124,58,237,.1),
        inset 0 0 30px rgba(0,0,0,.5);
    position: relative;
    overflow: visible;
    transform: rotateX(4deg);
    transition: transform .4s ease;
}
.arcade-panel:hover { transform: rotateX(0deg) rotateY(-3deg); }

/* Panel top stripe */
.panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 16px;
    margin-bottom: 18px;
    border-bottom: 1px solid rgba(168,85,247,.2);
}
.panel-title {
    font-family: 'Orbitron', sans-serif;
    font-size: 13px;
    font-weight: 900;
    letter-spacing: 4px;
    background: linear-gradient(90deg, var(--blue), var(--pink));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.panel-leds {
    display: flex;
    gap: 6px;
}
.panel-led {
    width: 8px; height: 8px;
    border-radius: 50%;
}
.led-r { background: #ef4444; box-shadow: 0 0 6px #ef4444; animation: led-blink 2s ease-in-out infinite 0s; }
.led-y { background: #eab308; box-shadow: 0 0 6px #eab308; animation: led-blink 2s ease-in-out infinite .4s; }
.led-g { background: #22c55e; box-shadow: 0 0 6px #22c55e; animation: led-blink 2s ease-in-out infinite .8s; }

@keyframes led-blink {
    0%,90%,100% { opacity: 1; }
    45%          { opacity: .2; }
}

/* Panel body layout */
.panel-body {
    display: flex;
    align-items: center;
    gap: 28px;
}

/* ── JOYSTICK ───────────────────────────────────────── */
.joystick-zone {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0;
    flex-shrink: 0;
}

/* Octagonal gate */
.joystick-gate {
    width: 110px; height: 110px;
    background: radial-gradient(circle at 30% 30%, #1c1f2e, #0b0e18);
    border: 2px solid rgba(168,85,247,.3);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    box-shadow: inset 0 4px 12px rgba(0,0,0,.6), 0 0 20px rgba(168,85,247,.15);
}

/* Direction marks */
.joystick-gate::before {
    content: '';
    position: absolute;
    inset: 8px;
    border-radius: 50%;
    border: 1px dashed rgba(168,85,247,.2);
}

/* Directional cross lines */
.jgate-line {
    position: absolute;
    background: rgba(168,85,247,.25);
    border-radius: 1px;
}
.jgate-line.h { width: 80%; height: 1px; top: 50%; transform: translateY(-50%); }
.jgate-line.v { height: 80%; width: 1px; left: 50%; transform: translateX(-50%); }

/* Stick wrapper — animation origin at bottom */
.stick-wrap {
    position: absolute;
    bottom: 50%; left: 50%;
    width: 14px;
    transform-origin: 50% 100%;
    transform: translateX(-50%);
    animation: stick-move 3.6s ease-in-out infinite;
    z-index: 3;
}

@keyframes stick-move {
    0%   { transform: translateX(-50%) rotate(0deg);    }
    12%  { transform: translateX(-50%) rotate(-18deg);  }
    25%  { transform: translateX(-50%) rotate(0deg);    }
    37%  { transform: translateX(-50%) rotate(18deg);   }
    50%  { transform: translateX(-50%) rotate(0deg);    }
    62%  { transform: translateX(-50%) rotate(-14deg) skewX(-4deg); }
    75%  { transform: translateX(-50%) rotate(0deg);    }
    87%  { transform: translateX(-50%) rotate(14deg)  skewX(4deg);  }
    100% { transform: translateX(-50%) rotate(0deg);    }
}

.joystick-stick {
    width: 12px;
    height: 58px;
    background: linear-gradient(to right, #6b7280, #9ca3af, #6b7280);
    border-radius: 6px 6px 4px 4px;
    position: relative;
    box-shadow: 0 4px 12px rgba(0,0,0,.5);
}
.joystick-stick::after {
    content: '';
    position: absolute;
    top: 4px; left: 50%;
    transform: translateX(-50%);
    width: 4px; height: 46px;
    background: linear-gradient(to bottom, rgba(255,255,255,.3), transparent);
    border-radius: 2px;
}

.joystick-ball {
    width: 28px; height: 28px;
    border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, rgba(255,255,255,.85), var(--pink) 60%, var(--blue2));
    box-shadow: 0 0 16px rgba(224,64,251,.7), 0 4px 10px rgba(0,0,0,.4);
    position: absolute;
    top: -14px; left: 50%;
    transform: translateX(-50%);
}

/* Stick base mount */
.stick-base {
    position: absolute;
    bottom: 48%; left: 50%;
    transform: translateX(-50%);
    width: 24px; height: 10px;
    background: radial-gradient(ellipse, #374151, #1f2937);
    border-radius: 50%;
    box-shadow: 0 2px 6px rgba(0,0,0,.5);
    z-index: 2;
}

/* D-pad label */
.joystick-label {
    font-family: 'Orbitron', sans-serif;
    font-size: 9px;
    letter-spacing: 2px;
    color: rgba(168,85,247,.6);
    margin-top: 10px;
    text-transform: uppercase;
}

/* ── BUTTONS ZONE ───────────────────────────────────── */
.buttons-zone {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

/* Action label */
.btns-title {
    font-family: 'Orbitron', sans-serif;
    font-size: 9px;
    letter-spacing: 2px;
    color: rgba(168,85,247,.5);
    text-transform: uppercase;
    margin-bottom: 4px;
}

.btn-row {
    display: flex;
    gap: 12px;
    align-items: center;
}

/* Individual arcade buttons */
.ab {
    position: relative;
    cursor: pointer;
}
.ab-top {
    width: 44px; height: 44px;
    border-radius: 50%;
    position: relative;
    z-index: 2;
    transition: transform .1s;
    box-shadow:
        inset 0 -4px 0 rgba(0,0,0,.4),
        inset 0 3px 6px rgba(255,255,255,.15);
}
.ab:active .ab-top { transform: translateY(3px); }

.ab-shadow {
    position: absolute;
    bottom: -4px; left: 4px;
    width: 36px; height: 36px;
    border-radius: 50%;
    opacity: .5;
    filter: blur(4px);
    z-index: 1;
}

/* Button colors */
.ab-pink   .ab-top { background: radial-gradient(circle at 35% 30%, #f472b6, #e040fb); }
.ab-pink   .ab-shadow { background: #e040fb; }
.ab-purple .ab-top { background: radial-gradient(circle at 35% 30%, #c084fc, #7c3aed); }
.ab-purple .ab-shadow { background: #7c3aed; }
.ab-cyan   .ab-top { background: radial-gradient(circle at 35% 30%, #67e8f9, #06b6d4); }
.ab-cyan   .ab-shadow { background: #06b6d4; }
.ab-yellow .ab-top { background: radial-gradient(circle at 35% 30%, #fde68a, #f59e0b); }
.ab-yellow .ab-shadow { background: #f59e0b; }
.ab-green  .ab-top { background: radial-gradient(circle at 35% 30%, #86efac, #22c55e); }
.ab-green  .ab-shadow { background: #22c55e; }
.ab-orange .ab-top { background: radial-gradient(circle at 35% 30%, #fdba74, #f97316); }
.ab-orange .ab-shadow { background: #f97316; }

/* Button glow pulse animations */
.ab-pink   .ab-top { animation: btn-glow 4s ease-in-out infinite 0s;   --gc: rgba(224,64,251,.8); }
.ab-purple .ab-top { animation: btn-glow 4s ease-in-out infinite .5s;  --gc: rgba(124,58,237,.8); }
.ab-cyan   .ab-top { animation: btn-glow 4s ease-in-out infinite 1s;   --gc: rgba(6,182,212,.8); }
.ab-yellow .ab-top { animation: btn-glow 4s ease-in-out infinite 1.5s; --gc: rgba(245,158,11,.8); }
.ab-green  .ab-top { animation: btn-glow 4s ease-in-out infinite 2s;   --gc: rgba(34,197,94,.8); }
.ab-orange .ab-top { animation: btn-glow 4s ease-in-out infinite 2.5s; --gc: rgba(249,115,22,.8); }

@keyframes btn-glow {
    0%,60%,100% { box-shadow: inset 0 -4px 0 rgba(0,0,0,.4), inset 0 3px 6px rgba(255,255,255,.15); }
    70%         { box-shadow: inset 0 -4px 0 rgba(0,0,0,.4), inset 0 3px 6px rgba(255,255,255,.15),
                              0 0 18px var(--gc), 0 0 36px var(--gc); transform: scale(1.08); }
    80%         { box-shadow: inset 0 -4px 0 rgba(0,0,0,.4), inset 0 3px 6px rgba(255,255,255,.15); }
}

/* Button labels */
.ab-lbl {
    font-family: 'Orbitron', sans-serif;
    font-size: 7px;
    letter-spacing: .5px;
    text-align: center;
    color: rgba(255,255,255,.5);
    margin-top: 4px;
    text-transform: uppercase;
    line-height: 1.2;
    max-width: 44px;
}

/* ── PANEL BOTTOM TRIM ──────────────────────────────── */
.panel-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid rgba(168,85,247,.15);
}
.panel-coin {
    display: flex;
    align-items: center;
    gap: 6px;
    font-family: 'Orbitron', sans-serif;
    font-size: 9px;
    letter-spacing: 2px;
    color: rgba(255,255,255,.25);
}
.coin-slot {
    width: 30px; height: 4px;
    background: rgba(255,255,255,.15);
    border-radius: 2px;
}
.panel-score {
    font-family: 'Orbitron', sans-serif;
    font-size: 11px;
    font-weight: 700;
    color: var(--pink);
    letter-spacing: 2px;
    animation: score-blink 1.4s step-end infinite;
    text-shadow: 0 0 8px var(--pink);
}
@keyframes score-blink {
    0%,100% { opacity: 1; }
    50%      { opacity: .1; }
}

/* ── CATEGORY ICON CARDS ───────────────────────────── */
.cat-icon-wrap {
    width: 100%;
    height: 180px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 18px;
}
.cat-icon {
    width: 100%;
    height: 100%;
    overflow: visible;
    transition: filter .4s;
}
.card:hover .cat-icon { filter: drop-shadow(0 0 22px rgba(224,64,251,.6)); }

/* GPU fans */
@keyframes spin-cw  { to { transform: rotate(360deg);  } }
@keyframes spin-ccw { to { transform: rotate(-360deg); } }
.fan1 { transform-origin: 0px 0px; animation: spin-cw  1.1s linear infinite; }
.fan2 { transform-origin: 0px 0px; animation: spin-ccw 1.4s linear infinite; }

/* CPU scan line */
@keyframes cpu-scan {
    0%   { transform: translateY(-36px); opacity: 0; }
    8%   { opacity: .9; }
    90%  { opacity: .9; }
    100% { transform: translateY(36px);  opacity: 0; }
}
.cpu-scan { animation: cpu-scan 2.4s ease-in-out infinite; }

/* CPU corner pulse */
@keyframes cpu-pulse {
    0%,100% { opacity:.3; r:3; }
    50%     { opacity:1;  r:5; }
}
.cpu-dot1 { animation: cpu-pulse 2s ease-in-out infinite 0s;   }
.cpu-dot2 { animation: cpu-pulse 2s ease-in-out infinite .5s;  }
.cpu-dot3 { animation: cpu-pulse 2s ease-in-out infinite 1s;   }
.cpu-dot4 { animation: cpu-pulse 2s ease-in-out infinite 1.5s; }

/* RAM data flow */
@keyframes ram-flow {
    0%   { transform: translateY(0);    opacity: 0; }
    10%  { opacity: .9; }
    90%  { opacity: .9; }
    100% { transform: translateY(-100px); opacity: 0; }
}
.rp1 { animation: ram-flow 2.2s ease-in-out infinite 0s;   }
.rp2 { animation: ram-flow 2.2s ease-in-out infinite .4s;  }
.rp3 { animation: ram-flow 2.2s ease-in-out infinite .8s;  }
.rp4 { animation: ram-flow 2.2s ease-in-out infinite 1.2s; }
.rp5 { animation: ram-flow 2.2s ease-in-out infinite 1.6s; }

/* RAM chip blink */
@keyframes chip-blink {
    0%,100% { opacity:.5; }
    50%     { opacity:1; fill: #e040fb; }
}
.rchip { animation: chip-blink 3s ease-in-out infinite; }
.rchip:nth-child(2) { animation-delay:.5s; }
.rchip:nth-child(3) { animation-delay:1s;  }
.rchip:nth-child(4) { animation-delay:1.5s;}
.rchip:nth-child(5) { animation-delay:.3s; }
.rchip:nth-child(6) { animation-delay:.9s; }

/* ── RESPONSIVE ─────────────────────────────────────── */
@media(max-width:960px) {
    .hero-home {
        grid-template-columns: 1fr;
        padding: 0 6vw 80px;
        text-align: center;
    }
    .hero-left  { padding-top: 100px; max-width: 100%; }
    .hero-eyebrow, .hero-actions { justify-content: center; }
    .hero-desc  { margin: 0 auto 42px; }
    .hero-stats { justify-content: center; }
    .hero-right { padding: 20px 0 40px; }
    .arcade-panel { width: 320px; }
    .fb1,.fb2,.fb3,.fb4 { display: none; }
}
@media(max-width:480px) {
    .arcade-panel { width: 280px; padding: 18px 18px 22px; }
    .joystick-gate { width: 88px; height: 88px; }
    .ab-top { width: 36px; height: 36px; }
}
</style>

<section class="hero-home">

    <!-- ── LEFT ── -->
    <div class="hero-left">

        <p class="hero-eyebrow">Composants · Performance · Gaming</p>

        <h1 class="hero-title">
            <span class="g1">Build Your</span><br>  
            Dream Gaming pc
        </h1>

        <p class="hero-sub">Configure · Order · Dominate</p>

        <p class="hero-desc">
            Parcourez notre catalogue de composants haut de gamme, configurez votre build idéal avec le PC Builder, et commandez en quelques clics.
        </p>

        <div class="hero-actions">
            <a href="/pcbuilding/views/products.php" class="btn">Voir les produits</a>
            <a href="/pcbuilding/views/pc_builder.php" class="btn-outline-hero">PC Builder →</a>
        </div>

        <div class="hero-stats">
            <div class="hstat">
                <div class="hstat-num">56+</div>
                <div class="hstat-lbl">Produits</div>
            </div>
            <div class="hstat">
                <div class="hstat-num">8</div>
                <div class="hstat-lbl">Catégories</div>
            </div>
            <div class="hstat">
                <div class="hstat-num">100%</div>
                <div class="hstat-lbl">Gaming</div>
            </div>
        </div>

    </div>

    <!-- ── RIGHT — JOYSTICK ── -->
    <div class="hero-right">

        <!-- Feature badges -->
        <a href="/pcbuilding/views/products.php" class="feat-badge fb1">
            <div class="fb-dot" style="background:#a855f7;box-shadow:0 0 6px #a855f7;"></div>
            🔧 Composants PC
        </a>
        <a href="/pcbuilding/views/pc_builder.php" class="feat-badge fb2">
            <div class="fb-dot" style="background:#06b6d4;box-shadow:0 0 6px #06b6d4;"></div>
            ⚡ PC Builder
        </a>
        <a href="/pcbuilding/views/cart.php" class="feat-badge fb3">
            <div class="fb-dot" style="background:#e040fb;box-shadow:0 0 6px #e040fb;"></div>
            🛒 Commandez
        </a>
        <a href="/pcbuilding/views/products.php" class="feat-badge fb4">
            <div class="fb-dot" style="background:#22c55e;box-shadow:0 0 6px #22c55e;"></div>
            🏆 Top Prix
        </a>

        <!-- Arcade Panel -->
        <div class="arcade-wrap">
            <div class="arcade-panel">

                <!-- Header -->
                <div class="panel-header">
                    <span class="panel-title">HIGH TECH</span>
                    <div class="panel-leds">
                        <span class="panel-led led-r"></span>
                        <span class="panel-led led-y"></span>
                        <span class="panel-led led-g"></span>
                    </div>
                </div>

                <!-- Body: joystick + buttons -->
                <div class="panel-body">

                    <!-- Joystick -->
                    <div class="joystick-zone">
                        <div class="joystick-gate">
                            <div class="jgate-line h"></div>
                            <div class="jgate-line v"></div>
                            <div class="stick-base"></div>
                            <div class="stick-wrap">
                                <div class="joystick-stick">
                                    <div class="joystick-ball"></div>
                                </div>
                            </div>
                        </div>
                        <p class="joystick-label">Explorer</p>
                    </div>

                    <!-- Buttons -->
                    <div class="buttons-zone">
                        <p class="btns-title">Actions</p>

                        <div class="btn-row">
                            <div class="ab ab-pink">
                                <div class="ab-top"></div>
                                <div class="ab-shadow"></div>
                                <div class="ab-lbl">GPU</div>
                            </div>
                            <div class="ab ab-purple">
                                <div class="ab-top"></div>
                                <div class="ab-shadow"></div>
                                <div class="ab-lbl">CPU</div>
                            </div>
                            <div class="ab ab-cyan">
                                <div class="ab-top"></div>
                                <div class="ab-shadow"></div>
                                <div class="ab-lbl">RAM</div>
                            </div>
                        </div>

                        <div class="btn-row">
                            <div class="ab ab-yellow">
                                <div class="ab-top"></div>
                                <div class="ab-shadow"></div>
                                <div class="ab-lbl">SSD</div>
                            </div>
                            <div class="ab ab-green">
                                <div class="ab-top"></div>
                                <div class="ab-shadow"></div>
                                <div class="ab-lbl">Build</div>
                            </div>
                            <div class="ab ab-orange">
                                <div class="ab-top"></div>
                                <div class="ab-shadow"></div>
                                <div class="ab-lbl">Order</div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Bottom trim -->
                <div class="panel-bottom">
                    <div class="panel-coin">
                        <div class="coin-slot"></div>
                        INSERT COIN
                    </div>
                    <div class="panel-score">PLAYER 1</div>
                </div>

            </div>
        </div>
    </div>

</section>


<section class="categories">

    <h2>Catégories</h2>

    <div class="cards">

        <!-- GPU card -->
        <div class="card reveal">
            <div class="cat-icon-wrap">
                <svg class="cat-icon" viewBox="0 0 160 120" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="pcb-g" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#1a1f35"/>
                            <stop offset="100%" stop-color="#0e1220"/>
                        </linearGradient>
                    </defs>
                    <rect x="10" y="28" width="120" height="64" rx="5" fill="url(#pcb-g)" stroke="#7c3aed" stroke-width="1.5"/>
                    <rect x="14" y="84" width="112" height="7" rx="2" fill="#a78bfa" opacity=".35"/>
                    <rect x="18" y="85" width="4" height="5" rx="1" fill="#e040fb" opacity=".7"/>
                    <rect x="25" y="85" width="4" height="5" rx="1" fill="#e040fb" opacity=".7"/>
                    <rect x="32" y="85" width="4" height="5" rx="1" fill="#e040fb" opacity=".7"/>
                    <rect x="39" y="85" width="4" height="5" rx="1" fill="#e040fb" opacity=".7"/>
                    <rect x="46" y="85" width="4" height="5" rx="1" fill="#e040fb" opacity=".7"/>
                    <rect x="128" y="28" width="6" height="64" rx="2" fill="#374151"/>
                    <circle cx="131" cy="35" r="2" fill="#6b7280"/>
                    <circle cx="131" cy="85" r="2" fill="#6b7280"/>
                    <rect x="10" y="20" width="120" height="10" rx="2" fill="#1e2438" stroke="#374151" stroke-width=".8"/>
                    <line x1="25" y1="20" x2="25" y2="30" stroke="#374151" stroke-width="1"/>
                    <line x1="40" y1="20" x2="40" y2="30" stroke="#374151" stroke-width="1"/>
                    <line x1="55" y1="20" x2="55" y2="30" stroke="#374151" stroke-width="1"/>
                    <line x1="70" y1="20" x2="70" y2="30" stroke="#374151" stroke-width="1"/>
                    <line x1="85" y1="20" x2="85" y2="30" stroke="#374151" stroke-width="1"/>
                    <line x1="100" y1="20" x2="100" y2="30" stroke="#374151" stroke-width="1"/>
                    <line x1="115" y1="20" x2="115" y2="30" stroke="#374151" stroke-width="1"/>
                    <!-- Fan 1 -->
                    <g transform="translate(45,58)">
                        <circle cx="0" cy="0" r="22" fill="#111827" stroke="#4b5563" stroke-width="1"/>
                        <g class="fan1">
                            <ellipse cx="0" cy="-11" rx="7" ry="11" fill="#a855f7" opacity=".75"/>
                            <ellipse cx="0" cy="-11" rx="7" ry="11" fill="#a855f7" opacity=".75" transform="rotate(120)"/>
                            <ellipse cx="0" cy="-11" rx="7" ry="11" fill="#a855f7" opacity=".75" transform="rotate(240)"/>
                        </g>
                        <circle cx="0" cy="0" r="4" fill="#9ca3af"/>
                    </g>
                    <!-- Fan 2 -->
                    <g transform="translate(100,58)">
                        <circle cx="0" cy="0" r="22" fill="#111827" stroke="#4b5563" stroke-width="1"/>
                        <g class="fan2">
                            <ellipse cx="0" cy="-11" rx="7" ry="11" fill="#06b6d4" opacity=".75"/>
                            <ellipse cx="0" cy="-11" rx="7" ry="11" fill="#06b6d4" opacity=".75" transform="rotate(120)"/>
                            <ellipse cx="0" cy="-11" rx="7" ry="11" fill="#06b6d4" opacity=".75" transform="rotate(240)"/>
                        </g>
                        <circle cx="0" cy="0" r="4" fill="#9ca3af"/>
                    </g>
                </svg>
            </div>
            <h3>GPU</h3>
        </div>

        <!-- CPU card -->
        <div class="card reveal" style="transition-delay:.1s">
            <div class="cat-icon-wrap">
                <svg class="cat-icon" viewBox="0 0 160 120" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="cpu-g" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#1e2440"/>
                            <stop offset="100%" stop-color="#0e1220"/>
                        </linearGradient>
                        <clipPath id="cpu-clip"><rect x="44" y="20" width="72" height="80"/></clipPath>
                    </defs>
                    <line x1="60" y1="8"   x2="60" y2="22"  stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="72" y1="8"   x2="72" y2="22"  stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="84" y1="8"   x2="84" y2="22"  stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="96" y1="8"   x2="96" y2="22"  stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="60" y1="98"  x2="60" y2="112" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="72" y1="98"  x2="72" y2="112" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="84" y1="98"  x2="84" y2="112" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="96" y1="98"  x2="96" y2="112" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="8"   y1="38" x2="44" y2="38"  stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="8"   y1="50" x2="44" y2="50"  stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="8"   y1="62" x2="44" y2="62"  stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="8"   y1="74" x2="44" y2="74"  stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="116" y1="38" x2="152" y2="38" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="116" y1="50" x2="152" y2="50" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="116" y1="62" x2="152" y2="62" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <line x1="116" y1="74" x2="152" y2="74" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <rect x="44" y="20" width="72" height="80" rx="4" fill="url(#cpu-g)" stroke="#7c3aed" stroke-width="2"/>
                    <rect x="54" y="30" width="52" height="60" rx="3" fill="none" stroke="#a855f7" stroke-width="1" opacity=".5"/>
                    <rect x="62" y="38" width="36" height="44" rx="2" fill="#0d1525" stroke="#a855f7" stroke-width="1"/>
                    <line x1="80" y1="38" x2="80" y2="82" stroke="#a855f7" stroke-width=".5" opacity=".3"/>
                    <line x1="62" y1="60" x2="98" y2="60" stroke="#a855f7" stroke-width=".5" opacity=".3"/>
                    <rect class="cpu-scan" x="62" y="38" width="36" height="3" rx="1" fill="#06b6d4" opacity=".9" clip-path="url(#cpu-clip)"/>
                    <circle class="cpu-dot1" cx="56"  cy="32" r="3" fill="#e040fb"/>
                    <circle class="cpu-dot2" cx="104" cy="32" r="3" fill="#e040fb"/>
                    <circle class="cpu-dot3" cx="104" cy="88" r="3" fill="#e040fb"/>
                    <circle class="cpu-dot4" cx="56"  cy="88" r="3" fill="#e040fb"/>
                </svg>
            </div>
            <h3>CPU</h3>
        </div>

        <!-- RAM card -->
        <div class="card reveal" style="transition-delay:.2s">
            <div class="cat-icon-wrap">
                <svg class="cat-icon" viewBox="0 0 160 120" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="ram-g" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#1e2440"/>
                            <stop offset="100%" stop-color="#0e1220"/>
                        </linearGradient>
                    </defs>
                    <rect x="28" y="10" width="104" height="85" rx="3" fill="url(#ram-g)" stroke="#06b6d4" stroke-width="1.5"/>
                    <rect x="28" y="90" width="104" height="8" rx="2" fill="#92400e" opacity=".7"/>
                    <rect x="32"  y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="42"  y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="52"  y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="62"  y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="72"  y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="82"  y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="92"  y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="102" y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="112" y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect x="122" y="91" width="6" height="6" rx="1" fill="#fbbf24" opacity=".9"/>
                    <rect class="rchip" x="34" y="18" width="24" height="18" rx="2" fill="#1a2540" stroke="#7c3aed" stroke-width="1"/>
                    <rect class="rchip" x="62" y="18" width="24" height="18" rx="2" fill="#1a2540" stroke="#7c3aed" stroke-width="1"/>
                    <rect class="rchip" x="90" y="18" width="24" height="18" rx="2" fill="#1a2540" stroke="#7c3aed" stroke-width="1"/>
                    <rect class="rchip" x="34" y="44" width="24" height="18" rx="2" fill="#1a2540" stroke="#7c3aed" stroke-width="1"/>
                    <rect class="rchip" x="62" y="44" width="24" height="18" rx="2" fill="#1a2540" stroke="#7c3aed" stroke-width="1"/>
                    <rect class="rchip" x="90" y="44" width="24" height="18" rx="2" fill="#1a2540" stroke="#7c3aed" stroke-width="1"/>
                    <text x="46"  y="30" font-size="5" fill="#a855f7" text-anchor="middle" opacity=".8">DDR5</text>
                    <text x="74"  y="30" font-size="5" fill="#a855f7" text-anchor="middle" opacity=".8">DDR5</text>
                    <text x="102" y="30" font-size="5" fill="#a855f7" text-anchor="middle" opacity=".8">DDR5</text>
                    <line x1="28"  y1="70" x2="132" y2="70" stroke="#06b6d4" stroke-width=".6" opacity=".3"/>
                    <line x1="28"  y1="75" x2="132" y2="75" stroke="#a855f7" stroke-width=".6" opacity=".3"/>
                    <line x1="28"  y1="80" x2="132" y2="80" stroke="#06b6d4" stroke-width=".6" opacity=".3"/>
                    <circle class="rp1" cx="50"  cy="80" r="2.5" fill="#06b6d4"/>
                    <circle class="rp2" cx="70"  cy="80" r="2"   fill="#e040fb"/>
                    <circle class="rp3" cx="90"  cy="80" r="2.5" fill="#a855f7"/>
                    <circle class="rp4" cx="110" cy="80" r="2"   fill="#06b6d4"/>
                    <circle class="rp5" cx="60"  cy="80" r="2"   fill="#e040fb"/>
                </svg>
            </div>
            <h3>RAM</h3>
        </div>

        <div class="card reveal" style="transition-delay:.3s">
            <a href="/pcbuilding/views/products.php" class="more-card">
                <div class="plus-circle">+</div>
                <h3>Voir Plus</h3>
            </a>
        </div>

    </div>

</section>


<!-- ── MARKETING BANNERS ── -->
<?php if ($activeBanners): ?>
<section style="padding:0 7vw 20px;">
    <div style="display:flex;gap:16px;overflow-x:auto;padding-bottom:4px;">
        <?php foreach ($activeBanners as $banner): ?>
        <a href="<?= htmlspecialchars($banner['cta_url'] ?: '/pcbuilding/views/products.php') ?>"
           style="min-width:280px;flex:1;background:<?= htmlspecialchars($banner['bg_gradient']) ?>;border-radius:16px;padding:20px 24px;text-decoration:none;display:block;position:relative;overflow:hidden;">
            <div style="font-size:16px;font-weight:800;color:white;margin-bottom:4px;"><?= htmlspecialchars($banner['title']) ?></div>
            <?php if ($banner['subtitle']): ?>
            <div style="font-size:12px;color:rgba(255,255,255,.7);"><?= htmlspecialchars($banner['subtitle']) ?></div>
            <?php endif; ?>
            <div style="display:inline-block;margin-top:12px;font-size:11px;font-weight:700;color:white;background:rgba(255,255,255,.2);padding:5px 14px;border-radius:20px;"><?= htmlspecialchars($banner['cta_text']) ?> →</div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ── FLASH SALE COUNTDOWN ── -->
<?php if ($flashOffer): ?>
<?php $endsAt = $flashOffer['ends_at'] ? strtotime($flashOffer['ends_at']) - time() : 0; ?>
<section style="padding:0 7vw 32px;">
    <div style="background:linear-gradient(135deg,rgba(239,68,68,.15),rgba(245,158,11,.1));border:1px solid rgba(245,158,11,.3);border-radius:16px;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;">
        <div>
            <div style="font-size:11px;font-weight:700;letter-spacing:2px;color:#f59e0b;text-transform:uppercase;margin-bottom:4px;">⚡ Flash Sale</div>
            <div style="font-size:20px;font-weight:900;color:white;"><?= htmlspecialchars($flashOffer['title']) ?></div>
            <?php if ($flashOffer['discount_percent']): ?>
            <div style="font-size:14px;color:#94a3b8;margin-top:4px;">Jusqu'à <strong style="color:#f59e0b;"><?= $flashOffer['discount_percent'] ?>% de remise</strong></div>
            <?php endif; ?>
        </div>
        <?php if ($flashOffer['ends_at']): ?>
        <div style="text-align:center;">
            <div style="font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;">Se termine dans</div>
            <div id="homeFlashTimer" style="font-family:'Orbitron',sans-serif;font-size:28px;font-weight:900;color:#f59e0b;letter-spacing:3px;">--:--:--</div>
            <script>
            (function(){
                let t=<?= $endsAt ?>;
                const el=document.getElementById('homeFlashTimer');
                function tick(){if(t<=0){el.textContent='Expiré';return;}const h=Math.floor(t/3600),m=Math.floor((t%3600)/60),s=t%60;el.textContent=String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');t--;}
                tick();setInterval(tick,1000);
            })();
            </script>
        </div>
        <?php endif; ?>
        <a href="/pcbuilding/views/products.php" class="btn" style="padding:12px 24px;white-space:nowrap;">Profiter →</a>
    </div>
</section>
<?php endif; ?>

<!-- ── HOT DEALS ── -->
<?php if ($hotDealProducts): ?>
<section style="padding:0 7vw 60px;">
    <h2 style="font-size:22px;font-weight:800;color:white;margin-bottom:20px;">💥 Hot Deals</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px;">
        <?php foreach ($hotDealProducts as $hd): ?>
        <a href="/pcbuilding/views/product_details.php?id=<?= $hd['id'] ?>" style="text-decoration:none;background:linear-gradient(180deg,#111827,#0d1424);border:1px solid rgba(245,158,11,.2);border-radius:16px;overflow:hidden;display:block;transition:.25s;" onmouseover="this.style.transform='translateY(-4px)';this.style.borderColor='rgba(245,158,11,.5)'" onmouseout="this.style.transform='';this.style.borderColor='rgba(245,158,11,.2)'">
            <div style="position:relative;">
                <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($hd['image']) ?>"
                     alt="<?= htmlspecialchars($hd['nom']) ?>"
                     style="width:100%;height:140px;object-fit:contain;padding:16px;background:#0d1424;"
                     onerror="this.style.padding='30px';this.onerror=null">
                <span style="position:absolute;top:8px;right:8px;background:rgba(245,158,11,.9);color:#000;font-size:9px;font-weight:800;padding:2px 8px;border-radius:20px;">💥 DEAL</span>
            </div>
            <div style="padding:14px 16px;">
                <div style="font-size:13px;font-weight:700;color:white;margin-bottom:6px;line-height:1.3;"><?= htmlspecialchars(mb_strimwidth($hd['nom'],0,42,'…')) ?></div>
                <div style="font-size:18px;font-weight:900;color:#f59e0b;"><?= number_format((float)$hd['prix'],0,',',' ') ?> DH</div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php include "layout/footer.php"; ?>
