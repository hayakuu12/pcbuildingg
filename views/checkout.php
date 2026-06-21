<?php
session_start();
require_once "../config/database.php";

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$db       = Database::getConnection();
$subtotal = 0;
$cartItems = [];

$ids          = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt         = $db->prepare("SELECT id, nom, prix FROM produits WHERE id IN ($placeholders)");
$stmt->execute($ids);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
    $qte         = (int)$_SESSION['cart'][$p['id']];
    $cartItems[] = ['nom' => $p['nom'], 'prix' => (float)$p['prix'], 'qte' => $qte];
    $subtotal   += $p['prix'] * $qte;
}

$activeCoupon = $_SESSION['coupon'] ?? null;
$discount     = $activeCoupon ? (float)$activeCoupon['discount'] : 0;
?>
<?php include "layout/header.php"; ?>

<section class="checkout-container">

    <h1>Validation de la commande</h1>

    <form action="confirmation.php" method="POST" class="checkout-form" id="checkoutForm">

        <label>Nom complet</label>
        <input type="text" name="nom" required>

        <label>Téléphone</label>
        <input type="text" name="telephone" required>

        <label>Adresse de livraison</label>
        <textarea name="adresse" required></textarea>

        <label>Ville</label>
        <input type="text" name="ville" required>

        <!-- ── Code promo ── -->
        <div class="pay-divider" style="margin-top:4px;"><span>Code promo</span></div>

        <div class="coupon-box">
            <div class="coupon-input-row">
                <input type="text" id="couponInput"
                       placeholder="Ex: WELCOME10, GAMER20…"
                       value="<?= htmlspecialchars($activeCoupon['code'] ?? '') ?>"
                       autocomplete="off">
                <button type="button" id="couponBtn" onclick="applyCoupon()">Appliquer</button>
            </div>
            <div id="couponMsg" class="coupon-msg <?= $activeCoupon ? 'ok' : '' ?>"
                 style="display:<?= $activeCoupon ? 'flex' : 'none' ?>;">
                <?php if ($activeCoupon): ?>
                    <span>✓ Code <strong><?= htmlspecialchars($activeCoupon['code']) ?></strong> appliqué — <?= htmlspecialchars($activeCoupon['label']) ?></span>
                    <button type="button" class="coupon-remove" onclick="removeCoupon()">✕</button>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Récapitulatif commande ── -->
        <div class="pay-divider"><span>Récapitulatif</span></div>

        <div class="order-recap">
            <?php foreach ($cartItems as $item): ?>
            <div class="recap-row">
                <span><?= htmlspecialchars($item['nom']) ?> <em>×<?= $item['qte'] ?></em></span>
                <span><?= number_format($item['prix'] * $item['qte'], 0, ',', ' ') ?> DH</span>
            </div>
            <?php endforeach; ?>

            <div class="recap-sep"></div>

            <div class="recap-row recap-sub">
                <span>Sous-total</span>
                <span><?= number_format($subtotal, 0, ',', ' ') ?> DH</span>
            </div>

            <div class="recap-row recap-discount" id="discountRow"
                 style="display:<?= $discount > 0 ? 'flex' : 'none' ?>;">
                <span id="discountLabel">Réduction
                    <?= $activeCoupon ? '(' . htmlspecialchars($activeCoupon['label']) . ')' : '' ?>
                </span>
                <span id="discountAmt" style="color:#34d399;">
                    -<?= number_format($discount, 0, ',', ' ') ?> DH
                </span>
            </div>

            <div class="recap-row recap-total">
                <span>Total à payer</span>
                <span id="recapTotal"><?= number_format($subtotal - $discount, 0, ',', ' ') ?> DH</span>
            </div>
        </div>

        <!-- ── Mode de paiement ── -->
        <label>Mode de paiement</label>
        <select name="mode_paiement" id="modePaiement" required>
            <option value="">Choisir</option>
            <option value="Paiement en ligne">Paiement en ligne</option>
            <option value="Paiement à la livraison">Paiement à la livraison + acompte 100 DH</option>
        </select>

        <!-- ── Paiement en ligne ── -->
        <div id="cardSection" class="payment-section">
            <div class="pay-divider"><span>Informations de carte bancaire</span></div>

            <label>Titulaire de la carte</label>
            <input type="text" name="titulaire_carte" id="titulaire_carte" placeholder="NOM PRÉNOM" autocomplete="cc-name">

            <label>Numéro de carte</label>
            <input type="text" name="carte_numero" id="carte_numero" placeholder="0000 0000 0000 0000" maxlength="19" autocomplete="cc-number">

            <div class="card-row">
                <div>
                    <label>Date d'expiration</label>
                    <input type="text" name="carte_expiry" id="carte_expiry" placeholder="MM/AA" maxlength="5" autocomplete="cc-exp">
                </div>
                <div>
                    <label>CVV</label>
                    <input type="text" name="carte_cvv" id="carte_cvv" placeholder="123" maxlength="3" autocomplete="cc-csc">
                </div>
            </div>

            <div class="secure-badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                Paiement sécurisé SSL 256-bit
            </div>
        </div>

        <!-- ── Paiement à la livraison ── -->
        <div id="livraisonSection" class="payment-section">
            <div class="pay-divider"><span>Acompte 100 DH par virement bancaire</span></div>

            <div class="rib-box">
                <p class="rib-title">Effectuez un virement de <strong>100 DH</strong> avant la livraison :</p>
                <div class="rib-row"><span>Banque</span><strong>Attijariwafa Bank</strong></div>
                <div class="rib-row"><span>Bénéficiaire</span><strong>PC Building Store</strong></div>
                <div class="rib-row"><span>RIB</span><strong class="rib-number">007 780 0000123456789012 34</strong></div>
            </div>

            <label>Numéro de reçu / référence du virement</label>
            <input type="text" name="recu_virement" id="recu_virement" placeholder="Ex: VIR-2025-XXXXXX">
        </div>

        <button type="submit" class="btn">Confirmer la commande</button>

    </form>

</section>

<style>
/* ── Existing styles ── */
.payment-section {
    display: none;
    flex-direction: column;
    gap: 16px;
}
.pay-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 4px 0;
}
.pay-divider::before,
.pay-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(224,64,251,.35);
}
.pay-divider span {
    color: var(--pink);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    white-space: nowrap;
}
.card-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.card-row label { display: block; margin-bottom: 6px; }
.secure-badge {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #6ee7b7;
    font-size: 12px;
    font-weight: 600;
}
.rib-box {
    background: rgba(224,64,251,.07);
    border: 1px solid rgba(224,64,251,.3);
    border-radius: 12px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.rib-title { color: #ccc; font-size: 14px; margin-bottom: 4px; }
.rib-title strong { color: var(--pink); }
.rib-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
    color: #aaa;
    border-bottom: 1px solid rgba(255,255,255,.05);
    padding-bottom: 8px;
}
.rib-row:last-child { border-bottom: none; padding-bottom: 0; }
.rib-row strong { color: white; }
.rib-number { font-family: monospace; font-size: 15px; letter-spacing: 1px; }

/* ── Coupon ── */
.coupon-box {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.coupon-input-row {
    display: flex;
    gap: 10px;
}
.coupon-input-row input {
    flex: 1;
    background: #0d1424;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 10px;
    padding: 11px 14px;
    color: white;
    font-size: 14px;
    font-family: monospace;
    letter-spacing: 1px;
    text-transform: uppercase;
    transition: border-color .2s;
}
.coupon-input-row input:focus {
    outline: none;
    border-color: rgba(124,58,237,.6);
}
#couponBtn {
    padding: 11px 22px;
    background: linear-gradient(135deg, #7c3aed, #e040fb);
    border: none;
    border-radius: 10px;
    color: white;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    white-space: nowrap;
    transition: opacity .2s;
}
#couponBtn:disabled { opacity: .5; cursor: not-allowed; }
.coupon-msg {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    padding: 10px 14px;
    border-radius: 10px;
    background: rgba(52,211,153,.08);
    border: 1px solid rgba(52,211,153,.25);
    color: #34d399;
    gap: 10px;
}
.coupon-msg.err {
    background: rgba(248,113,113,.08);
    border-color: rgba(248,113,113,.25);
    color: #f87171;
}
.coupon-remove {
    background: none;
    border: none;
    color: #64748b;
    cursor: pointer;
    font-size: 14px;
    padding: 0 4px;
    flex-shrink: 0;
    transition: color .2s;
}
.coupon-remove:hover { color: #f87171; }

/* ── Récapitulatif ── */
.order-recap {
    background: rgba(13,20,36,.7);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 14px;
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.recap-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    font-size: 13px;
    color: #94a3b8;
    gap: 12px;
}
.recap-row em {
    font-style: normal;
    font-size: 11px;
    color: #475569;
    margin-left: 4px;
}
.recap-row span:last-child { white-space: nowrap; }
.recap-sep {
    height: 1px;
    background: rgba(255,255,255,.06);
    margin: 2px 0;
}
.recap-sub { color: #cbd5e1; }
.recap-discount { color: #34d399; }
.recap-total {
    color: white;
    font-size: 16px;
    font-weight: 800;
    padding-top: 6px;
    border-top: 1px solid rgba(255,255,255,.1);
    margin-top: 2px;
}
</style>

<script>
const subtotalVal = <?= (float)$subtotal ?>;

function fmtPrice(n) {
    return Math.round(n).toLocaleString('fr-FR');
}

function updateRecap(discount, label) {
    const total = Math.max(0, subtotalVal - discount);
    const row   = document.getElementById('discountRow');
    if (discount > 0) {
        document.getElementById('discountAmt').textContent   = '-' + fmtPrice(discount) + ' DH';
        document.getElementById('discountLabel').textContent = 'Réduction (' + label + ')';
        row.style.display = 'flex';
    } else {
        row.style.display = 'none';
    }
    document.getElementById('recapTotal').textContent = fmtPrice(total) + ' DH';
}

function applyCoupon() {
    const code = document.getElementById('couponInput').value.trim().toUpperCase();
    if (!code) return;

    const btn = document.getElementById('couponBtn');
    const msg = document.getElementById('couponMsg');
    btn.disabled    = true;
    btn.textContent = '…';

    const fd = new FormData();
    fd.append('code',  code);
    fd.append('total', subtotalVal);

    fetch('/pcbuilding/api/apply_coupon.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            btn.disabled    = false;
            btn.textContent = 'Appliquer';
            msg.style.display = 'flex';
            if (d.ok) {
                msg.className = 'coupon-msg ok';
                msg.innerHTML = '<span>✓ Code <strong>' + code + '</strong> appliqué — ' + d.label + '</span>'
                              + '<button type="button" class="coupon-remove" onclick="removeCoupon()">✕</button>';
                updateRecap(d.discount, d.label);
            } else {
                msg.className = 'coupon-msg err';
                msg.innerHTML = '<span>✕ ' + d.error + '</span>';
                msg.querySelector('.coupon-remove') && msg.querySelector('.coupon-remove').remove();
            }
        })
        .catch(() => {
            btn.disabled    = false;
            btn.textContent = 'Appliquer';
            msg.className = 'coupon-msg err';
            msg.innerHTML = '<span>✕ Erreur réseau, réessayez.</span>';
            msg.style.display = 'flex';
        });
}

function removeCoupon() {
    const fd = new FormData();
    fd.append('action', 'remove');
    fetch('/pcbuilding/api/apply_coupon.php', { method: 'POST', body: fd }).catch(() => {});

    document.getElementById('couponInput').value  = '';
    document.getElementById('couponMsg').style.display = 'none';
    updateRecap(0, '');
}

// Allow pressing Enter in the coupon field
document.getElementById('couponInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); applyCoupon(); }
});

/* ── Payment method toggle ── */
const modeSelect  = document.getElementById('modePaiement');
const cardSection = document.getElementById('cardSection');
const livSection  = document.getElementById('livraisonSection');

const cardFields = ['titulaire_carte', 'carte_numero', 'carte_expiry', 'carte_cvv'];
const livFields  = ['recu_virement'];

function setRequired(ids, flag) {
    ids.forEach(id => {
        const el = document.getElementById(id);
        if (el) flag ? el.setAttribute('required', '') : el.removeAttribute('required');
    });
}

modeSelect.addEventListener('change', function () {
    cardSection.style.display = 'none';
    livSection.style.display  = 'none';
    setRequired(cardFields, false);
    setRequired(livFields,  false);

    if (this.value === 'Paiement en ligne') {
        cardSection.style.display = 'flex';
        setRequired(cardFields, true);
    } else if (this.value === 'Paiement à la livraison') {
        livSection.style.display = 'flex';
        setRequired(livFields, true);
    }
});

document.getElementById('carte_numero').addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '').slice(0, 16);
    this.value = v.match(/.{1,4}/g)?.join(' ') ?? v;
});

document.getElementById('carte_expiry').addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '').slice(0, 4);
    if (v.length >= 3) v = v.slice(0, 2) + '/' + v.slice(2);
    this.value = v;
});

document.getElementById('carte_cvv').addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 3);
});
</script>

<?php include "layout/footer.php"; ?>
