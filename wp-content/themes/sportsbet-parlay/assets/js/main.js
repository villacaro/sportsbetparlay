/**
 * Sportsbet Parlay — Interacciones Frontend (Mobile-First)
 * - Menú móvil
 * - Pestañas de Tablas de Posiciones
 * - Filtros en vivo de Partidos (`/en-vivo/`)
 * - Taquilla de Loterías: cuenta regresiva, selector de sorteo/animalitos, carrito y envío REST
 * - Registro de lista de espera para Casino Fase 2
 */

(function () {
  'use strict';

  const cfg = window.SBP_CONFIG || { restUrl: '/wp-json/sbp/v1/', nonce: '', isLoggedIn: false };

  // 1. Menú móvil.
  const menuBtn = document.querySelector('[data-sbp-menu-toggle]');
  const mobileNav = document.querySelector('[data-sbp-mobile-nav]');
  if (menuBtn && mobileNav) {
    menuBtn.addEventListener('click', () => {
      const open = mobileNav.classList.toggle('is-open');
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // 2. Pestañas de Tabla de Posiciones en portada.
  document.querySelectorAll('[data-standings-widget]').forEach((widget) => {
    const btns = widget.querySelectorAll('[data-standing-tab]');
    const panels = widget.querySelectorAll('[data-standing-panel]');
    btns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-standing-tab');
        btns.forEach((b) => b.classList.toggle('is-active', b === btn));
        panels.forEach((p) => {
          p.hidden = p.getAttribute('data-standing-panel') !== key;
        });
      });
    });
  });

  // 3. Filtros de partidos por deporte en /en-vivo/.
  const liveCenter = document.querySelector('[data-sbp-live-center]');
  if (liveCenter) {
    const filterBtns = liveCenter.querySelectorAll('[data-match-filter]');
    const cards = liveCenter.querySelectorAll('.sbp-match-card');
    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const sport = btn.getAttribute('data-match-filter') || '';
        filterBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        cards.forEach((card) => {
          const cardSport = card.getAttribute('data-sport') || '';
          card.style.display = (!sport || cardSport === sport) ? '' : 'none';
        });
      });
    });
  }

  // 4. Cuenta regresiva en tiempo real para sorteos de lotería.
  function updateCountdowns() {
    const nowSec = Math.floor(Date.now() / 1000);
    document.querySelectorAll('[data-countdown]').forEach((el) => {
      const target = parseInt(el.getAttribute('data-countdown') || '0', 10);
      if (!target) return;
      const diff = target - nowSec;
      if (diff <= 0) {
        el.textContent = 'Sorteo cerrado';
        return;
      }
      const hrs = Math.floor(diff / 3600);
      const mins = Math.floor((diff % 3600) / 60);
      const secs = diff % 60;
      el.textContent = `Cierra en ${String(hrs).padStart(2, '0')}h ${String(mins).padStart(2, '0')}m ${String(secs).padStart(2, '0')}s`;
    });
  }
  updateCountdowns();
  setInterval(updateCountdowns, 1000);

  // 5. Taquilla interactiva de Loterías (`/loterias/`).
  const taquilla = document.querySelector('[data-sbp-taquilla]');
  if (taquilla) {
    const drawButtons = taquilla.querySelectorAll('[data-draw-select]');
    const selectionInput = taquilla.querySelector('#sbp-selection-input');
    const stakeInput = taquilla.querySelector('#sbp-stake-input');
    const addBtn = taquilla.querySelector('[data-add-to-cart]');
    const animalPicker = taquilla.querySelector('[data-animalitos-picker]');
    const cartItemsEl = taquilla.querySelector('[data-cart-items]');
    const cartCountEl = taquilla.querySelector('[data-cart-count]');
    const cartTotalEl = taquilla.querySelector('[data-cart-total]');
    const cartPayoutEl = taquilla.querySelector('[data-cart-payout]');
    const submitBtn = taquilla.querySelector('[data-submit-cart]');
    const feedbackEl = taquilla.querySelector('[data-cart-feedback]');

    let selectedDraw = null;
    const cart = [];

    function selectDraw(btn) {
      if (!btn) return;
      drawButtons.forEach((b) => b.classList.toggle('is-selected', b === btn));
      selectedDraw = {
        id: parseInt(btn.getAttribute('data-draw-id') || '0', 10),
        title: btn.getAttribute('data-draw-title') || '',
        type: btn.getAttribute('data-draw-type') || 'triples',
        mult: parseFloat(btn.getAttribute('data-draw-mult') || '600'),
      };
      if (animalPicker) {
        animalPicker.hidden = selectedDraw.type !== 'animalitos';
      }
      if (selectionInput) {
        selectionInput.placeholder = selectedDraw.type === 'animalitos'
          ? 'Selecciona un animalito abajo (ej. 09 - Águila)'
          : 'Ingresa 3 dígitos (ej. 742)';
      }
    }

    drawButtons.forEach((btn) => btn.addEventListener('click', () => selectDraw(btn)));
    if (drawButtons.length > 0) selectDraw(drawButtons[0]);

    taquilla.querySelectorAll('[data-quick-stake]').forEach((chip) => {
      chip.addEventListener('click', () => {
        if (stakeInput) stakeInput.value = chip.getAttribute('data-quick-stake') || '5';
      });
    });

    const randomBtn = taquilla.querySelector('[data-random-triple]');
    if (randomBtn && selectionInput) {
      randomBtn.addEventListener('click', () => {
        if (selectedDraw && selectedDraw.type === 'animalitos') {
          const allAni = taquilla.querySelectorAll('[data-pick-animal]');
          if (allAni.length > 0) {
            const rnd = allAni[Math.floor(Math.random() * allAni.length)];
            selectionInput.value = rnd.getAttribute('data-pick-animal') || '';
          }
        } else {
          const num = String(Math.floor(Math.random() * 1000)).padStart(3, '0');
          selectionInput.value = num;
        }
      });
    }

    taquilla.querySelectorAll('[data-pick-animal]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (selectionInput) selectionInput.value = btn.getAttribute('data-pick-animal') || '';
      });
    });

    function renderCart() {
      if (!cartItemsEl) return;
      if (cart.length === 0) {
        cartItemsEl.innerHTML = '<p class="sbp-muted">Añade uno o más números para armar tu comprobante.</p>';
      } else {
        cartItemsEl.innerHTML = cart.map((item, idx) => `
          <div class="sbp-cart-row">
            <div>
              <strong>${item.selection}</strong>
              <div style="font-size:0.75rem;color:#9DA6BF;">${item.drawTitle}</div>
            </div>
            <div style="text-align:right;">
              <div><strong>$${item.stake.toFixed(2)}</strong></div>
              <div style="font-size:0.75rem;color:#2BE085;">Gana $${item.payout.toFixed(2)}</div>
            </div>
            <button type="button" class="sbp-cart-row__remove" data-remove-idx="${idx}" aria-label="Quitar">✕</button>
          </div>
        `).join('');

        cartItemsEl.querySelectorAll('[data-remove-idx]').forEach((rm) => {
          rm.addEventListener('click', () => {
            const idx = parseInt(rm.getAttribute('data-remove-idx') || '-1', 10);
            if (idx >= 0) {
              cart.splice(idx, 1);
              renderCart();
            }
          });
        });
      }

      const total = cart.reduce((acc, i) => acc + i.stake, 0);
      const payout = cart.reduce((acc, i) => acc + i.payout, 0);
      if (cartCountEl) cartCountEl.textContent = `${cart.length} ${cart.length === 1 ? 'jugada' : 'jugadas'}`;
      if (cartTotalEl) cartTotalEl.textContent = `$${total.toFixed(2)}`;
      if (cartPayoutEl) cartPayoutEl.textContent = `$${payout.toFixed(2)}`;
      if (submitBtn) submitBtn.disabled = cart.length === 0;
    }

    if (addBtn) {
      addBtn.addEventListener('click', () => {
        if (!selectedDraw) return;
        const selection = (selectionInput?.value || '').trim();
        const stake = parseFloat(stakeInput?.value || '0');
        if (!selection) {
          if (feedbackEl) feedbackEl.innerHTML = '<div class="sbp-alert sbp-alert--error">Ingresa un número o selecciona un animalito.</div>';
          return;
        }
        if (isNaN(stake) || stake < 1) {
          if (feedbackEl) feedbackEl.innerHTML = '<div class="sbp-alert sbp-alert--error">El monto mínimo es $1.00 USD.</div>';
          return;
        }
        if (feedbackEl) feedbackEl.innerHTML = '';
        cart.push({
          draw_id: selectedDraw.id,
          drawTitle: selectedDraw.title,
          bet_type: selectedDraw.type === 'animalitos' ? 'animalito' : 'triple_exacto',
          selection,
          stake,
          payout: stake * selectedDraw.mult,
        });
        if (selectionInput) selectionInput.value = '';
        renderCart();
      });
    }

    if (submitBtn) {
      submitBtn.addEventListener('click', async () => {
        if (cart.length === 0) return;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Procesando ticket...';

        try {
          const res = await fetch(`${cfg.restUrl}lottery/tickets`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-WP-Nonce': cfg.nonce,
            },
            body: JSON.stringify({
              items: cart.map((c) => ({
                draw_id: c.draw_id,
                bet_type: c.bet_type,
                selection: c.selection,
                stake: c.stake,
              })),
            }),
          });
          const data = await res.json();
          if (!res.ok) {
            throw new Error(data.message || 'No se pudo emitir el ticket.');
          }
          const codes = (data.tickets || []).map((t) => t.ticket_code).join(', ');
          if (feedbackEl) {
            feedbackEl.innerHTML = `<div class="sbp-alert sbp-alert--success">¡Ticket emitido con éxito! Código(s): <strong>${codes}</strong></div>`;
          }
          document.querySelectorAll('[data-sbp-wallet-balance]').forEach((el) => {
            el.textContent = `$${Number(data.balance_available || 0).toFixed(2)} USD`;
          });
          cart.length = 0;
          renderCart();
        } catch (err) {
          if (feedbackEl) {
            feedbackEl.innerHTML = `<div class="sbp-alert sbp-alert--error">${err.message}</div>`;
          }
        } finally {
          submitBtn.textContent = 'Confirmar y Emitir Ticket';
          submitBtn.disabled = cart.length === 0;
        }
      });
    }
  }

  // 6. Lista de espera para Casino Online (Fase 2).
  document.querySelectorAll('[data-casino-waitlist]').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const input = form.querySelector('input[type="email"]');
      const out = form.parentElement?.querySelector('[data-waitlist-msg]');
      if (!input || !input.value) return;
      try {
        const res = await fetch(`${cfg.restUrl}casino/waitlist`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email: input.value.trim() }),
        });
        const data = await res.json();
        if (out) {
          out.innerHTML = `<div class="sbp-alert ${res.ok ? 'sbp-alert--success' : 'sbp-alert--error'}" style="margin-top:10px;">${data.message}</div>`;
        }
        if (res.ok) input.value = '';
      } catch (err) {
        if (out) out.innerHTML = '<div class="sbp-alert sbp-alert--error">Error de conexión. Intenta nuevamente.</div>';
      }
    });
  });
})();
