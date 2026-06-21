/* ═══════════════════════════════════════════════════════════
   TECHBOT — AI Chat Widget
═══════════════════════════════════════════════════════════ */

const ChatWidget = (() => {
    let history  = [];
    let isOpen   = false;
    let isTyping = false;

    const WELCOME = 'Bonjour ! Je suis TechBot 🤖, votre assistant PC building. Posez-moi vos questions sur les composants, la compatibilité, ou dites-moi votre budget et je vous proposerai un build complet depuis notre catalogue !';

    const COMPONENT_LABELS = {
        cpu: 'Processeur', motherboard: 'Carte mère',
        gpu: 'GPU', ram: 'RAM', nvme: 'SSD NVMe', psu: 'Alimentation',
    };

    function init() {
        const input = document.getElementById('chatInput');
        if (input) {
            input.addEventListener('keydown', e => {
                if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); }
            });
        }
    }

    function toggle() {
        isOpen = !isOpen;
        const widget = document.getElementById('chatWidget');
        const btn    = document.getElementById('chatBtn');
        if (!widget) return;

        if (isOpen) {
            widget.classList.add('chat-open');
            btn.classList.add('chat-btn-active');
            if (document.getElementById('chatMessages').querySelectorAll('.chat-msg').length === 0) {
                appendMessage('bot', escHtml(WELCOME));
            }
            setTimeout(() => {
                const input = document.getElementById('chatInput');
                if (input) input.focus();
            }, 300);
        } else {
            widget.classList.remove('chat-open');
            btn.classList.remove('chat-btn-active');
        }
    }

    function send() {
        if (isTyping) return;
        const input = document.getElementById('chatInput');
        const text  = input.value.trim();
        if (!text) return;

        input.value = '';
        appendMessage('user', escHtml(text));
        showTyping();

        fetch('/pcbuilding/api/chat.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ message: text, history }),
        })
        .then(r => r.json())
        .then(d => {
            removeTyping();
            console.log('[TechBot] has_build:', !!d.build, '| keys:', Object.keys(d));
            if (d.error) {
                appendMessage('bot', '⚠️ ' + escHtml(d.error));
                return;
            }

            history.push({ role: 'user',      content: text });
            history.push({ role: 'assistant', content: d.reply });
            if (history.length > 20) history = history.slice(-20);

            appendMessage('bot', formatReply(d.reply));

            if (d.build) {
                appendBuildCard(d.build);
            }
        })
        .catch(() => {
            removeTyping();
            appendMessage('bot', '⚠️ Erreur de connexion. Vérifiez votre réseau et réessayez.');
        });
    }

    function appendMessage(role, html) {
        const msgs = document.getElementById('chatMessages');
        if (!msgs) return;
        const div = document.createElement('div');
        div.className = 'chat-msg ' + role;
        div.innerHTML = `<div class="chat-bubble">${html}</div>`;
        msgs.appendChild(div);
        msgs.scrollTop = msgs.scrollHeight;
    }

    function appendBuildCard(build) {
        const msgs = document.getElementById('chatMessages');
        if (!msgs) return;

        const keys  = ['cpu', 'motherboard', 'gpu', 'ram', 'nvme', 'psu'];
        const total = build._total || 0;

        let rows = '';
        keys.forEach(k => {
            const comp = build[k];
            if (!comp) return;
            const label = COMPONENT_LABELS[k] || k.toUpperCase();
            rows += `
            <div class="build-card-row">
                <span class="build-card-type">${label}</span>
                <span class="build-card-name">${escHtml(comp.nom)}</span>
                <span class="build-card-price">${comp.prix.toLocaleString('fr-FR')} DH</span>
            </div>`;
        });

        const card = document.createElement('div');
        card.className = 'chat-build-card';
        card.innerHTML = `
            <div class="build-card-header">
                <span>⚡ Build Recommandé</span>
                <span class="build-card-total">${total.toLocaleString('fr-FR')} DH</span>
            </div>
            <div class="build-card-rows">${rows}</div>
            <button class="build-card-btn">🔧 Appliquer ce build</button>`;

        card.querySelector('.build-card-btn').addEventListener('click', () => applyBuild(build));

        msgs.appendChild(card);
        msgs.scrollTop = msgs.scrollHeight;
    }

    function applyBuild(build) {
        const STEP_KEYS = ['cpu', 'motherboard', 'gpu', 'ram', 'nvme', 'psu'];

        // If on pc_builder.php, apply directly without leaving the page
        if (typeof STEP_COMPS !== 'undefined' && typeof selections !== 'undefined') {
            STEP_COMPS.forEach((items, stepIdx) => {
                const key  = STEP_KEYS[stepIdx];
                const comp = build[key];
                if (!comp) return;

                const found = items.find(c => c.id === comp.id);
                if (!found) return;

                document.querySelectorAll('#panel-' + stepIdx + ' .pcb-card').forEach(c => c.classList.remove('selected'));
                const cardEl = document.getElementById('card-' + stepIdx + '-' + found.id);
                if (cardEl) cardEl.classList.add('selected');

                selections[stepIdx] = found.id;
                prices[stepIdx]     = found.prix;
                extraInfo[stepIdx]  = found.extra || {};
                document.getElementById(STEPS[stepIdx].inp).value = found.id;

                const navBtn = document.getElementById('step-nav-' + stepIdx);
                if (navBtn) {
                    navBtn.classList.add('done');
                    navBtn.classList.remove('active');
                    document.getElementById('nav-val-' + stepIdx).textContent = found.nom;
                }

                const sumRow = document.getElementById('sum-row-' + stepIdx);
                if (sumRow) {
                    sumRow.classList.add('filled');
                    document.getElementById('sum-name-'  + stepIdx).textContent = found.nom;
                    document.getElementById('sum-price-' + stepIdx).textContent = found.prix.toLocaleString('fr-FR') + ' DH';
                }

                if (stepIdx === 0) sockets.cpu = found.socket;
                if (stepIdx === 1) sockets.mb  = found.socket;
            });

            if (typeof updateTotal        === 'function') updateTotal();
            if (typeof checkCompatibility === 'function') checkCompatibility();
            if (typeof updatePerformance  === 'function') updatePerformance();
            if (typeof highlightCompat    === 'function') highlightCompat();
            if (typeof goToStep           === 'function') goToStep(0);
            if (typeof showPCBToast       === 'function') showPCBToast('Build TechBot appliqué ! ⚡', '🤖');

            toggle(); // close the chat widget
        } else {
            // Navigate to pc_builder.php — applyAIPreselect() will handle the rest
            const params = new URLSearchParams();
            STEP_KEYS.forEach(k => { if (build[k]) params.set(k, build[k].id); });
            window.location.href = '/pcbuilding/views/pc_builder.php?' + params.toString();
        }
    }

    function showTyping() {
        isTyping = true;
        const msgs = document.getElementById('chatMessages');
        if (!msgs) return;
        const div = document.createElement('div');
        div.className = 'chat-msg bot';
        div.id = 'chatTyping';
        div.innerHTML = `<div class="chat-bubble chat-typing"><span></span><span></span><span></span></div>`;
        msgs.appendChild(div);
        msgs.scrollTop = msgs.scrollHeight;
        document.getElementById('chatInput').disabled   = true;
        document.getElementById('chatSendBtn').disabled = true;
    }

    function removeTyping() {
        isTyping = false;
        const el  = document.getElementById('chatTyping');
        if (el) el.remove();
        const input = document.getElementById('chatInput');
        const btn   = document.getElementById('chatSendBtn');
        if (input) { input.disabled = false; input.focus(); }
        if (btn)   btn.disabled = false;
    }

    function formatReply(text) {
        return escHtml(text)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/^[-•] (.+)$/gm, '<li>$1</li>')
            .replace(/(<li>.*<\/li>\n?)+/g, m => '<ul>' + m + '</ul>')
            .replace(/\n/g, '<br>');
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    return { init, toggle, send };
})();

document.addEventListener('DOMContentLoaded', () => ChatWidget.init());
