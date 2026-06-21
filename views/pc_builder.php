<?php
session_start();
require_once "../config/database.php";
$db = Database::getConnection();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $components = [];
    foreach (['cpu', 'motherboard', 'gpu', 'ram', 'nvme', 'psu'] as $key) {
        if (!empty($_POST[$key])) $components[] = intval($_POST[$key]);
    }
    $_SESSION['builder_cart'] = $components;
    header("Location: builder_cart.php");
    exit;
}

$cpus         = $db->query("SELECT * FROM produits WHERE type_composant='CPU'")->fetchAll(PDO::FETCH_ASSOC);
$motherboards = $db->query("SELECT * FROM produits WHERE type_composant='Motherboard'")->fetchAll(PDO::FETCH_ASSOC);
$gpus         = $db->query("SELECT * FROM produits WHERE type_composant='GPU'")->fetchAll(PDO::FETCH_ASSOC);
$rams         = $db->query("SELECT * FROM produits WHERE type_composant='RAM'")->fetchAll(PDO::FETCH_ASSOC);
$nvmes        = $db->query("SELECT * FROM produits WHERE type_composant='NVMe'")->fetchAll(PDO::FETCH_ASSOC);
$psus         = $db->query("SELECT * FROM produits WHERE type_composant='PSU'")->fetchAll(PDO::FETCH_ASSOC);

$steps = [
    ['key' => 'cpu',         'inp' => 'inp-cpu',   'abbr' => 'CPU',  'label' => 'Processeur',      'data' => $cpus,         'title' => 'Choisir un processeur'],
    ['key' => 'motherboard', 'inp' => 'inp-mb',    'abbr' => 'MB',   'label' => 'Carte mère',      'data' => $motherboards, 'title' => 'Choisir une carte mère'],
    ['key' => 'gpu',         'inp' => 'inp-gpu',   'abbr' => 'GPU',  'label' => 'Carte graphique', 'data' => $gpus,         'title' => 'Choisir un GPU'],
    ['key' => 'ram',         'inp' => 'inp-ram',   'abbr' => 'RAM',  'label' => 'Mémoire RAM',     'data' => $rams,         'title' => 'Choisir la RAM'],
    ['key' => 'nvme',        'inp' => 'inp-nvme',  'abbr' => 'SSD',  'label' => 'Stockage NVMe',   'data' => $nvmes,        'title' => 'Choisir un SSD M.2 NVMe'],
    ['key' => 'psu',         'inp' => 'inp-psu',   'abbr' => 'PSU',  'label' => 'Alimentation',    'data' => $psus,         'title' => 'Choisir une alimentation'],
];

// Pre-select from AI chat recommendation (URL params)
$aiPreselect = [];
$keyToStep   = ['cpu' => 0, 'motherboard' => 1, 'gpu' => 2, 'ram' => 3, 'nvme' => 4, 'psu' => 5];
foreach ($keyToStep as $key => $idx) {
    if (!empty($_GET[$key]) && ctype_digit((string)$_GET[$key])) {
        $aiPreselect[$idx] = (int)$_GET[$key];
    }
}

// Pre-compute component data for JS build suggestions
$allStepComps = [];
foreach ($steps as $i => $step) {
    $items = [];
    foreach ($step['data'] as $comp) {
        $ed   = [];
        $prix = (float)$comp['prix'];
        if ($step['key'] === 'cpu') {
            $ed['power'] = $prix < 2000 ? 65 : ($prix < 4000 ? 95 : 125);
        } elseif ($step['key'] === 'gpu') {
            $ed['power'] = $prix < 5000 ? 150 : ($prix < 10000 ? 200 : 320);
        } elseif ($step['key'] === 'psu') {
            preg_match('/(\d{3,4})W/i', $comp['nom'], $m);
            $ed['wattage'] = isset($m[1]) ? (int)$m[1] : 650;
        } elseif ($step['key'] === 'ram') {
            $ed['ramType'] = stripos($comp['nom'], 'DDR5') !== false ? 'DDR5' : 'DDR4';
        } elseif ($step['key'] === 'motherboard') {
            $s = $comp['socket_type'] ?? '';
            $ed['ramCompat'] = $s === 'AM5' ? 'DDR5' : ($s === 'AM4' ? 'DDR4' : 'DDR4,DDR5');
        }
        $items[] = [
            'id'     => (int)$comp['id'],
            'nom'    => $comp['nom'],
            'prix'   => $prix,
            'socket' => $comp['socket_type'] ?? '',
            'extra'  => $ed,
        ];
    }
    $allStepComps[] = $items;
}
?>

<?php include "layout/header.php"; ?>

<style>
/* ── BUILDER LAYOUT ─────────────────────────────────────── */
.pcb {
    display: grid;
    grid-template-columns: 260px 1fr 300px;
    gap: 0;
    min-height: calc(100vh - 74px);
}

/* ── LEFT: STEP NAV ─────────────────────────────────────── */
.pcb-nav {
    background: #080c18;
    border-right: 1px solid rgba(255,255,255,.06);
    padding: 36px 20px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    position: sticky;
    top: 74px;
    height: calc(100vh - 74px);
    overflow-y: auto;
}

.pcb-nav-title {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 3px;
    color: #38bdf8;
    text-transform: uppercase;
    margin-bottom: 20px;
    padding-left: 4px;
}

.pcb-step-btn {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 16px;
    border-radius: 14px;
    border: 1px solid transparent;
    background: transparent;
    cursor: pointer;
    text-align: left;
    width: 100%;
    transition: .25s;
    position: relative;
}

.pcb-step-btn:hover {
    background: rgba(56,189,248,.06);
    border-color: rgba(56,189,248,.15);
}

.pcb-step-btn.active {
    background: rgba(56,189,248,.1);
    border-color: rgba(56,189,248,.3);
}

.pcb-step-abbr {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: #111827;
    border: 1px solid rgba(255,255,255,.08);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
    color: #64748b;
    flex-shrink: 0;
    transition: .25s;
}

.pcb-step-btn.active .pcb-step-abbr {
    background: linear-gradient(135deg, #0ea5e9, #38bdf8);
    border-color: transparent;
    color: white;
    box-shadow: 0 6px 20px rgba(14,165,233,.35);
}

.pcb-step-btn.done .pcb-step-abbr {
    background: linear-gradient(135deg, #10b981, #34d399);
    border-color: transparent;
    color: white;
    box-shadow: 0 6px 20px rgba(16,185,129,.3);
}

.pcb-step-btn.active.done .pcb-step-abbr {
    background: linear-gradient(135deg, #0ea5e9, #38bdf8);
    box-shadow: 0 6px 20px rgba(14,165,233,.35);
}

.pcb-step-meta {
    flex: 1;
    min-width: 0;
}

.pcb-step-label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #94a3b8;
    transition: .25s;
}

.pcb-step-btn.active .pcb-step-label,
.pcb-step-btn.done .pcb-step-label {
    color: white;
}

.pcb-step-val {
    display: block;
    font-size: 11px;
    color: #475569;
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 130px;
    transition: .25s;
}

.pcb-step-btn.done .pcb-step-val {
    color: #34d399;
}

.pcb-step-tick {
    font-size: 14px;
    color: #34d399;
    opacity: 0;
    transform: scale(.4);
    transition: .3s;
    flex-shrink: 0;
}

.pcb-step-btn.done .pcb-step-tick {
    opacity: 1;
    transform: scale(1);
}

.pcb-nav-divider {
    height: 1px;
    background: rgba(255,255,255,.05);
    margin: 8px 0;
}

/* ── CENTER: MAIN PANEL ─────────────────────────────────── */
.pcb-main {
    padding: 40px 36px;
    background: #070b16;
    overflow-y: auto;
}

.pcb-panel { display: none; }
.pcb-panel.active {
    display: block;
    animation: panelIn .3s ease;
}

@keyframes panelIn {
    from { opacity: 0; transform: translateY(12px); }
    to   { opacity: 1; transform: translateY(0); }
}

.pcb-panel-header {
    display: flex;
    align-items: baseline;
    gap: 14px;
    margin-bottom: 30px;
}

.pcb-panel-header h2 {
    font-size: 28px;
    background: linear-gradient(135deg, #fff, #38bdf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.pcb-count {
    font-size: 13px;
    color: #475569;
    background: rgba(255,255,255,.04);
    border: 1px solid rgba(255,255,255,.07);
    padding: 4px 12px;
    border-radius: 50px;
}

/* ── COMPONENT CARDS ────────────────────────────────────── */
.pcb-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 18px;
    margin-bottom: 32px;
}

.pcb-card {
    background: linear-gradient(180deg, #111827, #0d1424);
    border: 1px solid rgba(255,255,255,.07);
    border-radius: 20px;
    overflow: hidden;
    cursor: pointer;
    transition: .25s;
    position: relative;
    display: flex;
    flex-direction: column;
}

.pcb-card:hover {
    border-color: rgba(56,189,248,.3);
    transform: translateY(-4px);
    box-shadow: 0 16px 40px rgba(0,0,0,.4);
}

.pcb-card.selected {
    border-color: #38bdf8;
    box-shadow: 0 0 0 1px #38bdf8, 0 16px 48px rgba(56,189,248,.2);
}

.pcb-card.compat-warn {
    border-color: #f59e0b !important;
    box-shadow: 0 0 0 1px #f59e0b, 0 16px 40px rgba(245,158,11,.15) !important;
}

.pcb-card-img {
    height: 160px;
    background: #0d1424;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    position: relative;
    overflow: hidden;
}

.pcb-card-img::after {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 70% 30%, rgba(56,189,248,.08), transparent 65%);
}

.pcb-card-img img {
    max-width: 100%;
    max-height: 120px;
    object-fit: contain;
    transition: .3s;
    position: relative;
    z-index: 1;
}

.pcb-card:hover .pcb-card-img img,
.pcb-card.selected .pcb-card-img img {
    transform: scale(1.08);
}

.pcb-card-body {
    padding: 14px 16px 8px;
    flex: 1;
}

.pcb-card-body h3 {
    font-size: 15px;
    color: white;
    margin-bottom: 6px;
    line-height: 1.3;
}

.pcb-card-body p {
    font-size: 12px;
    color: #475569;
    line-height: 1.5;
    margin-bottom: 10px;
}

.pcb-card-badges {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.pcb-badge {
    font-size: 10px;
    font-weight: 700;
    padding: 3px 9px;
    border-radius: 50px;
    letter-spacing: .5px;
}

.pcb-badge-socket {
    background: rgba(139,92,246,.15);
    border: 1px solid rgba(139,92,246,.35);
    color: #a78bfa;
}

.pcb-badge-stock {
    background: rgba(16,185,129,.12);
    border: 1px solid rgba(16,185,129,.3);
    color: #34d399;
}

.pcb-badge-out {
    background: rgba(239,68,68,.12);
    border: 1px solid rgba(239,68,68,.3);
    color: #fca5a5;
}

.pcb-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-top: 1px solid rgba(255,255,255,.05);
}

.pcb-card-price {
    font-size: 17px;
    font-weight: 800;
    color: #38bdf8;
}

.pcb-card-select-btn {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    background: rgba(255,255,255,.04);
    border: 1px solid rgba(255,255,255,.08);
    padding: 5px 12px;
    border-radius: 8px;
    transition: .2s;
    letter-spacing: .5px;
    text-transform: uppercase;
}

.pcb-card:hover .pcb-card-select-btn {
    color: #38bdf8;
    border-color: rgba(56,189,248,.3);
    background: rgba(56,189,248,.06);
}

.pcb-card.selected .pcb-card-select-btn {
    color: white;
    background: linear-gradient(135deg, #0ea5e9, #38bdf8);
    border-color: transparent;
}

/* Selected checkmark overlay */
.pcb-card-check {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0ea5e9, #38bdf8);
    color: white;
    font-size: 13px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transform: scale(.4);
    transition: .25s;
    z-index: 10;
    box-shadow: 0 4px 12px rgba(14,165,233,.4);
}

.pcb-card.selected .pcb-card-check {
    opacity: 1;
    transform: scale(1);
}

/* ── EMPTY STATE ────────────────────────────────────────── */
.pcb-empty {
    text-align: center;
    padding: 70px 30px;
    border: 2px dashed rgba(255,255,255,.07);
    border-radius: 20px;
    margin-bottom: 32px;
}

.pcb-empty-icon {
    font-size: 52px;
    margin-bottom: 16px;
    opacity: .4;
}

.pcb-empty h3 {
    color: #475569;
    font-size: 18px;
    margin-bottom: 8px;
}

.pcb-empty p {
    color: #334155;
    font-size: 14px;
}

/* ── NAV BUTTONS ────────────────────────────────────────── */
.pcb-nav-btns {
    display: flex;
    gap: 12px;
    margin-top: 8px;
}

.pcb-nav-btns .btn {
    padding: 12px 24px;
    font-size: 14px;
}

/* ── RIGHT: SUMMARY ─────────────────────────────────────── */
.pcb-summary {
    background: #080c18;
    border-left: 1px solid rgba(255,255,255,.06);
    padding: 36px 24px;
    position: sticky;
    top: 74px;
    height: calc(100vh - 74px);
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 0;
}

.pcb-summary-title {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 3px;
    color: #38bdf8;
    text-transform: uppercase;
    margin-bottom: 24px;
}

.pcb-sum-rows {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 24px;
}

.pcb-sum-row {
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 12px 14px;
    border-radius: 12px;
    background: #0d1424;
    border: 1px solid rgba(255,255,255,.05);
    transition: .25s;
    cursor: pointer;
}

.pcb-sum-row:hover {
    border-color: rgba(56,189,248,.2);
}

.pcb-sum-row.filled {
    border-color: rgba(56,189,248,.2);
    background: rgba(56,189,248,.04);
}

.pcb-sum-lbl {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    color: #334155;
    text-transform: uppercase;
}

.pcb-sum-name {
    font-size: 13px;
    color: #64748b;
    font-style: italic;
}

.pcb-sum-row.filled .pcb-sum-name {
    color: white;
    font-style: normal;
}

.pcb-sum-price {
    font-size: 12px;
    color: #38bdf8;
    font-weight: 700;
    display: none;
}

.pcb-sum-row.filled .pcb-sum-price {
    display: block;
}

/* Compat badge */
.pcb-compat-badge {
    display: none;
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 16px;
    animation: fadeIn .3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}

.pcb-compat-badge.ok {
    background: rgba(16,185,129,.1);
    border: 1px solid rgba(16,185,129,.3);
    color: #34d399;
}

.pcb-compat-badge.warn {
    background: rgba(245,158,11,.1);
    border: 1px solid rgba(245,158,11,.3);
    color: #fbbf24;
}

/* Total */
.pcb-total-box {
    background: linear-gradient(135deg, #0d1424, #111827);
    border: 1px solid rgba(56,189,248,.15);
    border-radius: 16px;
    padding: 18px 20px;
    margin-bottom: 20px;
}

.pcb-total-lbl {
    font-size: 11px;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin-bottom: 6px;
}

.pcb-total-val {
    font-size: 32px;
    font-weight: 900;
    color: #38bdf8;
    line-height: 1;
}

/* Submit */
.pcb-submit {
    width: 100%;
    text-align: center;
    padding: 16px;
    font-size: 15px;
    border: none;
    cursor: pointer;
    border-radius: 14px;
    margin-bottom: 12px;
}

.pcb-hint {
    font-size: 12px;
    color: #334155;
    text-align: center;
    line-height: 1.5;
}

/* ── RESPONSIVE ─────────────────────────────────────────── */
@media (max-width: 1100px) {
    .pcb {
        grid-template-columns: 1fr;
    }

    .pcb-nav {
        position: static;
        height: auto;
        flex-direction: row;
        flex-wrap: nowrap;
        overflow-x: auto;
        padding: 16px 20px;
        gap: 8px;
        border-right: none;
        border-bottom: 1px solid rgba(255,255,255,.06);
    }

    .pcb-nav-title,
    .pcb-nav-divider { display: none; }

    .pcb-step-btn {
        flex-direction: column;
        align-items: center;
        gap: 6px;
        padding: 12px 14px;
        white-space: nowrap;
        min-width: 80px;
    }

    .pcb-step-val { display: none; }

    .pcb-summary {
        position: static;
        height: auto;
        border-left: none;
        border-top: 1px solid rgba(255,255,255,.06);
    }
}

@media (max-width: 700px) {
    .pcb-main { padding: 24px 18px; }
    .pcb-grid { grid-template-columns: 1fr 1fr; }
}

@media (max-width: 480px) {
    .pcb-grid { grid-template-columns: 1fr; }
}

/* ── BUDGET PICKER ──────────────────────────────────────── */
.pcb-budget-box {
    background: linear-gradient(135deg, #0d1424, #111827);
    border: 1px solid rgba(56,189,248,.2);
    border-radius: 18px;
    padding: 20px 22px;
    margin-bottom: 28px;
}

.pcb-budget-title {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2.5px;
    color: #38bdf8;
    text-transform: uppercase;
    margin-bottom: 14px;
}

.pcb-budget-row {
    display: flex;
    gap: 10px;
    align-items: center;
}

.pcb-budget-row input[type=number] {
    flex: 1;
    background: #080c18;
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 11px;
    padding: 11px 14px;
    color: white;
    font-size: 15px;
    font-weight: 700;
    outline: none;
    transition: .2s;
    min-width: 0;
}

.pcb-budget-row input[type=number]:focus {
    border-color: #38bdf8;
    box-shadow: 0 0 0 3px rgba(56,189,248,.12);
}

.pcb-budget-unit {
    font-size: 14px;
    font-weight: 800;
    color: #38bdf8;
    flex-shrink: 0;
}

.pcb-budget-btn {
    padding: 11px 22px;
    background: linear-gradient(135deg, #0ea5e9, #38bdf8);
    border: none;
    border-radius: 11px;
    color: white;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    transition: .2s;
    flex-shrink: 0;
    letter-spacing: .3px;
}

.pcb-budget-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(14,165,233,.35);
}

.pcb-budget-hint {
    font-size: 11px;
    color: #334155;
    margin-top: 10px;
}

/* ── BUILD SUGGESTIONS ──────────────────────────────────── */
.pcb-suggestions {
    margin-bottom: 32px;
}

.pcb-sug-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
}

.pcb-sug-header h3 {
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: #64748b;
}

.pcb-sug-header::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(255,255,255,.05);
}

.pcb-sug-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

@media (max-width: 700px) {
    .pcb-sug-grid { grid-template-columns: 1fr; }
}

.pcb-sug-card {
    background: linear-gradient(160deg, #111827, #0d1424);
    border: 1px solid rgba(255,255,255,.07);
    border-radius: 16px;
    padding: 16px 18px;
    cursor: pointer;
    transition: .22s;
    position: relative;
    overflow: hidden;
}

.pcb-sug-card::before {
    content: '';
    position: absolute;
    inset: 0;
    background: var(--sug-glow, transparent);
    opacity: 0;
    transition: .3s;
}

.pcb-sug-card:hover { transform: translateY(-3px); }
.pcb-sug-card:hover::before { opacity: 1; }

.pcb-sug-card.budget  { --sug-glow: radial-gradient(ellipse at 50% 0%, rgba(52,211,153,.07), transparent 65%); }
.pcb-sug-card.midrange{ --sug-glow: radial-gradient(ellipse at 50% 0%, rgba(56,189,248,.07), transparent 65%); }
.pcb-sug-card.highend { --sug-glow: radial-gradient(ellipse at 50% 0%, rgba(168,85,247,.07), transparent 65%); }

.pcb-sug-card.budget:hover  { border-color: rgba(52,211,153,.35); }
.pcb-sug-card.midrange:hover{ border-color: rgba(56,189,248,.35); }
.pcb-sug-card.highend:hover { border-color: rgba(168,85,247,.35); }

.pcb-sug-top {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}

.pcb-sug-icon {
    font-size: 22px;
    line-height: 1;
}

.pcb-sug-name {
    font-size: 14px;
    font-weight: 800;
    color: white;
}

.pcb-sug-desc {
    font-size: 11px;
    color: #475569;
    margin-bottom: 10px;
    line-height: 1.4;
}

.pcb-sug-price {
    font-size: 16px;
    font-weight: 900;
    display: block;
    margin-bottom: 10px;
}

.pcb-sug-card.budget   .pcb-sug-price { color: #34d399; }
.pcb-sug-card.midrange .pcb-sug-price { color: #38bdf8; }
.pcb-sug-card.highend  .pcb-sug-price { color: #c084fc; }

.pcb-sug-btn {
    width: 100%;
    padding: 8px;
    border-radius: 9px;
    border: none;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .5px;
    text-transform: uppercase;
    cursor: pointer;
    transition: .2s;
    position: relative;
    z-index: 1;
}

.pcb-sug-card.budget   .pcb-sug-btn { background: rgba(52,211,153,.1); color: #34d399; border: 1px solid rgba(52,211,153,.3); }
.pcb-sug-card.midrange .pcb-sug-btn { background: rgba(56,189,248,.1); color: #38bdf8; border: 1px solid rgba(56,189,248,.3); }
.pcb-sug-card.highend  .pcb-sug-btn { background: rgba(168,85,247,.1); color: #c084fc; border: 1px solid rgba(168,85,247,.3); }

.pcb-sug-card.budget   .pcb-sug-btn:hover { background: rgba(52,211,153,.2); }
.pcb-sug-card.midrange .pcb-sug-btn:hover { background: rgba(56,189,248,.2); }
.pcb-sug-card.highend  .pcb-sug-btn:hover { background: rgba(168,85,247,.2); }

.pcb-sug-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-bottom: 10px;
}

.pcb-sug-tag {
    font-size: 9px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 50px;
    background: rgba(255,255,255,.04);
    border: 1px solid rgba(255,255,255,.08);
    color: #64748b;
    letter-spacing: .5px;
    text-transform: uppercase;
}
</style>

<div class="pcb">

    <!-- ── LEFT: STEP NAV ── -->
    <aside class="pcb-nav">

        <div class="pcb-nav-title">PC Builder</div>

        <?php foreach ($steps as $i => $step): ?>

            <button class="pcb-step-btn <?= $i === 0 ? 'active' : '' ?>"
                    id="step-nav-<?= $i ?>"
                    onclick="goToStep(<?= $i ?>)">

                <div class="pcb-step-abbr"><?= $step['abbr'] ?></div>

                <div class="pcb-step-meta">
                    <span class="pcb-step-label"><?= $step['label'] ?></span>
                    <span class="pcb-step-val" id="nav-val-<?= $i ?>">Non sélectionné</span>
                </div>

                <span class="pcb-step-tick">✓</span>

            </button>

            <?php if ($i < count($steps) - 1): ?>
                <div class="pcb-nav-divider"></div>
            <?php endif; ?>

        <?php endforeach; ?>

    </aside>

    <!-- ── CENTER: PANELS ── -->
    <main class="pcb-main">

        <!-- ── BUDGET PICKER ── -->
        <div class="pcb-budget-box">
            <div class="pcb-budget-title">💰 Entrez votre budget</div>
            <div class="pcb-budget-row">
                <input type="number" id="budgetInput" placeholder="Ex: 5000" min="500" step="100">
                <span class="pcb-budget-unit">DH</span>
                <button class="pcb-budget-btn" onclick="applyBudget()">Générer le build →</button>
            </div>
            <p class="pcb-budget-hint">Le système choisit automatiquement les meilleures pièces compatibles dans votre budget.</p>
        </div>

        <!-- ── BUILD SUGGESTIONS ── -->
        <div class="pcb-suggestions">
            <div class="pcb-sug-header"><h3>Builds Suggérés</h3></div>
            <div class="pcb-sug-grid">

                <div class="pcb-sug-card budget" onclick="applySuggestion('budget')">
                    <div class="pcb-sug-top">
                        <span class="pcb-sug-icon">🎮</span>
                        <span class="pcb-sug-name">Budget Gaming</span>
                    </div>
                    <div class="pcb-sug-desc">Idéal pour jouer en 1080p à prix abordable</div>
                    <div class="pcb-sug-tags">
                        <span class="pcb-sug-tag">1080p</span>
                        <span class="pcb-sug-tag">60 fps+</span>
                        <span class="pcb-sug-tag">Économique</span>
                    </div>
                    <span class="pcb-sug-price" id="sug-price-budget">—</span>
                    <button class="pcb-sug-btn">Appliquer ce build →</button>
                </div>

                <div class="pcb-sug-card midrange" onclick="applySuggestion('midrange')">
                    <div class="pcb-sug-top">
                        <span class="pcb-sug-icon">⚡</span>
                        <span class="pcb-sug-name">Mid-Range</span>
                    </div>
                    <div class="pcb-sug-desc">Excellent équilibre prix / performances 1440p</div>
                    <div class="pcb-sug-tags">
                        <span class="pcb-sug-tag">1440p</span>
                        <span class="pcb-sug-tag">100 fps+</span>
                        <span class="pcb-sug-tag">Polyvalent</span>
                    </div>
                    <span class="pcb-sug-price" id="sug-price-midrange">—</span>
                    <button class="pcb-sug-btn">Appliquer ce build →</button>
                </div>

                <div class="pcb-sug-card highend" onclick="applySuggestion('highend')">
                    <div class="pcb-sug-top">
                        <span class="pcb-sug-icon">🔥</span>
                        <span class="pcb-sug-name">High-End</span>
                    </div>
                    <div class="pcb-sug-desc">Domination totale — 4K, streaming & création</div>
                    <div class="pcb-sug-tags">
                        <span class="pcb-sug-tag">4K</span>
                        <span class="pcb-sug-tag">144 fps+</span>
                        <span class="pcb-sug-tag">Top specs</span>
                    </div>
                    <span class="pcb-sug-price" id="sug-price-highend">—</span>
                    <button class="pcb-sug-btn">Appliquer ce build →</button>
                </div>

            </div>
        </div>
        <!-- ── END SUGGESTIONS ── -->

        <?php foreach ($steps as $i => $step): ?>

        <div class="pcb-panel <?= $i === 0 ? 'active' : '' ?>" id="panel-<?= $i ?>">

            <div class="pcb-panel-header">
                <h2><?= $step['title'] ?></h2>
                <span class="pcb-count"><?= count($step['data']) ?> composant<?= count($step['data']) !== 1 ? 's' : '' ?></span>
            </div>

            <?php if (empty($step['data'])): ?>

                <div class="pcb-empty">
                    <div class="pcb-empty-icon">📦</div>
                    <h3>Aucun composant disponible</h3>
                    <p>Ajoutez des produits avec le type "<?= $step['abbr'] ?>" depuis le panneau admin.</p>
                </div>

            <?php else: ?>

                <div class="pcb-grid">
                    <?php foreach ($step['data'] as $comp): ?>

                    <?php
                    // Look up pre-computed extra data (avoids duplicate logic)
                    $extraData = $allStepComps[$i][array_search($comp['id'], array_column($allStepComps[$i], 'id'))]['extra'] ?? [];
                    $extraJson = htmlspecialchars(json_encode($extraData), ENT_QUOTES, 'UTF-8');
                    $compName  = addslashes($comp['nom']);
                    $compSock  = htmlspecialchars($comp['socket_type'] ?? '', ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="pcb-card"
                         id="card-<?= $i ?>-<?= $comp['id'] ?>"
                         data-socket="<?= $compSock ?>"
                         onclick="selectComponent(<?= $i ?>, <?= $comp['id'] ?>, <?= (float)$comp['prix'] ?>, '<?= $compName ?>', '<?= $compSock ?>', <?= $extraJson ?>)">

                        <div class="pcb-card-img">
                            <img src="../public/images/produits/<?= htmlspecialchars($comp['image']) ?>"
                                 alt="<?= htmlspecialchars($comp['nom']) ?>"
                                 onerror="this.parentElement.innerHTML='<span style=\'font-size:40px;opacity:.2\'>📦</span>'">
                        </div>

                        <div class="pcb-card-body">
                            <h3><?= htmlspecialchars($comp['nom']) ?></h3>
                            <p><?= htmlspecialchars(mb_strimwidth($comp['description'] ?? '', 0, 65, '…')) ?></p>

                            <div class="pcb-card-badges">
                                <?php if (!empty($comp['socket_type'])): ?>
                                    <span class="pcb-badge pcb-badge-socket"><?= htmlspecialchars($comp['socket_type']) ?></span>
                                <?php endif; ?>
                                <?php if ($comp['stock'] > 0): ?>
                                    <span class="pcb-badge pcb-badge-stock">En stock (<?= $comp['stock'] ?>)</span>
                                <?php else: ?>
                                    <span class="pcb-badge pcb-badge-out">Rupture</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="pcb-card-footer">
                            <span class="pcb-card-price"><?= number_format((float)$comp['prix'], 0, ',', ' ') ?> DH</span>
                            <span class="pcb-card-select-btn">Sélectionner</span>
                        </div>

                        <div class="pcb-card-check">✓</div>

                    </div>

                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

            <div class="pcb-nav-btns">
                <?php if ($i > 0): ?>
                    <button class="btn btn-secondary" onclick="goToStep(<?= $i - 1 ?>)">← Retour</button>
                <?php endif; ?>
                <?php if ($i < count($steps) - 1): ?>
                    <button class="btn" onclick="goToStep(<?= $i + 1 ?>)">Suivant →</button>
                <?php endif; ?>
            </div>

        </div>

        <?php endforeach; ?>

    </main>

    <!-- ── RIGHT: SUMMARY ── -->
    <aside class="pcb-summary">

        <div class="pcb-summary-title">Votre Build</div>

        <div class="pcb-sum-rows">
            <?php foreach ($steps as $i => $step): ?>
            <div class="pcb-sum-row" id="sum-row-<?= $i ?>" onclick="goToStep(<?= $i ?>)" title="Modifier">
                <span class="pcb-sum-lbl"><?= $step['label'] ?></span>
                <span class="pcb-sum-name" id="sum-name-<?= $i ?>">Non sélectionné</span>
                <span class="pcb-sum-price" id="sum-price-<?= $i ?>"></span>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Compatibility badge -->
        <div class="pcb-compat-badge" id="compatBadge"></div>

        <!-- Extended compat messages -->
        <div id="extCompatMsgs" style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px;"></div>

        <!-- Total -->
        <div class="pcb-total-box">
            <div class="pcb-total-lbl">Total estimé</div>
            <div class="pcb-total-val" id="totalDisplay">0 DH</div>
        </div>

        <!-- Performance estimation -->
        <div id="perfPanel" style="display:none;background:#0d1424;border:1px solid rgba(56,189,248,.12);border-radius:14px;padding:14px 16px;margin-bottom:16px;">
            <div style="font-size:10px;font-weight:700;letter-spacing:2px;color:#38bdf8;text-transform:uppercase;margin-bottom:12px;">Estimation perf.</div>
            <div style="display:flex;gap:6px;margin-bottom:12px;">
                <div style="flex:1;text-align:center;background:#080c18;border-radius:10px;padding:8px 6px;">
                    <div id="scorGaming"  style="font-size:20px;font-weight:900;color:#38bdf8;">—</div>
                    <div style="font-size:9px;color:#475569;text-transform:uppercase;">Gaming</div>
                </div>
                <div style="flex:1;text-align:center;background:#080c18;border-radius:10px;padding:8px 6px;">
                    <div id="scorStream" style="font-size:20px;font-weight:900;color:#a855f7;">—</div>
                    <div style="font-size:9px;color:#475569;text-transform:uppercase;">Stream</div>
                </div>
                <div style="flex:1;text-align:center;background:#080c18;border-radius:10px;padding:8px 6px;">
                    <div id="scorProd"   style="font-size:20px;font-weight:900;color:#34d399;">—</div>
                    <div style="font-size:9px;color:#475569;text-transform:uppercase;">Prod.</div>
                </div>
            </div>
            <div style="font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;">FPS estimé (1080p Ultra)</div>
            <div style="display:flex;align-items:center;gap:10px;">
                <div id="fpsBar" style="flex:1;height:6px;background:rgba(255,255,255,.05);border-radius:3px;overflow:hidden;"><div id="fpsBarFill" style="height:100%;background:linear-gradient(90deg,#38bdf8,#a855f7);width:0%;transition:.5s;"></div></div>
                <div id="fpsVal" style="font-family:'Orbitron',sans-serif;font-size:15px;font-weight:900;color:#f59e0b;min-width:55px;text-align:right;">— fps</div>
            </div>
        </div>

        <form method="POST" id="builderForm">
            <input type="hidden" name="cpu"         id="inp-cpu">
            <input type="hidden" name="motherboard" id="inp-mb">
            <input type="hidden" name="gpu"         id="inp-gpu">
            <input type="hidden" name="ram"         id="inp-ram">
            <input type="hidden" name="nvme"        id="inp-nvme">
            <input type="hidden" name="psu"         id="inp-psu">
            <button type="submit" class="btn pcb-submit">
                Finaliser le Build →
            </button>
        </form>

        <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Save build -->
        <div style="margin-top:12px;">
            <input type="text" id="buildNameInput" placeholder="Nom du build (ex: Gaming Setup)" value="Mon Build"
                   style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:9px 12px;color:white;font-size:13px;margin-bottom:8px;">
            <div style="display:flex;gap:8px;">
                <button onclick="saveBuild(false)" style="flex:1;padding:10px;background:rgba(56,189,248,.08);border:1px solid rgba(56,189,248,.25);color:#38bdf8;border-radius:10px;cursor:pointer;font-size:12px;font-weight:700;transition:.2s;">💾 Sauvegarder</button>
                <button onclick="saveBuild(true)"  style="flex:1;padding:10px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.25);color:#fbbf24;border-radius:10px;cursor:pointer;font-size:12px;font-weight:700;transition:.2s;">★ Favoris</button>
            </div>
        </div>
        <a href="saved_builds.php" style="display:block;text-align:center;font-size:11px;color:#475569;margin-top:8px;text-decoration:none;">Voir mes builds sauvegardés →</a>
        <?php else: ?>
        <p style="font-size:12px;color:#475569;text-align:center;margin-top:8px;"><a href="login.php" style="color:#38bdf8;">Connectez-vous</a> pour sauvegarder votre build.</p>
        <?php endif; ?>

        <p class="pcb-hint" style="margin-top:10px;">Cliquez sur une ligne pour modifier un composant.</p>

    </aside>

</div>

<script>
const STEPS = <?= json_encode(array_map(fn($s) => ['key' => $s['key'], 'inp' => $s['inp']], $steps)) ?>;

let selections  = {};  // stepIndex → id
let prices      = {};  // stepIndex → price
let sockets     = { cpu: '', mb: '' };
let extraInfo   = {};  // stepIndex → extraData object
let currentStep = 0;

// Power tracking
const CPU_IDX  = 0; // cpu step
const GPU_IDX  = 2; // gpu step
const PSU_IDX  = 5; // psu step
const RAM_IDX  = 3; // ram step
const MB_IDX   = 1; // motherboard step

function goToStep(index) {
    document.querySelectorAll('.pcb-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.pcb-step-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('panel-' + index).classList.add('active');
    document.getElementById('step-nav-' + index).classList.add('active');
    currentStep = index;
}

function selectComponent(stepIndex, id, price, name, socket, extra, silent) {
    extra  = extra  || {};
    silent = silent || false;

    document.querySelectorAll('#panel-' + stepIndex + ' .pcb-card').forEach(c => c.classList.remove('selected'));
    const card = document.getElementById('card-' + stepIndex + '-' + id);
    card.classList.add('selected');

    selections[stepIndex] = id;
    prices[stepIndex]     = price;
    extraInfo[stepIndex]  = extra;

    document.getElementById(STEPS[stepIndex].inp).value = id;

    const navBtn = document.getElementById('step-nav-' + stepIndex);
    navBtn.classList.add('done');
    navBtn.classList.remove('active');
    document.getElementById('nav-val-' + stepIndex).textContent = name;

    const row = document.getElementById('sum-row-' + stepIndex);
    row.classList.add('filled');
    document.getElementById('sum-name-' + stepIndex).textContent  = name;
    document.getElementById('sum-price-' + stepIndex).textContent = formatPrice(price) + ' DH';

    if (stepIndex === CPU_IDX) sockets.cpu = socket;
    if (stepIndex === MB_IDX)  sockets.mb  = socket;

    if (stepIndex === CPU_IDX) highlightCompat();

    updateTotal();
    checkCompatibility();
    updatePerformance();

    if (!silent && stepIndex < STEPS.length - 1) {
        setTimeout(() => goToStep(stepIndex + 1), 380);
    }
}

function highlightCompat() {
    const cpuSocket = sockets.cpu;
    document.querySelectorAll('#panel-1 .pcb-card').forEach(card => {
        const mbSocket = card.dataset.socket;
        card.classList.toggle('compat-warn', !!(cpuSocket && mbSocket && mbSocket !== cpuSocket));
    });
}

function checkCompatibility() {
    const badge = document.getElementById('compatBadge');
    if (sockets.cpu && sockets.mb) {
        badge.style.display = 'block';
        if (sockets.cpu === sockets.mb) {
            badge.className   = 'pcb-compat-badge ok';
            badge.textContent = '✓ Compatible — Socket ' + sockets.cpu;
        } else {
            badge.className   = 'pcb-compat-badge warn';
            badge.textContent = '⚠ Incompatible — ' + sockets.cpu + ' ≠ ' + sockets.mb;
        }
    } else {
        badge.style.display = 'none';
    }

    // Extended compatibility checks
    const msgs = document.getElementById('extCompatMsgs');
    msgs.innerHTML = '';

    function addMsg(icon, text, type) {
        const d = document.createElement('div');
        d.style.cssText = `display:flex;align-items:center;gap:8px;padding:7px 12px;border-radius:8px;font-size:11px;font-weight:700;animation:fadeIn .3s ease;background:${type==='warn'?'rgba(245,158,11,.08)':'rgba(16,185,129,.08)'};border:1px solid ${type==='warn'?'rgba(245,158,11,.25)':'rgba(16,185,129,.25)'};color:${type==='warn'?'#fbbf24':'#34d399'};`;
        d.innerHTML = `<span>${icon}</span><span>${text}</span>`;
        msgs.appendChild(d);
    }

    // RAM ↔ Motherboard compatibility
    const mbExtra  = extraInfo[MB_IDX]  || {};
    const ramExtra = extraInfo[RAM_IDX] || {};
    if (mbExtra.ramCompat && ramExtra.ramType) {
        const compat = mbExtra.ramCompat.split(',');
        if (!compat.includes(ramExtra.ramType)) {
            addMsg('⚠', `RAM ${ramExtra.ramType} incompatible avec la carte mère`, 'warn');
        } else {
            addMsg('✓', `RAM ${ramExtra.ramType} compatible avec la carte mère`, 'ok');
        }
    }

    // PSU power check
    const cpuExtra = extraInfo[CPU_IDX] || {};
    const gpuExtra = extraInfo[GPU_IDX] || {};
    const psuExtra = extraInfo[PSU_IDX] || {};
    const cpuPower = cpuExtra.power  || 0;
    const gpuPower = gpuExtra.power  || 0;
    const psuWatt  = psuExtra.wattage || 0;
    const needed   = cpuPower + gpuPower + 150;

    if (psuWatt > 0 && (cpuPower > 0 || gpuPower > 0)) {
        if (psuWatt < needed) {
            addMsg('⚠', `PSU insuffisante ! Besoin ~${needed}W, PSU = ${psuWatt}W`, 'warn');
        } else {
            addMsg('✓', `Alimentation OK — ${psuWatt}W pour ~${needed}W requis`, 'ok');
        }
    }

    // GPU size warning if high-end
    if (gpuPower >= 320 && extraInfo[GPU_IDX]) {
        addMsg('ℹ', 'GPU haut de gamme : vérifiez l\'espace boîtier', 'warn');
    }
}

/* ── PERFORMANCE ESTIMATION ─────────────────────────── */
function updatePerformance() {
    const gpuPrice = prices[GPU_IDX] || 0;
    const cpuPrice = prices[CPU_IDX] || 0;
    const ramPrice = prices[RAM_IDX] || 0;

    if (!gpuPrice && !cpuPrice) {
        document.getElementById('perfPanel').style.display = 'none';
        return;
    }
    document.getElementById('perfPanel').style.display = 'block';

    // Normalize 0-100
    const gpuN = Math.min(100, (gpuPrice / 22500) * 100);
    const cpuN = Math.min(100, (cpuPrice / 8200)  * 100);
    const ramN = Math.min(100, (ramPrice / 3500)  * 100);

    const gaming      = Math.round(gpuN * .6 + cpuN * .3 + ramN * .1);
    const streaming   = Math.round(cpuN * .5 + gpuN * .3 + ramN * .2);
    const productivity= Math.round(cpuN * .5 + ramN * .3 + gpuN * .2);

    // FPS 1080p Ultra
    const fps1080 = Math.max(30, Math.round(40 + gpuN * 2.6));

    document.getElementById('scorGaming').textContent   = gaming;
    document.getElementById('scorStream').textContent   = streaming;
    document.getElementById('scorProd').textContent     = productivity;
    document.getElementById('fpsVal').textContent       = fps1080 + ' fps';
    document.getElementById('fpsBarFill').style.width   = Math.min(fps1080/300*100, 100) + '%';

    // Store for save
    window._perf = { gaming, streaming, productivity, fps1080 };
}

function updateTotal() {
    const target = Object.values(prices).reduce((a, b) => a + b, 0);
    pcbAnimateCounter('totalDisplay', target);
}

function pcbAnimateCounter(id, target) {
    const el   = document.getElementById(id);
    const raw  = el.textContent.replace(/[^0-9]/g, '');
    const from = parseInt(raw) || 0;
    const dur  = 450;
    const t0   = performance.now();
    function tick(now) {
        const p = Math.min((now - t0) / dur, 1);
        const e = 1 - Math.pow(1 - p, 3);
        el.textContent = formatPrice(Math.round(from + (target - from) * e)) + ' DH';
        if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
}

function formatPrice(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

/* ── SAVE BUILD ─────────────────────────────────────── */
function saveBuild(asFavorite) {
    const total = Object.values(prices).reduce((a,b)=>a+b,0);
    if (!total) { showPCBToast('Sélectionnez au moins un composant','⚠️'); return; }

    const name  = (document.getElementById('buildNameInput')?.value || 'Mon Build').trim();
    const perf  = window._perf || {};
    const fd    = new FormData();
    fd.append('action',             'save');
    fd.append('name',               name);
    fd.append('cpu_id',             document.getElementById('inp-cpu').value        || '');
    fd.append('motherboard_id',     document.getElementById('inp-mb').value         || '');
    fd.append('gpu_id',             document.getElementById('inp-gpu').value        || '');
    fd.append('ram_id',             document.getElementById('inp-ram').value        || '');
    fd.append('nvme_id',            document.getElementById('inp-nvme').value       || '');
    fd.append('psu_id',             document.getElementById('inp-psu').value        || '');
    fd.append('total_price',        total);
    fd.append('gaming_score',       perf.gaming        || 0);
    fd.append('streaming_score',    perf.streaming     || 0);
    fd.append('productivity_score', perf.productivity  || 0);
    fd.append('fps_1080',           perf.fps1080       || 0);

    fetch('/pcbuilding/api/save_build.php', {method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
            if (!d.ok) { showPCBToast('Erreur: '+d.error,'❌'); return; }
            const buildId = d.id;
            if (asFavorite) {
                const fd2 = new FormData();
                fd2.append('action',   'toggle_favorite');
                fd2.append('build_id', buildId);
                fetch('/pcbuilding/api/save_build.php',{method:'POST',body:fd2});
            }
            showPCBToast(asFavorite ? 'Build ajouté aux favoris ★' : 'Build sauvegardé !', '✅');
        });
}

function showPCBToast(msg, icon) {
    const wrap = document.getElementById('toastContainer');
    if (!wrap) return;
    const t = document.createElement('div');
    t.className = 'dyn-toast';
    t.innerHTML = `<span class="dyn-toast-icon">${icon}</span><div class="dyn-toast-body"><div class="dyn-toast-title">${msg}</div></div>`;
    wrap.appendChild(t);
    setTimeout(()=>{t.style.transition='opacity .4s';t.style.opacity='0';setTimeout(()=>t.remove(),400);},3000);
}

/* ── BUILD SUGGESTIONS ──────────────────────────────────── */
const STEP_COMPS = <?= json_encode($allStepComps) ?>;

function pickForStrategy(items, strategy) {
    if (!items.length) return null;
    const sorted = [...items].sort((a, b) => a.prix - b.prix);
    if (strategy === 'budget')   return sorted[0];
    if (strategy === 'highend')  return sorted[sorted.length - 1];
    return sorted[Math.floor((sorted.length - 1) / 2)];
}

function sugTotal(strategy) {
    return STEP_COMPS.reduce((sum, items) => {
        const c = pickForStrategy(items, strategy);
        return sum + (c ? c.prix : 0);
    }, 0);
}

function applySuggestion(strategy) {
    STEP_COMPS.forEach((items, stepIdx) => {
        const comp = pickForStrategy(items, strategy);
        if (!comp) return;

        // Update card visual
        document.querySelectorAll('#panel-' + stepIdx + ' .pcb-card').forEach(c => c.classList.remove('selected'));
        const card = document.getElementById('card-' + stepIdx + '-' + comp.id);
        if (card) card.classList.add('selected');

        // Update state
        selections[stepIdx] = comp.id;
        prices[stepIdx]     = comp.prix;
        extraInfo[stepIdx]  = comp.extra || {};
        document.getElementById(STEPS[stepIdx].inp).value = comp.id;

        // Update step nav
        const navBtn = document.getElementById('step-nav-' + stepIdx);
        navBtn.classList.add('done');
        navBtn.classList.remove('active');
        document.getElementById('nav-val-' + stepIdx).textContent = comp.nom;

        // Update summary row
        const row = document.getElementById('sum-row-' + stepIdx);
        row.classList.add('filled');
        document.getElementById('sum-name-'  + stepIdx).textContent = comp.nom;
        document.getElementById('sum-price-' + stepIdx).textContent = formatPrice(comp.prix) + ' DH';

        if (stepIdx === CPU_IDX) sockets.cpu = comp.socket;
        if (stepIdx === MB_IDX)  sockets.mb  = comp.socket;
    });

    updateTotal();
    checkCompatibility();
    updatePerformance();
    highlightCompat();
    goToStep(0);

    const labels = { budget: 'Budget Gaming', midrange: 'Mid-Range', highend: 'High-End' };
    showPCBToast('Build ' + (labels[strategy] || strategy) + ' appliqué !', '✅');
}

/* ── BUDGET PICKER ──────────────────────────────────────── */
// Allocation ratios per component (must sum to 1)
const BUDGET_RATIOS = {
    0: 0.20,  // CPU
    1: 0.15,  // Motherboard
    2: 0.35,  // GPU
    3: 0.10,  // RAM
    4: 0.10,  // NVMe
    5: 0.10,  // PSU
};

function applyBudget() {
    const budgetDH = parseInt(document.getElementById('budgetInput').value);
    if (!budgetDH || budgetDH < 500) {
        showPCBToast('Entrez un budget minimum de 500 DH', '⚠️');
        return;
    }

    STEP_COMPS.forEach((items, stepIdx) => {
        if (!items.length) return;
        const alloc  = budgetDH * BUDGET_RATIOS[stepIdx];
        const sorted = [...items].sort((a, b) => a.prix - b.prix);

        // Best item within allocation; fall back to cheapest if nothing fits
        let comp = sorted[0];
        for (const item of sorted) {
            if (item.prix <= alloc) comp = item;
        }

        // Direct DOM update (same pattern as applySuggestion)
        document.querySelectorAll('#panel-' + stepIdx + ' .pcb-card').forEach(c => c.classList.remove('selected'));
        const card = document.getElementById('card-' + stepIdx + '-' + comp.id);
        if (card) card.classList.add('selected');

        selections[stepIdx] = comp.id;
        prices[stepIdx]     = comp.prix;
        extraInfo[stepIdx]  = comp.extra || {};
        document.getElementById(STEPS[stepIdx].inp).value = comp.id;

        const navBtn = document.getElementById('step-nav-' + stepIdx);
        navBtn.classList.add('done');
        navBtn.classList.remove('active');
        document.getElementById('nav-val-' + stepIdx).textContent = comp.nom;

        const row = document.getElementById('sum-row-' + stepIdx);
        row.classList.add('filled');
        document.getElementById('sum-name-'  + stepIdx).textContent = comp.nom;
        document.getElementById('sum-price-' + stepIdx).textContent = formatPrice(comp.prix) + ' DH';

        if (stepIdx === CPU_IDX) sockets.cpu = comp.socket;
        if (stepIdx === MB_IDX)  sockets.mb  = comp.socket;
    });

    updateTotal();
    checkCompatibility();
    updatePerformance();
    highlightCompat();
    goToStep(0);
    showPCBToast('Build généré pour ' + formatPrice(budgetDH) + ' DH !', '💰');
}

// Compute and display suggestion prices on page load
(function initSugPrices() {
    ['budget', 'midrange', 'highend'].forEach(s => {
        const el = document.getElementById('sug-price-' + s);
        if (el) el.textContent = formatPrice(sugTotal(s)) + ' DH';
    });
})();

// ── AUTO-SELECT from AI chat recommendation ───────────────
(function applyAIPreselect() {
    const preselect = <?= json_encode($aiPreselect) ?>;
    const entries   = Object.entries(preselect);
    if (!entries.length) return;

    entries.forEach(([stepIdx, compId]) => {
        stepIdx = parseInt(stepIdx);
        compId  = parseInt(compId);
        const items = STEP_COMPS[stepIdx] || [];
        const comp  = items.find(c => c.id === compId);
        if (!comp) return;

        const card   = document.getElementById('card-' + stepIdx + '-' + compId);
        const socket = card ? card.dataset.socket : (comp.socket || '');
        selectComponent(stepIdx, compId, comp.prix, comp.nom, socket, comp.extra || {}, true);
    });

    goToStep(0);
    showPCBToast('Build TechBot appliqué automatiquement ! ⚡', '🤖');
})();
</script>

<?php include "layout/footer.php"; ?>
