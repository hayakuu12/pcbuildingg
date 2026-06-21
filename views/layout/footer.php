<footer>
    <p>© 2026 PC Building - Tous les droits réservés</p>
</footer>

<!-- Page loading bar -->
<div id="pageBar"></div>

<!-- Scroll to top -->
<button id="scrollTopBtn" aria-label="Retour en haut">↑</button>

<!-- Toast container -->
<div id="toastContainer"></div>

<!-- Dynamic notifications container (bottom-left) -->
<div id="dynNotifContainer" style="position:fixed;bottom:80px;left:20px;display:flex;flex-direction:column-reverse;gap:10px;z-index:800;pointer-events:none;max-width:320px;"></div>

<!-- ── SPIN WHEEL BUTTON ──────────────────────────────────── -->
<?php
require_once __DIR__ . '/../../config/seasonal.php';
if (!isset($db)) { require_once __DIR__ . '/../../config/database.php'; $db = Database::getConnection(); }
$_wheelSeason = getWheelSeason();
if (isset($_SESSION['user_id']) && isWheelActiveDB($db)):
    if ($_wheelSeason === 'christmas')      { $wheelEmoji = '🎄'; $wheelTitle = 'Roue de Noël !'; }
    elseif ($_wheelSeason === 'ramadan')    { $wheelEmoji = '🌙'; $wheelTitle = 'Roue du Ramadan !'; }
    else                                    { $wheelEmoji = '🎡'; $wheelTitle = 'Roue des Récompenses !'; }
?>
<button id="spinWheelBtn" onclick="openSpinModal()" title="<?= htmlspecialchars($wheelTitle) ?>"><?= $wheelEmoji ?></button>
<?php endif; ?>

<!-- ── SPIN WHEEL MODAL ──────────────────────────────────── -->
<div id="spinModal" style="display:none;">
    <div class="spin-backdrop" onclick="closeSpinModal()"></div>
    <div class="spin-container">
        <button class="spin-close" onclick="closeSpinModal()">✕</button>
        <div class="spin-header">
            <div class="spin-title">
                <?php if (isset($_wheelSeason) && $_wheelSeason === 'christmas'): ?>🎄 Roue de Noël
                <?php elseif (isset($_wheelSeason) && $_wheelSeason === 'ramadan'): ?>🌙 Roue du Ramadan
                <?php else: ?>Roue des Récompenses<?php endif; ?>
            </div>
            <div class="spin-subtitle">1 tour gratuit par jour !</div>
        </div>
        <div class="spin-wheel-wrap">
            <canvas id="spinCanvas" width="320" height="320"></canvas>
            <div class="spin-pointer">▼</div>
        </div>
        <div id="spinResult" style="display:none;"></div>
        <button id="spinBtn" class="btn" style="width:100%;margin-top:20px;padding:14px;font-size:15px;" onclick="doSpin()">
            🎡 Tourner !
        </button>
        <p id="spinMsg" style="text-align:center;font-size:12px;color:#475569;margin-top:10px;"></p>
    </div>
</div>

<!-- ── COUPON BAR (show active offer) ───────────────────── -->
<div id="couponBar" style="display:none;position:fixed;bottom:70px;left:50%;transform:translateX(-50%);z-index:800;background:linear-gradient(135deg,rgba(124,58,237,.92),rgba(224,64,251,.92));backdrop-filter:blur(12px);padding:10px 20px;border-radius:50px;font-size:13px;font-weight:700;color:white;box-shadow:0 8px 30px rgba(124,58,237,.4);cursor:pointer;white-space:nowrap;" onclick="this.style.display='none'">
    🏷️ Utilisez <strong id="couponBarCode"></strong> — <span id="couponBarDesc"></span> &nbsp;✕
</div>

<style>
/* Spin button */
#spinWheelBtn {
    position: fixed;
    bottom: 90px;
    right: 24px;
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7c3aed, #e040fb);
    border: none;
    font-size: 26px;
    cursor: pointer;
    z-index: 700;
    box-shadow: 0 6px 24px rgba(124,58,237,.5);
    transition: .25s;
    animation: spin-pulse 3s ease-in-out infinite;
}
#spinWheelBtn:hover { transform: scale(1.15); }
@keyframes spin-pulse {
    0%,80%,100% { box-shadow: 0 6px 24px rgba(124,58,237,.5); }
    40%          { box-shadow: 0 6px 36px rgba(224,64,251,.8); }
}

/* Modal */
.spin-backdrop {
    position: fixed; inset: 0;
    background: rgba(0,0,0,.75);
    backdrop-filter: blur(6px);
    z-index: 900;
}
.spin-container {
    position: fixed;
    top: 50%; left: 50%;
    transform: translate(-50%,-50%);
    z-index: 901;
    background: linear-gradient(180deg, #0e1222, #080c18);
    border: 1px solid rgba(168,85,247,.3);
    border-radius: 24px;
    padding: 28px;
    width: 380px;
    max-width: 96vw;
    box-shadow: 0 30px 80px rgba(0,0,0,.6), 0 0 60px rgba(124,58,237,.2);
}
.spin-close {
    position: absolute; top: 14px; right: 16px;
    background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.1);
    color: #64748b; width: 30px; height: 30px; border-radius: 50%;
    font-size: 13px; cursor: pointer; transition: .2s;
}
.spin-close:hover { color: white; background: rgba(255,255,255,.12); }
.spin-header { text-align: center; margin-bottom: 20px; }
.spin-title {
    font-family: 'Orbitron', sans-serif;
    font-size: 18px; font-weight: 900;
    background: linear-gradient(135deg, #fff, #a855f7);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    margin-bottom: 4px;
}
.spin-subtitle { font-size: 12px; color: #64748b; }
.spin-wheel-wrap { position: relative; display: flex; justify-content: center; margin-bottom: 10px; }
.spin-pointer {
    position: absolute; top: -8px; left: 50%;
    transform: translateX(-50%);
    font-size: 22px; color: white;
    filter: drop-shadow(0 0 8px rgba(224,64,251,.8));
    z-index: 10;
}
#spinResult {
    background: rgba(56,189,248,.08);
    border: 1px solid rgba(56,189,248,.25);
    border-radius: 14px; padding: 16px 20px; text-align: center;
    margin-top: 12px; animation: fadeIn .4s ease;
}
.spin-reward-emoji { font-size: 36px; margin-bottom: 8px; }
.spin-reward-label { font-size: 18px; font-weight: 800; color: white; margin-bottom: 6px; }
.spin-reward-coupon { font-family: monospace; font-size: 20px; color: #38bdf8; font-weight: 800; letter-spacing: 2px; background: rgba(56,189,248,.1); border: 1px dashed rgba(56,189,248,.4); border-radius: 8px; padding: 6px 14px; display: inline-block; margin-top: 4px; cursor:pointer; }

/* Dynamic notification toast */
.dyn-toast {
    background: rgba(13,17,32,.95);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 14px;
    padding: 12px 16px;
    display: flex; align-items: center; gap: 12px;
    max-width: 300px;
    box-shadow: 0 8px 28px rgba(0,0,0,.5);
    animation: toastIn .35s ease;
    position: relative;
    cursor: pointer;
}
.dyn-toast-icon { font-size: 20px; flex-shrink: 0; }
.dyn-toast-body { flex: 1; min-width: 0; }
.dyn-toast-title { font-size: 12px; font-weight: 700; color: white; margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dyn-toast-msg   { font-size: 11px; color: #64748b; }
@keyframes toastIn { from { opacity:0; transform:translateX(30px); } to { opacity:1; transform:translateX(0); } }
</style>

<!-- ── AI CHAT WIDGET ─────────────────────────────────────── -->
<button id="chatBtn" onclick="ChatWidget.toggle()" title="Assistant IA — TechBot" aria-label="Ouvrir le chat IA">💬</button>

<div id="chatWidget" role="dialog" aria-label="TechBot — Assistant IA">
    <div class="chat-header">
        <div class="chat-avatar">🤖</div>
        <div class="chat-header-info">
            <div class="chat-header-name">TECHBOT</div>
            <div class="chat-header-status">
                <span class="chat-status-dot"></span>
                Assistant PC Building
            </div>
        </div>
        <button class="chat-close-btn" onclick="ChatWidget.toggle()" aria-label="Fermer">✕</button>
    </div>
    <div id="chatMessages" class="chat-messages"></div>
    <div class="chat-input-area">
        <input type="text" id="chatInput" placeholder="Posez votre question PC…" maxlength="500" autocomplete="off">
        <button id="chatSendBtn" onclick="ChatWidget.send()" aria-label="Envoyer">➤</button>
    </div>
</div>

<script src="/pcbuilding/public/js/main.js"></script>
<script src="/pcbuilding/public/js/chat.js"></script>

<script>
/* ── SPIN WHEEL ─────────────────────────────────────────── */
let spinRewards = [];
let spinning    = false;
let canSpin     = false;

function openSpinModal() {
    document.getElementById('spinModal').style.display = 'block';
    if (!spinRewards.length) loadSpinData();
}
function closeSpinModal() {
    document.getElementById('spinModal').style.display = 'none';
}

function loadSpinData() {
    fetch('/pcbuilding/api/spin_wheel.php')
        .then(r => r.json())
        .then(d => {
            spinRewards = d.rewards || [];
            canSpin     = d.can_spin || false;
            drawWheel();
            const btn = document.getElementById('spinBtn');
            const msg = document.getElementById('spinMsg');
            if (!canSpin) {
                btn.disabled = true;
                btn.style.opacity = '.4';
                msg.textContent = 'Vous avez déjà tourné aujourd\'hui. Revenez demain !';
            }
        });
}

function drawWheel() {
    const canvas = document.getElementById('spinCanvas');
    if (!canvas || !spinRewards.length) return;
    const ctx    = canvas.getContext('2d');
    const cx     = canvas.width  / 2;
    const cy     = canvas.height / 2;
    const r      = cx - 10;
    const slice  = (2 * Math.PI) / spinRewards.length;

    ctx.clearRect(0, 0, canvas.width, canvas.height);

    spinRewards.forEach((reward, i) => {
        const start = slice * i - Math.PI / 2;
        const end   = start + slice;

        // Segment
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, r, start, end);
        ctx.closePath();
        ctx.fillStyle = reward.color || '#38bdf8';
        ctx.fill();
        ctx.strokeStyle = 'rgba(0,0,0,.4)';
        ctx.lineWidth   = 2;
        ctx.stroke();

        // Label
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(start + slice / 2);
        ctx.textAlign    = 'right';
        ctx.fillStyle    = 'rgba(255,255,255,.95)';
        ctx.font         = 'bold 11px Rajdhani, sans-serif';
        ctx.shadowColor  = 'rgba(0,0,0,.5)';
        ctx.shadowBlur   = 3;
        const txt = (reward.emoji || '') + ' ' + reward.label;
        ctx.fillText(txt, r - 12, 4);
        ctx.restore();
    });

    // Center circle
    ctx.beginPath();
    ctx.arc(cx, cy, 22, 0, 2 * Math.PI);
    ctx.fillStyle   = '#0e1222';
    ctx.strokeStyle = 'rgba(168,85,247,.5)';
    ctx.lineWidth   = 2;
    ctx.fill();
    ctx.stroke();
    ctx.fillStyle   = '#a855f7';
    ctx.font        = 'bold 16px sans-serif';
    ctx.textAlign   = 'center';
    ctx.textBaseline= 'middle';
    ctx.fillText('🎯', cx, cy);
}

function doSpin() {
    if (spinning || !canSpin) return;
    spinning = true;
    document.getElementById('spinBtn').disabled = true;
    document.getElementById('spinResult').style.display = 'none';

    const fd = new FormData();
    fetch('/pcbuilding/api/spin_wheel.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (!d.ok) {
                document.getElementById('spinMsg').textContent = d.error === 'already_spun' ? 'Déjà tourné aujourd\'hui !' : (d.error || 'Erreur');
                spinning = false;
                return;
            }
            animateWheel(d.reward, d.coupon);
        })
        .catch(() => { spinning = false; });
}

function animateWheel(reward, coupon) {
    const canvas = document.getElementById('spinCanvas');
    const ctx    = canvas.getContext('2d');
    const cx     = canvas.width / 2;
    const cy     = canvas.height / 2;
    const slice  = (2 * Math.PI) / spinRewards.length;
    const idx    = spinRewards.findIndex(r => r.id == reward.id);
    const targetAngle = -(slice * idx + slice / 2) + Math.PI / 2;
    const spins  = 5 * 2 * Math.PI;
    const total  = spins + targetAngle + 2 * Math.PI * 2;
    let   current = 0;
    let   start   = null;
    const dur     = 4000;

    function frame(ts) {
        if (!start) start = ts;
        const elapsed = ts - start;
        const progress = Math.min(elapsed / dur, 1);
        const ease  = 1 - Math.pow(1 - progress, 4);
        current = total * ease;

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(current);
        ctx.translate(-cx, -cy);

        const r2 = cx - 10;
        spinRewards.forEach((rw, i) => {
            const s = slice * i - Math.PI / 2;
            const e = s + slice;
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, r2, s, e);
            ctx.closePath();
            ctx.fillStyle = rw.color || '#38bdf8';
            ctx.fill();
            ctx.strokeStyle = 'rgba(0,0,0,.4)';
            ctx.lineWidth = 2;
            ctx.stroke();
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(s + slice / 2);
            ctx.textAlign = 'right';
            ctx.fillStyle = 'rgba(255,255,255,.95)';
            ctx.font = 'bold 11px Rajdhani, sans-serif';
            ctx.fillText((rw.emoji || '') + ' ' + rw.label, r2 - 12, 4);
            ctx.restore();
        });

        ctx.restore();
        // Center
        ctx.beginPath();
        ctx.arc(cx, cy, 22, 0, 2 * Math.PI);
        ctx.fillStyle = '#0e1222'; ctx.strokeStyle = 'rgba(168,85,247,.5)'; ctx.lineWidth = 2;
        ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#a855f7'; ctx.font = 'bold 16px sans-serif';
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText('🎯', cx, cy);

        if (progress < 1) {
            requestAnimationFrame(frame);
        } else {
            showSpinResult(reward, coupon);
            spinning = false;
            canSpin  = false;
        }
    }
    requestAnimationFrame(frame);
}

function showSpinResult(reward, coupon) {
    const el = document.getElementById('spinResult');
    let html = `<div class="spin-reward-emoji">${reward.emoji || '🎁'}</div>
                <div class="spin-reward-label">Félicitations ! ${reward.label}</div>`;
    if (coupon) {
        html += `<div style="font-size:12px;color:#94a3b8;margin-bottom:8px;">Votre code :</div>
                 <div class="spin-reward-coupon" onclick="navigator.clipboard.writeText('${coupon}');showToast('Code copié !','✅')">${coupon}</div>
                 <div style="font-size:11px;color:#475569;margin-top:8px;">Cliquez pour copier. Valable 1 fois.</div>`;
    }
    el.innerHTML = html;
    el.style.display = 'block';
    document.getElementById('spinMsg').textContent = 'Revenez demain pour un nouveau tour !';
}

/* ── DYNAMIC NOTIFICATIONS ──────────────────────────────── */
const firstNames  = ['Karim','Sofia','Mehdi','Nadia','Youssef','Amina','Omar','Fatima','Amine','Layla'];
const purchaseMsgs = ['vient d\'acheter', 'a commandé', 'vient d\'acquérir'];

function randomName() { return firstNames[Math.floor(Math.random()*firstNames.length)]; }

function showDynToast(icon, title, msg) {
    const wrap = document.getElementById('dynNotifContainer');
    if (!wrap) return;
    const t = document.createElement('div');
    t.className = 'dyn-toast';
    t.style.pointerEvents = 'all';
    t.innerHTML = `<span class="dyn-toast-icon">${icon}</span>
                   <div class="dyn-toast-body">
                       <div class="dyn-toast-title">${title}</div>
                       <div class="dyn-toast-msg">${msg}</div>
                   </div>`;
    t.onclick = () => { t.style.opacity='0'; setTimeout(()=>t.remove(),300); };
    wrap.appendChild(t);
    setTimeout(() => { t.style.transition='opacity .4s'; t.style.opacity='0'; setTimeout(()=>t.remove(),400); }, 5000);
}

function loadAndShowNotif() {
    fetch('/pcbuilding/api/notifications.php')
        .then(r => r.json())
        .then(d => {
            if (!d.ok) return;
            const events = [];

            // Recent purchases
            if (d.recent_purchases && d.recent_purchases.length) {
                d.recent_purchases.slice(0,3).forEach(p => {
                    events.push({icon:'🛒', title: (p.prenom||randomName())+' '+purchaseMsgs[0], msg: p.product_name});
                });
            } else {
                events.push({icon:'🛒', title:randomName()+' vient d\'acheter', msg:'un produit High Tech'});
            }

            // Low stock
            if (d.low_stock && d.low_stock.length) {
                d.low_stock.forEach(p => {
                    events.push({icon:'⚠️', title:'Stock faible !', msg:p.nom+' — seulement '+p.stock+' restant(s)'});
                });
            }

            // Viewing
            if (d.viewing && d.viewing.length) {
                const v = d.viewing[Math.floor(Math.random()*d.viewing.length)];
                const n = 2 + Math.floor(Math.random()*6);
                events.push({icon:'👁️', title:n+' personnes consultent', msg:v.nom});
            }

            if (events.length) {
                const e = events[Math.floor(Math.random()*events.length)];
                showDynToast(e.icon, e.title, e.msg);
            }
        })
        .catch(()=>{});
}

// Show notification after 4s, then every 35 seconds
setTimeout(loadAndShowNotif, 4000);
setInterval(loadAndShowNotif, 35000);

/* ── COUPON BAR ─────────────────────────────────────────── */
const coupons = [
    {code:'WELCOME10', desc:'10% sur votre première commande'},
    {code:'GAMER20',   desc:'20% pour les gamers (min 2000 DH)'},
    {code:'FREEDELIVERY', desc:'Livraison gratuite'},
];
const cb    = document.getElementById('couponBar');
const cbKey = 'couponBarDismissed';
if (cb && !sessionStorage.getItem(cbKey)) {
    const c = coupons[Math.floor(Math.random()*coupons.length)];
    document.getElementById('couponBarCode').textContent = c.code;
    document.getElementById('couponBarDesc').textContent = c.desc;
    setTimeout(() => {
        cb.style.display = 'block';
        cb.onclick = () => { cb.style.display='none'; sessionStorage.setItem(cbKey,'1'); };
    }, 8000);
}
</script>
</body>
</html>
