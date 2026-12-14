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

  // -1. Selector Global de Tema Claro / Oscuro (Claro por defecto, guardado en localStorage).
  const themeToggleBtns = Array.from(document.querySelectorAll('[data-sbp-theme-toggle]'));
  function getActiveTheme() {
    return document.documentElement.getAttribute('data-sbp-theme') === 'dark' ? 'dark' : 'light';
  }
  function applySiteTheme(theme, persist) {
    const mode = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-sbp-theme', mode);
    if (persist) {
      try { localStorage.setItem('sbp_theme', mode); } catch (e) {}
    }
    themeToggleBtns.forEach((btn) => {
      const iconEl = btn.querySelector('[data-theme-icon]');
      const labelEl = btn.querySelector('[data-theme-label]');
      const isDark = mode === 'dark';
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      btn.setAttribute('title', isDark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro');
      if (iconEl) iconEl.textContent = isDark ? '☀️' : '🌙';
      if (labelEl) labelEl.textContent = isDark ? 'Claro' : 'Oscuro';
    });
  }
  if (themeToggleBtns.length > 0) {
    applySiteTheme(getActiveTheme(), false);
    themeToggleBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        applySiteTheme(getActiveTheme() === 'dark' ? 'light' : 'dark', true);
      });
    });
  }

  // 0. Cabezote superior de marcadores estilo ESPN (selector de ligas + flechas).
  const sbBar = document.querySelector('[data-sbp-scoreboard-bar]');
  if (sbBar) {
    const toggleBtn = sbBar.querySelector('[data-sb-toggle]');
    const menu = sbBar.querySelector('[data-sb-menu]');
    const labelEl = sbBar.querySelector('[data-sb-current-label]');
    const badgeEl = sbBar.querySelector('[data-sb-league-badge]');
    const track = sbBar.querySelector('[data-sb-track]');

    if (toggleBtn && menu) {
      toggleBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const willOpen = menu.hidden;
        menu.hidden = !willOpen;
        toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });

      document.addEventListener('click', (e) => {
        if (!sbBar.contains(e.target)) {
          menu.hidden = true;
          toggleBtn.setAttribute('aria-expanded', 'false');
        }
      });
    }

    sbBar.querySelectorAll('[data-sb-scroll]').forEach((arrow) => {
      arrow.addEventListener('click', () => {
        if (!track) return;
        const delta = parseInt(arrow.getAttribute('data-sb-scroll') || '300', 10);
        track.scrollBy({ left: delta, behavior: 'smooth' });
      });
    });

    sbBar.querySelectorAll('[data-sb-league]').forEach((item) => {
      item.addEventListener('click', async () => {
        const slug = item.getAttribute('data-sb-league') || 'top';
        const lbl = item.getAttribute('data-sb-label') || 'Lo Mejor';
        const short = item.getAttribute('data-sb-short') || 'TOP';

        sbBar.querySelectorAll('[data-sb-league]').forEach((b) => b.classList.toggle('is-active', b === item));
        if (labelEl) labelEl.textContent = lbl;
        if (badgeEl) badgeEl.textContent = short;
        if (menu) menu.hidden = true;
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
        if (track) track.innerHTML = '<div style="padding:18px;font-size:0.8rem;color:#5C667A;">Cargando marcadores...</div>';

        try {
          const res = await fetch(`${cfg.restUrl}scoreboard?league=${encodeURIComponent(slug)}`);
          const data = await res.json();
          if (!res.ok || !Array.isArray(data.games)) throw new Error('Error');
          if (track) {
            track.scrollLeft = 0;
            track.innerHTML = data.games.map((g) => `
              <a class="sbp-espn-game ${g.is_live ? 'is-live' : ''}" href="/en-vivo/">
                <div class="sbp-espn-game__status ${g.is_live ? 'is-live' : ''}">
                  <span>${g.status || ''}</span>
                  <span class="sbp-espn-game__tag">${g.league || ''}</span>
                </div>
                <div class="sbp-espn-row ${g.away_win ? 'is-winner' : ''}">
                  <span class="sbp-espn-team">
                    ${g.away_logo ? `<img src="${g.away_logo}" alt="" width="15" height="15" loading="lazy" />` : '<span class="sbp-espn-dot"></span>'}
                    ${g.away_abbr || ''}
                  </span>
                  <span class="sbp-espn-score">${g.away_score || ''}${g.away_win ? '<i class="sbp-win-tri">◂</i>' : ''}</span>
                </div>
                <div class="sbp-espn-row ${g.home_win ? 'is-winner' : ''}">
                  <span class="sbp-espn-team">
                    ${g.home_logo ? `<img src="${g.home_logo}" alt="" width="15" height="15" loading="lazy" />` : '<span class="sbp-espn-dot"></span>'}
                    ${g.home_abbr || ''}
                  </span>
                  <span class="sbp-espn-score">${g.home_score || ''}${g.home_win ? '<i class="sbp-win-tri">◂</i>' : ''}</span>
                </div>
              </a>
            `).join('');
          }
        } catch (err) {
          if (track) track.innerHTML = '<div style="padding:18px;font-size:0.8rem;color:#E53935;">No se pudieron cargar marcadores.</div>';
        }
      });
    });
  }

  // 1. Mega-Menú Desplegable de 2 Paneles (Estilo Diario AS) + Acordeones + Ediciones.
  const drawer = document.querySelector('[data-sbp-drawer]');
  const drawerBackdrop = document.querySelector('[data-sbp-drawer-backdrop]');
  const drawerOpenBtns = document.querySelectorAll('[data-sbp-drawer-open]');
  const drawerCloseBtns = document.querySelectorAll('[data-sbp-drawer-close]');

  function setDrawerOpen(open) {
    if (!drawer) return;
    drawer.classList.toggle('is-open', open);
    drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (drawerBackdrop) drawerBackdrop.hidden = !open;
    document.body.classList.toggle('sbp-no-scroll', open);
    drawerOpenBtns.forEach((b) => b.setAttribute('aria-expanded', open ? 'true' : 'false'));
  }

  if (drawer) {
    drawerOpenBtns.forEach((btn) => btn.addEventListener('click', () => setDrawerOpen(true)));
    drawerCloseBtns.forEach((btn) => btn.addEventListener('click', () => setDrawerOpen(false)));
    if (drawerBackdrop) {
      drawerBackdrop.addEventListener('click', () => setDrawerOpen(false));
    }
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
        setDrawerOpen(false);
      }
    });

    // Cambio dinámico de categoría (hover en escritorio y click en todos los dispositivos).
    const catBtns = drawer.querySelectorAll('[data-drawer-cat]');
    const catPanels = drawer.querySelectorAll('[data-drawer-panel]');
    function activateDrawerCat(key) {
      catBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-drawer-cat') === key));
      catPanels.forEach((p) => {
        p.hidden = p.getAttribute('data-drawer-panel') !== key;
      });
    }
    catBtns.forEach((btn) => {
      const key = btn.getAttribute('data-drawer-cat') || 'futbol';
      btn.addEventListener('click', () => activateDrawerCat(key));
      btn.addEventListener('mouseenter', () => {
        if (window.innerWidth >= 820) activateDrawerCat(key);
      });
    });

    // Acordeones de subcategorías/ligas.
    drawer.querySelectorAll('[data-drawer-acc-toggle]').forEach((toggle) => {
      toggle.addEventListener('click', () => {
        const acc = toggle.closest('[data-drawer-acc]');
        const body = acc ? acc.querySelector('.sbp-drawer-acc__body') : null;
        if (!acc || !body) return;
        const willOpen = body.hidden;
        body.hidden = !willOpen;
        acc.classList.toggle('is-open', willOpen);
        toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });
    });

    // Selector visual de ediciones.
    const editionBtns = drawer.querySelectorAll('[data-sbp-edition]');
    editionBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        editionBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
      });
    });
  }

  // 1b. Pestañas del Tablero Moderno de Resultados Oficiales por Liga (Estilo 1X2).
  document.querySelectorAll('[data-sbp-results-board]').forEach((board) => {
    const tabs = board.querySelectorAll('[data-results-tab]');
    const panels = board.querySelectorAll('[data-results-panel]');
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const key = tab.getAttribute('data-results-tab') || '';
        tabs.forEach((t) => {
          const active = t === tab;
          t.classList.toggle('is-active', active);
          t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => {
          p.hidden = p.getAttribute('data-results-panel') !== key;
        });
      });
    });
  });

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

  // 5. Taquilla Oficial de EL ARREJUNTAO (`/loterias/` — Multi-Número, Multi-Modalidad y Multi-Horario).
  const taquilla = document.querySelector('[data-sbp-taquilla]');
  if (taquilla) {
    const productCards = taquilla.querySelectorAll('[data-product-card]');
    const modePanels = taquilla.querySelectorAll('[data-mode-panel]');
    const builderHeading = taquilla.querySelector('[data-builder-heading]');
    const drawButtons = Array.from(taquilla.querySelectorAll('[data-draw-select]'));
    const drawAllBtn = taquilla.querySelector('[data-draw-all]');
    const cartItemsEl = taquilla.querySelector('[data-cart-items]');
    const cartCountEl = taquilla.querySelector('[data-cart-count]');
    const cartTotalEl = taquilla.querySelector('[data-cart-total]');
    const cartPayoutEl = taquilla.querySelector('[data-cart-payout]');
    const submitBtn = taquilla.querySelector('[data-submit-cart]');
    const feedbackEl = taquilla.querySelector('[data-cart-feedback]');
    const exchangeRate = Math.max(1, parseFloat(taquilla.getAttribute('data-exchange-rate') || '50'));

    const selectedDraws = new Map();
    const cart = [];

    const headingMap = {
      combinadas: '2. Configura tus Números y Modalidades',
      animalitos: '2. Selecciona uno o varios Animalitos (77 Figuras)',
      completa9: '2. Jugada Completa — 9 Modalidades a la vez',
    };

    const modToggleBtns = Array.from(taquilla.querySelectorAll('[data-mod-toggle]'));
    const modPresetBtns = Array.from(taquilla.querySelectorAll('[data-mod-preset]'));
    const zodiacWrap = taquilla.querySelector('[data-zodiac-wrap]');
    const zodiacSelect = taquilla.querySelector('#sbp-zodiac-select');
    const multiNumInput = taquilla.querySelector('#sbp-multi-numbers');
    const multiStakeInput = taquilla.querySelector('#sbp-multi-stake');
    const multiPreviewEl = taquilla.querySelector('[data-multi-preview]');
    const addMultiBtn = taquilla.querySelector('[data-add-multi]');

    function formatBs(amount) {
      return Number(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function getActiveModalities() {
      return modToggleBtns
        .filter((b) => b.classList.contains('is-active'))
        .map((b) => ({
          key: b.getAttribute('data-mod-toggle') || '',
          digits: parseInt(b.getAttribute('data-digits') || '3', 10),
          mult: parseFloat(b.getAttribute('data-mult') || '600'),
          label: b.getAttribute('data-label') || 'El Arrejuntao',
        }));
    }

    function syncZodiacVisibility() {
      if (!zodiacWrap) return;
      const hasSigno = modToggleBtns.some((b) => b.getAttribute('data-mod-toggle') === 'triple_signo' && b.classList.contains('is-active'));
      zodiacWrap.hidden = !hasSigno;
    }

    function applyModPreset(preset) {
      modToggleBtns.forEach((b) => {
        const k = b.getAttribute('data-mod-toggle') || '';
        if (preset === 'all') b.classList.add('is-active');
        else if (preset === 'triples') b.classList.toggle('is-active', k.startsWith('triple_'));
        else if (preset === 'terminales') b.classList.toggle('is-active', k.startsWith('terminal_'));
        else if (preset === 'clear') b.classList.remove('is-active');
      });
      syncZodiacVisibility();
      updateMultiPreview();
    }

    function openProductCard(key) {
      productCards.forEach((c) => c.classList.toggle('is-selected', c.getAttribute('data-product-card') === key));
      const panelKey = key === 'animalitos' ? 'animalitos' : 'combinadas';
      modePanels.forEach((p) => {
        p.hidden = p.getAttribute('data-mode-panel') !== panelKey;
      });
      if (builderHeading && headingMap[key]) {
        builderHeading.textContent = headingMap[key];
      }
      if (key === 'completa9') {
        applyModPreset('all');
        if (multiNumInput) multiNumInput.focus();
      }
    }

    productCards.forEach((card) => {
      card.addEventListener('click', () => {
        openProductCard(card.getAttribute('data-product-card') || 'combinadas');
      });
    });

    // Multi-select de Horarios.
    function syncDrawButtons() {
      drawButtons.forEach((b) => {
        const id = parseInt(b.getAttribute('data-draw-id') || '0', 10);
        b.classList.toggle('sbp-chip--accent', selectedDraws.has(id));
      });
      if (drawAllBtn) {
        drawAllBtn.classList.toggle('sbp-chip--accent', drawButtons.length > 0 && selectedDraws.size === drawButtons.length);
      }
      updateMultiPreview();
    }

    function toggleDraw(btn) {
      if (!btn) return;
      const id = parseInt(btn.getAttribute('data-draw-id') || '0', 10);
      if (selectedDraws.has(id)) {
        if (selectedDraws.size > 1) selectedDraws.delete(id);
      } else {
        selectedDraws.set(id, {
          id,
          title: btn.getAttribute('data-draw-title') || 'El Arrejuntao',
          hora: btn.getAttribute('data-draw-hora') || btn.textContent.trim(),
        });
      }
      syncDrawButtons();
    }

    drawButtons.forEach((btn) => btn.addEventListener('click', () => toggleDraw(btn)));
    if (drawButtons.length > 0) toggleDraw(drawButtons[0]);

    if (drawAllBtn) {
      drawAllBtn.addEventListener('click', () => {
        if (selectedDraws.size === drawButtons.length && drawButtons.length > 0) {
          selectedDraws.clear();
          toggleDraw(drawButtons[0]);
        } else {
          drawButtons.forEach((b) => {
            const id = parseInt(b.getAttribute('data-draw-id') || '0', 10);
            selectedDraws.set(id, {
              id,
              title: b.getAttribute('data-draw-title') || 'El Arrejuntao',
              hora: b.getAttribute('data-draw-hora') || b.textContent.trim(),
            });
          });
          syncDrawButtons();
        }
      });
    }

    function showFeedback(html) {
      if (feedbackEl) feedbackEl.innerHTML = html;
    }

    // Parseo multi-número (acepta comas, espacios, guiones o saltos de línea).
    function parseMultiNumbers(raw) {
      return String(raw || '')
        .split(/[\s,;|/\n]+/)
        .map((s) => s.replace(/\D/g, ''))
        .filter((s) => s.length >= 2);
    }

    function buildMultiEntries() {
      const nums = parseMultiNumbers(multiNumInput?.value || '');
      const mods = getActiveModalities();
      const draws = Array.from(selectedDraws.values());
      const stake = parseFloat(multiStakeInput?.value || '0');
      const signVal = (zodiacSelect?.value || '').trim();
      const entries = [];

      if (nums.length === 0 || mods.length === 0 || draws.length === 0 || isNaN(stake) || stake < 1) {
        return entries;
      }

      draws.forEach((dr) => {
        mods.forEach((m) => {
          nums.forEach((rawNum) => {
            if (rawNum.length < m.digits) return;
            const sliced = rawNum.slice(-m.digits);
            const sel = (m.key === 'triple_signo' && signVal) ? `${sliced} - ${signVal}` : sliced;
            entries.push({
              draw_id: dr.id,
              drawTitle: dr.title,
              horaLabel: dr.hora,
              bet_type: m.key,
              modalityLabel: m.label,
              selection: sel,
              stake,
              payout: stake * m.mult,
            });
          });
        });
      });

      return entries;
    }

    function updateMultiPreview() {
      if (!multiPreviewEl) return;
      const entries = buildMultiEntries();
      if (entries.length === 0) {
        multiPreviewEl.textContent = '';
        return;
      }
      const totUsd = entries.reduce((a, e) => a + e.stake, 0);
      const totBs = totUsd * exchangeRate;
      multiPreviewEl.textContent = `${entries.length} ${entries.length === 1 ? 'jugada' : 'jugadas'} · Bs ${formatBs(totBs)} ($${totUsd.toFixed(2)})`;
    }

    modToggleBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        btn.classList.toggle('is-active');
        syncZodiacVisibility();
        updateMultiPreview();
      });
    });

    modPresetBtns.forEach((btn) => {
      btn.addEventListener('click', () => applyModPreset(btn.getAttribute('data-mod-preset') || 'all'));
    });

    if (multiNumInput) multiNumInput.addEventListener('input', updateMultiPreview);
    if (multiStakeInput) multiStakeInput.addEventListener('input', updateMultiPreview);
    if (zodiacSelect) zodiacSelect.addEventListener('change', updateMultiPreview);

    function renderCart() {
      if (!cartItemsEl) return;
      if (cart.length === 0) {
        cartItemsEl.innerHTML = '<p class="sbp-muted">Agrega uno o varios números y modalidades para ver aquí tu <strong>TICKET DETALLE</strong> oficial.</p>';
      } else {
        // Agrupar por (modalidad + horario + monto) idéntico al formato oficial de taquilla.
        const groupMap = new Map();
        cart.forEach((item, idx) => {
          const unitBs = item.stake * exchangeRate;
          const gKey = `${item.modalityLabel}|${item.horaLabel}|${unitBs.toFixed(2)}`;
          if (!groupMap.has(gKey)) {
            groupMap.set(gKey, {
              modalityLabel: item.modalityLabel,
              horaLabel: item.horaLabel,
              unitBs,
              selections: [],
              indices: [],
              totalBs: 0,
            });
          }
          const g = groupMap.get(gKey);
          g.selections.push(item.selection);
          g.indices.push(idx);
          g.totalBs += unitBs;
        });

        const rowsHtml = Array.from(groupMap.values()).map((g) => `
          <div class="sbp-td-slip-item">
            <div class="sbp-td-slip-top">
              <strong>${g.modalityLabel}</strong>
              <span class="sbp-td-slip-right">
                <strong>Bs ${formatBs(g.totalBs)}</strong>
                <button type="button" class="sbp-cart-row__remove sbp-cart-row__trash" data-remove-group="${g.indices.join(',')}" aria-label="Eliminar jugada" title="Eliminar jugada">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                </button>
              </span>
            </div>
            <div class="sbp-td-slip-sub">
              ${g.selections.join(', ')} (${g.horaLabel}) (× Bs ${formatBs(g.unitBs)} &nbsp; ${g.selections.length} jugadas)
            </div>
          </div>
        `).join('');

        const totalBsAll = cart.reduce((acc, i) => acc + (i.stake * exchangeRate), 0);
        cartItemsEl.innerHTML = `
          <div class="sbp-td-slip">
            <div class="sbp-td-slip-head">
              <strong>TICKET DETALLE</strong>
              <strong>MONTO</strong>
            </div>
            ${rowsHtml}
            <div class="sbp-td-slip-total">
              <strong>TOTAL A PAGAR:</strong>
              <strong>Bs ${formatBs(totalBsAll)}</strong>
            </div>
          </div>
        `;

        cartItemsEl.querySelectorAll('[data-remove-group]').forEach((rm) => {
          rm.addEventListener('click', () => {
            const toRemove = new Set((rm.getAttribute('data-remove-group') || '').split(',').map((n) => parseInt(n, 10)));
            for (let i = cart.length - 1; i >= 0; i--) {
              if (toRemove.has(i)) cart.splice(i, 1);
            }
            renderCart();
          });
        });
      }

      const total = cart.reduce((acc, i) => acc + i.stake, 0);
      const payout = cart.reduce((acc, i) => acc + i.payout, 0);
      if (cartCountEl) cartCountEl.textContent = `${cart.length} ${cart.length === 1 ? 'jugada' : 'jugadas'}`;
      if (cartTotalEl) cartTotalEl.textContent = `Bs ${formatBs(total * exchangeRate)} ($${total.toFixed(2)})`;
      if (cartPayoutEl) cartPayoutEl.textContent = `$${payout.toFixed(2)}`;
      if (submitBtn) submitBtn.disabled = cart.length === 0;
    }

    // Helper montos rápidos y números aleatorios.
    taquilla.querySelectorAll('[data-set-input]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = taquilla.querySelector(btn.getAttribute('data-set-input') || '');
        if (target) {
          target.value = btn.getAttribute('data-val') || '1';
          updateMultiPreview();
        }
      });
    });

    taquilla.querySelectorAll('[data-rnd-digits]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const len = parseInt(btn.getAttribute('data-rnd-digits') || '5', 10);
        const target = taquilla.querySelector(btn.getAttribute('data-target') || '');
        if (target) {
          const max = Math.pow(10, len);
          const rnd = String(Math.floor(Math.random() * max)).padStart(len, '0');
          target.value = target.value.trim() ? `${target.value.trim()}, ${rnd}` : rnd;
          updateMultiPreview();
        }
      });
    });

    // Botón Añadir Multi-Número y Multi-Modalidad.
    if (addMultiBtn) {
      addMultiBtn.addEventListener('click', () => {
        const nums = parseMultiNumbers(multiNumInput?.value || '');
        const mods = getActiveModalities();
        const stake = parseFloat(multiStakeInput?.value || '0');
        if (nums.length === 0) {
          showFeedback('<div class="sbp-alert sbp-alert--error">Ingresa al menos un número válido (ej. 25823 o varios separados por coma: 823, 742, 015).</div>');
          return;
        }
        if (mods.length === 0) {
          showFeedback('<div class="sbp-alert sbp-alert--error">Selecciona al menos una modalidad arriba (Terminal, Triple, Arrimao o Pegadito).</div>');
          return;
        }
        if (isNaN(stake) || stake < 1) {
          showFeedback('<div class="sbp-alert sbp-alert--error">El monto mínimo por jugada es $1.00 USD.</div>');
          return;
        }
        const entries = buildMultiEntries();
        if (entries.length === 0) {
          showFeedback('<div class="sbp-alert sbp-alert--error">Tus números tienen menos dígitos que las modalidades seleccionadas (ej. 2D Terminal, 3D Triple, 4D Arrimao, 5D Pegadito).</div>');
          return;
        }
        if (cart.length + entries.length > 100) {
          showFeedback('<div class="sbp-alert sbp-alert--error">El máximo por ticket es de 100 jugadas simultáneas.</div>');
          return;
        }
        showFeedback('');
        entries.forEach((e) => cart.push(e));
        if (multiNumInput) multiNumInput.value = '';
        updateMultiPreview();
        renderCart();
      });
    }

    // PANEL B: 77 Animalitos (Multi-Selección + Resumen de Compra en Bs. ×40).
    const animalSearch = taquilla.querySelector('#sbp-animal-search');
    const animalStakeBs = taquilla.querySelector('#sbp-animal-stake-bs');
    const animalBtns = Array.from(taquilla.querySelectorAll('[data-pick-animal]'));
    const rndAnimalBtn = taquilla.querySelector('[data-rnd-animal]');
    const clearAnimalsBtn = taquilla.querySelector('[data-clear-animals]');
    const animalCountEl = taquilla.querySelector('[data-animal-sel-count]');
    const addAnimalBtn = taquilla.querySelector('[data-add-animal]');
    const bsStepBtns = Array.from(taquilla.querySelectorAll('[data-bs-step]'));
    const bsPresetBtns = Array.from(taquilla.querySelectorAll('[data-bs-preset]'));
    const aniSumImg = taquilla.querySelector('[data-ani-sum-img]');
    const aniSumName = taquilla.querySelector('[data-ani-sum-name]');
    const aniSumNum = taquilla.querySelector('[data-ani-sum-num]');
    const aniSumTime = taquilla.querySelector('[data-ani-sum-time]');
    const aniSumPayout = taquilla.querySelector('[data-ani-sum-payout]');
    const aniSumTotal = taquilla.querySelector('[data-ani-sum-total]');

    const selectedAnimals = new Map(); // key => { val, num, name, img }
    let lastAnimalPicked = null;

    function horaTo24(h) {
      const m = String(h || '').trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
      if (!m) return h || '23:00:00';
      let hr = parseInt(m[1], 10);
      const min = m[2];
      const ap = m[3].toUpperCase();
      if (ap === 'PM' && hr < 12) hr += 12;
      if (ap === 'AM' && hr === 12) hr = 0;
      return `${String(hr).padStart(2, '0')}:${min}:00`;
    }

    function syncAnimalsUI() {
      animalBtns.forEach((b) => b.classList.toggle('is-active', selectedAnimals.has(b.getAttribute('data-pick-animal') || '')));
      const list = Array.from(selectedAnimals.values());
      const drawsCount = Math.max(1, selectedDraws.size);
      const bsPerPlay = Math.max(0, parseFloat(animalStakeBs?.value || '50') || 0);
      const playsCount = Math.max(1, list.length) * drawsCount;
      const totalBs = bsPerPlay * playsCount;
      const potentialBs = bsPerPlay * 40;

      if (animalCountEl) animalCountEl.textContent = `${list.length} ${list.length === 1 ? 'seleccionado' : 'seleccionados'}`;

      const focusItem = (lastAnimalPicked && selectedAnimals.has(lastAnimalPicked.val))
        ? lastAnimalPicked
        : (list[list.length - 1] || null);

      if (focusItem) {
        if (aniSumImg && focusItem.img) {
          aniSumImg.src = focusItem.img;
          aniSumImg.alt = focusItem.name;
        }
        if (aniSumName) {
          aniSumName.textContent = list.length === 1 ? focusItem.name : `${list.length} animalitos seleccionados`;
        }
        if (aniSumNum) {
          aniSumNum.textContent = list.length === 1
            ? `#${focusItem.num}`
            : list.map((x) => `#${x.num} ${x.name}`).join(' · ');
        }
      } else {
        if (aniSumName) aniSumName.textContent = 'Selecciona un animalito';
        if (aniSumNum) aniSumNum.textContent = 'Toca una o varias figuras arriba';
      }

      if (aniSumTime) {
        const hrs = Array.from(selectedDraws.values()).map((d) => horaTo24(d.hora));
        aniSumTime.textContent = hrs.length > 0 ? hrs.join(' · ') : '23:00:00';
      }

      if (aniSumPayout) aniSumPayout.textContent = `Bs. ${potentialBs.toFixed(2)}`;
      if (aniSumTotal) aniSumTotal.textContent = `Bs. ${totalBs.toFixed(2)}`;

      bsPresetBtns.forEach((b) => {
        const v = parseFloat(b.getAttribute('data-bs-preset') || '0');
        b.classList.toggle('is-active', Math.abs(v - bsPerPlay) < 0.01);
      });
    }

    animalBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const val = btn.getAttribute('data-pick-animal') || '';
        if (!val) return;
        if (selectedAnimals.has(val)) {
          selectedAnimals.delete(val);
        } else {
          const obj = {
            val,
            num: btn.getAttribute('data-ani-num') || '',
            name: btn.getAttribute('data-ani-name') || val,
            img: btn.getAttribute('data-ani-img') || '',
          };
          selectedAnimals.set(val, obj);
          lastAnimalPicked = obj;
        }
        syncAnimalsUI();
      });
    });

    bsStepBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!animalStakeBs) return;
        const delta = parseFloat(btn.getAttribute('data-bs-step') || '10');
        const cur = parseFloat(animalStakeBs.value || '50') || 50;
        const next = Math.min(5000, Math.max(20, cur + delta));
        animalStakeBs.value = String(next);
        syncAnimalsUI();
      });
    });

    bsPresetBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!animalStakeBs) return;
        animalStakeBs.value = btn.getAttribute('data-bs-preset') || '50';
        syncAnimalsUI();
      });
    });

    if (animalStakeBs) {
      animalStakeBs.addEventListener('input', syncAnimalsUI);
    }

    if (clearAnimalsBtn) {
      clearAnimalsBtn.addEventListener('click', () => {
        selectedAnimals.clear();
        lastAnimalPicked = null;
        syncAnimalsUI();
      });
    }

    if (animalSearch) {
      animalSearch.addEventListener('input', () => {
        const q = animalSearch.value.trim().toLowerCase();
        animalBtns.forEach((btn) => {
          const txt = (btn.getAttribute('data-pick-animal') || '').toLowerCase();
          btn.style.display = !q || txt.includes(q) ? '' : 'none';
        });
      });
    }

    if (rndAnimalBtn && animalBtns.length > 0) {
      rndAnimalBtn.addEventListener('click', () => {
        const pool = animalBtns.filter((b) => !selectedAnimals.has(b.getAttribute('data-pick-animal') || ''));
        if (pool.length === 0) return;
        const rnd = pool[Math.floor(Math.random() * pool.length)];
        const val = rnd.getAttribute('data-pick-animal') || '';
        const obj = {
          val,
          num: rnd.getAttribute('data-ani-num') || '',
          name: rnd.getAttribute('data-ani-name') || val,
          img: rnd.getAttribute('data-ani-img') || '',
        };
        selectedAnimals.set(val, obj);
        lastAnimalPicked = obj;
        syncAnimalsUI();
      });
    }

    if (addAnimalBtn) {
      addAnimalBtn.addEventListener('click', () => {
        const list = Array.from(selectedAnimals.values());
        const draws = Array.from(selectedDraws.values());
        const bsVal = parseFloat(animalStakeBs?.value || '0');
        if (list.length === 0) {
          showFeedback('<div class="sbp-alert sbp-alert--error">Selecciona uno o varios animalitos de la tabla.</div>');
          return;
        }
        if (isNaN(bsVal) || bsVal < 20 || bsVal > 5000) {
          showFeedback('<div class="sbp-alert sbp-alert--error">El monto por animalito debe estar entre Bs. 20.00 y Bs. 5000.00.</div>');
          return;
        }
        if (cart.length + (list.length * draws.length) > 100) {
          showFeedback('<div class="sbp-alert sbp-alert--error">El máximo por ticket es de 100 jugadas simultáneas.</div>');
          return;
        }
        const stakeUsd = Math.round((bsVal / exchangeRate) * 100) / 100;
        showFeedback('');
        draws.forEach((dr) => {
          list.forEach((item) => {
            cart.push({
              draw_id: dr.id,
              drawTitle: dr.title,
              horaLabel: dr.hora,
              bet_type: 'arrejuntado_animal',
              modalityLabel: 'Animalito El Arrejuntao',
              selection: item.val,
              stake: stakeUsd,
              payout: stakeUsd * 40,
            });
          });
        });
        selectedAnimals.clear();
        lastAnimalPicked = null;
        syncAnimalsUI();
        renderCart();
      });
    }

    // Sincronizar horario en Resumen de Compra al cambiar horarios arriba.
    drawButtons.forEach((btn) => btn.addEventListener('click', syncAnimalsUI));
    if (drawAllBtn) drawAllBtn.addEventListener('click', syncAnimalsUI);

    syncZodiacVisibility();
    updateMultiPreview();
    syncAnimalsUI();

    // Confirmar y emitir ticket vía REST API.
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
              payer: {
                payer_name: (taquilla.querySelector('[data-payer-name]')?.value || '').trim(),
                payer_cedula: (taquilla.querySelector('[data-payer-cedula]')?.value || '').trim(),
                payer_phone: (taquilla.querySelector('[data-payer-phone]')?.value || '').trim(),
                invoice_delivery: (taquilla.querySelector('[data-payer-delivery]')?.value || 'both').trim(),
                payment_method: (taquilla.querySelector('[data-payer-method]')?.value || 'Pago Móvil').trim(),
              },
            }),
          });
          const data = await res.json();
          if (!res.ok) {
            throw new Error(data.message || 'No se pudo emitir el ticket.');
          }
          const codes = (data.tickets || []).map((t) => t.ticket_code).join(', ');
          if (data.invoice && window.SBP_OPEN_INVOICE) {
            window.SBP_OPEN_INVOICE(data.invoice, false);
          }
          const mailNote = (data.invoice && data.invoice.email_sent && data.invoice.email_to)
            ? `<div style="margin-top:4px;font-size:0.82rem;">📧 Factura enviada automáticamente a <strong>${data.invoice.email_to}</strong>.</div>`
            : '';
          const invActions = data.invoice
            ? `<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                <button type="button" class="sbp-btn sbp-btn--sm sbp-btn--outline" data-reopen-last-invoice>📄 Ver Factura ${data.invoice.invoice_number || ''}</button>
                ${data.invoice.whatsapp_url ? `<a href="${data.invoice.whatsapp_url}" target="_blank" rel="noopener noreferrer" class="sbp-btn sbp-btn--sm sbp-btn--whatsapp">💬 Enviar por WhatsApp</a>` : ''}
              </div>`
            : '';
          showFeedback(`<div class="sbp-alert sbp-alert--success">¡Ticket oficial de El Arrejuntao emitido! Código(s): <strong>${codes}</strong>${mailNote}${invActions}</div>`);
          if (data.invoice && feedbackEl) {
            const reopenBtn = feedbackEl.querySelector('[data-reopen-last-invoice]');
            if (reopenBtn) {
              reopenBtn.addEventListener('click', () => window.SBP_OPEN_INVOICE && window.SBP_OPEN_INVOICE(data.invoice, false));
            }
          }
          document.querySelectorAll('[data-sbp-wallet-balance]').forEach((el) => {
            el.textContent = `$${Number(data.balance_available || 0).toFixed(2)} USD`;
          });
          cart.length = 0;
          renderCart();
        } catch (err) {
          showFeedback(`<div class="sbp-alert sbp-alert--error">${err.message}</div>`);
        } finally {
          submitBtn.textContent = 'Confirmar y Emitir Ticket';
          submitBtn.disabled = cart.length === 0;
        }
      });
    }

    // Explorador interactivo de Resultados Oficiales de El Arrejuntao con Calendario, Buscador y Rango Semanal.
    const arBox = taquilla.querySelector('[data-arrejuntao-results-box]');
    const arBoard = taquilla.querySelector('[data-arrejuntao-board]');
    if (arBox && arBoard) {
      const arDateInput = arBox.querySelector('[data-arrejuntao-date]');
      const searchInput = arBox.querySelector('[data-ar-search]');
      const searchClear = arBox.querySelector('[data-ar-search-clear]');
      const presetBtns = Array.from(arBox.querySelectorAll('[data-ar-preset]'));
      const prevDayBtn = arBox.querySelector('[data-ar-prev-day]');
      const nextDayBtn = arBox.querySelector('[data-ar-next-day]');
      const calToggleBtn = arBox.querySelector('[data-ar-cal-toggle]');
      const dateLabelEl = arBox.querySelector('[data-ar-date-label]');
      const calPopover = arBox.querySelector('[data-ar-calendar]');
      const calMonthLabel = arBox.querySelector('[data-ar-cal-month-label]');
      const calPrevMonth = arBox.querySelector('[data-ar-cal-prev-month]');
      const calNextMonth = arBox.querySelector('[data-ar-cal-next-month]');
      const calGrid = arBox.querySelector('[data-ar-cal-grid]');
      const calCloseBtn = arBox.querySelector('[data-ar-cal-close]');
      const calJumpBtns = Array.from(arBox.querySelectorAll('[data-ar-cal-jump]'));
      const statusBar = arBox.querySelector('[data-ar-status-bar]');

      const DAYS_SHORT = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
      const MONTHS_SHORT = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
      const MONTHS_LONG = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

      const todayIso = arBox.getAttribute('data-ar-today') || (arDateInput ? arDateInput.value : '');
      let selectedIso = arBox.getAttribute('data-ar-selected') || todayIso;
      let activeMode = 'today'; // today | yesterday | week | archive
      let viewYear = parseInt(selectedIso.slice(0, 4), 10) || 2026;
      let viewMonth = (parseInt(selectedIso.slice(5, 7), 10) || 1) - 1; // 0..11

      function parseIso(iso) {
        const parts = String(iso || '').split('-').map((n) => parseInt(n, 10));
        if (parts.length !== 3 || parts.some(isNaN)) return new Date();
        return new Date(Date.UTC(parts[0], parts[1] - 1, parts[2], 12, 0, 0));
      }

      function toIso(d) {
        const y = d.getUTCFullYear();
        const m = String(d.getUTCMonth() + 1).padStart(2, '0');
        const day = String(d.getUTCDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
      }

      function shiftIso(iso, deltaDays) {
        const d = parseIso(iso);
        d.setUTCDate(d.getUTCDate() + deltaDays);
        return toIso(d);
      }

      const yesterdayIso = shiftIso(todayIso, -1);

      function formatHumanDate(iso) {
        const d = parseIso(iso);
        const dow = DAYS_SHORT[d.getUTCDay()];
        const num = d.getUTCDate();
        const mon = MONTHS_SHORT[d.getUTCMonth()];
        const yr = d.getUTCFullYear();
        const todayYr = parseIso(todayIso).getUTCFullYear();
        if (iso === todayIso) return `Hoy · ${dow}, ${num} ${mon}`;
        if (iso === yesterdayIso) return `Ayer · ${dow}, ${num} ${mon}`;
        return yr === todayYr ? `${dow}, ${num} ${mon}` : `${dow}, ${num} ${mon} ${yr}`;
      }

      function formatLongDate(iso) {
        const d = parseIso(iso);
        const dow = DAYS_SHORT[d.getUTCDay()];
        const num = d.getUTCDate();
        const mon = MONTHS_LONG[d.getUTCMonth()];
        const yr = d.getUTCFullYear();
        if (iso === todayIso) return `Hoy · ${dow}, ${num} de ${mon}`;
        if (iso === yesterdayIso) return `Ayer · ${dow}, ${num} de ${mon}`;
        return `${dow}, ${num} de ${mon} ${yr}`;
      }

      function normStr(str) {
        return String(str || '')
          .toLowerCase()
          .normalize('NFD')
          .replace(/[\u0300-\u036f]/g, '');
      }

      function escapeHtml(str) {
        return String(str || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function setPresetActive(key) {
        activeMode = key;
        presetBtns.forEach((btn) => {
          const isAct = btn.getAttribute('data-ar-preset') === key;
          btn.classList.toggle('is-active', isAct);
          btn.setAttribute('aria-selected', isAct ? 'true' : 'false');
        });
      }

      function syncNavState() {
        if (arDateInput) arDateInput.value = selectedIso;
        arBox.setAttribute('data-ar-selected', selectedIso);
        if (dateLabelEl) {
          dateLabelEl.textContent = activeMode === 'week'
            ? 'Esta semana · Últimos 7 días'
            : formatHumanDate(selectedIso);
        }
        if (nextDayBtn) {
          nextDayBtn.disabled = activeMode === 'week' || selectedIso >= todayIso;
        }
      }

      function setCalendarOpen(open) {
        if (!calPopover || !calToggleBtn) return;
        calPopover.hidden = !open;
        calToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
          const selDt = parseIso(selectedIso);
          viewYear = selDt.getUTCFullYear();
          viewMonth = selDt.getUTCMonth();
          renderCalendar();
        }
      }

      function renderCalendar() {
        if (!calGrid || !calMonthLabel) return;
        calMonthLabel.textContent = `${MONTHS_LONG[viewMonth]} ${viewYear}`;
        const todayDt = parseIso(todayIso);
        const maxY = todayDt.getUTCFullYear();
        const maxM = todayDt.getUTCMonth();
        if (calNextMonth) {
          calNextMonth.disabled = (viewYear > maxY) || (viewYear === maxY && viewMonth >= maxM);
        }

        const firstDow = (new Date(Date.UTC(viewYear, viewMonth, 1, 12)).getUTCDay() + 6) % 7; // Mon=0..Sun=6
        const daysInMonth = new Date(Date.UTC(viewYear, viewMonth + 1, 0, 12)).getUTCDate();
        const cells = [];

        for (let i = 0; i < firstDow; i++) {
          cells.push('<span class="sbp-ar-cal__day is-empty" aria-hidden="true"></span>');
        }
        for (let day = 1; day <= daysInMonth; day++) {
          const iso = `${viewYear}-${String(viewMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
          const isFuture = iso > todayIso;
          const isToday = iso === todayIso;
          const isSelected = activeMode !== 'week' && iso === selectedIso;
          const cls = [
            'sbp-ar-cal__day',
            isToday ? 'is-today' : '',
            isSelected ? 'is-selected' : '',
          ].filter(Boolean).join(' ');
          cells.push(`<button type="button" class="${cls}" data-ar-cal-pick="${iso}" ${isFuture ? 'disabled' : ''}>${day}</button>`);
        }

        calGrid.innerHTML = cells.join('');
        calGrid.querySelectorAll('[data-ar-cal-pick]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const pick = btn.getAttribute('data-ar-cal-pick');
            if (!pick || pick > todayIso) return;
            setCalendarOpen(false);
            loadSingleDate(pick);
          });
        });
      }

      function renderSlotCard(slot, fallbackDate) {
        const slotDate = slot.draw_date || fallbackDate || selectedIso;
        if (!slot.published) {
          const blob = normStr(`en espera ${slot.draw_time || ''} ${slotDate}`);
          return `
            <article class="sbp-ar-card sbp-ar-card--pending" data-ar-search-text="${escapeHtml(blob)}" data-ar-day-group="${escapeHtml(slotDate)}">
              <div class="sbp-ar-card__top">
                <strong>🕒 ${escapeHtml(slot.draw_time || '')}</strong>
                <span class="sbp-ar-pending-pill">En espera</span>
              </div>
              <div class="sbp-ar-pending-body">
                <p>Sorteo oficial pendiente de publicación en <strong>elarrejuntao.com</strong>.</p>
                ${slotDate === todayIso ? '<button type="button" class="sbp-ar-pending-cta" data-ar-preset-jump="yesterday">Ver resultados de ayer →</button>' : ''}
              </div>
            </article>
          `;
        }
        const z = slot.triple_signo || {};
        const a = slot.animalito || {};
        const blob = normStr([
          'el arrejuntao',
          slot.draw_time,
          slot.draw_number,
          slotDate,
          slot.triple_a,
          slot.triple_b,
          z.number,
          z.name,
          slot.el_arrimao,
          slot.el_pegadito,
          a.number,
          a.name,
        ].join(' '));

        const bottomStats = slot.el_arrimao
          ? `
              <div class="sbp-ar-stat"><span>El Arrimao</span><strong class="sbp-ar-arrimao-val">${escapeHtml(slot.el_arrimao)}</strong></div>
              <div class="sbp-ar-stat"><span>El Pegadito</span><strong class="sbp-ar-pegadito-val">${escapeHtml(slot.el_pegadito || '-----')}</strong></div>
            `
          : `
              <div class="sbp-ar-stat sbp-ar-stat--wide">
                <span>El Pegadito</span>
                <strong class="sbp-ar-pegadito-val">${escapeHtml(slot.el_pegadito || '-----')}</strong>
              </div>
            `;

        return `
          <article class="sbp-ar-card" data-ar-search-text="${escapeHtml(blob)}" data-ar-day-group="${escapeHtml(slotDate)}">
            <div class="sbp-ar-card__top">
              <strong>🕒 ${escapeHtml(slot.draw_time || '')}</strong>
              <span class="sbp-ar-card__num">Sorteo #${escapeHtml(slot.draw_number || '')}</span>
            </div>
            <div class="sbp-ar-card__body">
              <div class="sbp-ar-numbers">
                <div class="sbp-ar-stat"><span>Triple A</span><strong>${escapeHtml(slot.triple_a || '---')}</strong></div>
                <div class="sbp-ar-stat"><span>Triple B</span><strong>${escapeHtml(slot.triple_b || '---')}</strong></div>
                <div class="sbp-ar-stat sbp-ar-stat--wide">
                  <span>Triple + Signo</span>
                  <div class="sbp-ar-zodiac">
                    <strong>${escapeHtml(z.number || '---')}</strong>
                    ${z.icon ? `<img src="${escapeHtml(z.icon)}" alt="${escapeHtml(z.name || '')}" width="22" height="22" loading="lazy" />` : ''}
                    <small>${escapeHtml(z.name || '')}</small>
                  </div>
                </div>
                ${bottomStats}
              </div>
              <div class="sbp-ar-animal">
                <span class="sbp-ar-animal__kicker">Animalito</span>
                ${a.image ? `<img src="${escapeHtml(a.image)}" alt="${escapeHtml(a.name || '')}" width="72" height="72" loading="lazy" />` : ''}
                <strong>${escapeHtml(a.number || '')}</strong>
                <small>${escapeHtml(a.name || '')}</small>
              </div>
            </div>
          </article>
        `;
      }

      function applySearchFilter() {
        const raw = searchInput ? searchInput.value.trim() : '';
        const q = normStr(raw);
        if (searchClear) searchClear.hidden = !raw;

        const cards = Array.from(arBoard.querySelectorAll('.sbp-ar-card'));
        let visibleCount = 0;
        const visibleGroups = new Set();

        cards.forEach((card) => {
          const hay = normStr(card.getAttribute('data-ar-search-text') || card.textContent || '');
          const match = !q || hay.includes(q);
          card.style.display = match ? '' : 'none';
          if (match) {
            visibleCount++;
            const grp = card.getAttribute('data-ar-day-group');
            if (grp) visibleGroups.add(grp);
          }
        });

        arBoard.querySelectorAll('.sbp-ar-day-heading').forEach((hd) => {
          const grp = hd.getAttribute('data-ar-day-heading');
          hd.style.display = !q || visibleGroups.has(grp) ? '' : 'none';
        });

        const existingEmpty = arBoard.querySelector('[data-ar-empty-search]');
        if (q && visibleCount === 0) {
          if (!existingEmpty) {
            const msg = document.createElement('div');
            msg.className = 'sbp-alert';
            msg.setAttribute('data-ar-empty-search', '1');
            msg.style.gridColumn = '1 / -1';
            msg.textContent = `No se encontraron resultados para "${raw}" en las fechas visibles. Prueba con "Ayer", "Esta semana" o elige otra fecha en el calendario.`;
            arBoard.appendChild(msg);
          }
        } else if (existingEmpty) {
          existingEmpty.remove();
        }
      }

      function bindPendingJumpButtons() {
        arBoard.querySelectorAll('[data-ar-preset-jump]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-ar-preset-jump');
            if (target === 'yesterday') loadSingleDate(yesterdayIso);
          });
        });
      }

      function showStatus(text) {
        if (!statusBar) return;
        if (!text) {
          statusBar.hidden = true;
          statusBar.textContent = '';
        } else {
          statusBar.hidden = false;
          statusBar.textContent = text;
        }
      }

      async function loadSingleDate(iso) {
        if (!iso || iso > todayIso) return;
        selectedIso = iso;
        if (iso === todayIso) setPresetActive('today');
        else if (iso === yesterdayIso) setPresetActive('yesterday');
        else setPresetActive('archive');
        syncNavState();

        showStatus('');
        arBoard.innerHTML = '<p class="sbp-muted" style="color:#C7CEE0;grid-column:1/-1;">Consultando resultados oficiales de El Arrejuntao...</p>';
        try {
          const res = await fetch(`${cfg.restUrl}arrejuntao/results?date=${encodeURIComponent(iso)}`);
          const data = await res.json();
          if (!res.ok || !Array.isArray(data.slots)) throw new Error('Error');
          const pubCount = data.slots.filter((s) => s.published).length;
          if (pubCount > 0) {
            showStatus(`${formatLongDate(iso)} · ${pubCount} ${pubCount === 1 ? 'sorteo oficial publicado' : 'sorteos oficiales publicados'}`);
          } else {
            showStatus(`${formatLongDate(iso)} · Sorteos aún pendientes de publicación`);
          }
          arBoard.innerHTML = data.slots.map((slot) => renderSlotCard(slot, iso)).join('');
          bindPendingJumpButtons();
          applySearchFilter();
        } catch (err) {
          showStatus('');
          arBoard.innerHTML = '<div class="sbp-alert sbp-alert--error" style="grid-column:1/-1;">No se pudieron cargar los resultados para esa fecha.</div>';
        }
      }

      async function loadWeekRange() {
        setPresetActive('week');
        setCalendarOpen(false);
        syncNavState();
        showStatus('Cargando historial de los últimos 7 días...');
        arBoard.innerHTML = '<p class="sbp-muted" style="color:#C7CEE0;grid-column:1/-1;">Consultando historial semanal oficial de El Arrejuntao...</p>';
        try {
          const res = await fetch(`${cfg.restUrl}arrejuntao/results?range=week&days=7`);
          const data = await res.json();
          if (!res.ok || !Array.isArray(data.days)) throw new Error('Error');

          let totalPublished = 0;
          const chunks = [];
          data.days.forEach((dayObj) => {
            const dIso = dayObj.date || '';
            const publishedSlots = (dayObj.slots || []).filter((s) => s.published);
            const slotsToShow = publishedSlots.length > 0 ? publishedSlots : (dIso === todayIso ? (dayObj.slots || []) : []);
            if (slotsToShow.length === 0) return;
            totalPublished += publishedSlots.length;
            chunks.push(`
              <div class="sbp-ar-day-heading" data-ar-day-heading="${escapeHtml(dIso)}">
                <span>📅 ${escapeHtml(formatLongDate(dIso))}</span>
                <small>${publishedSlots.length > 0 ? `${publishedSlots.length} ${publishedSlots.length === 1 ? 'sorteo' : 'sorteos'}` : 'Pendiente'}</small>
              </div>
            `);
            slotsToShow.forEach((slot) => chunks.push(renderSlotCard(slot, dIso)));
          });

          showStatus(`Esta semana · ${totalPublished} sorteos oficiales publicados en los últimos 7 días`);
          arBoard.innerHTML = chunks.length > 0
            ? chunks.join('')
            : '<div class="sbp-alert" style="grid-column:1/-1;">No hay sorteos publicados en los últimos 7 días.</div>';
          bindPendingJumpButtons();
          applySearchFilter();
        } catch (err) {
          showStatus('');
          arBoard.innerHTML = '<div class="sbp-alert sbp-alert--error" style="grid-column:1/-1;">No se pudo cargar el historial de esta semana.</div>';
        }
      }

      presetBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          const preset = btn.getAttribute('data-ar-preset');
          if (preset === 'today') {
            setCalendarOpen(false);
            loadSingleDate(todayIso);
          } else if (preset === 'yesterday') {
            setCalendarOpen(false);
            loadSingleDate(yesterdayIso);
          } else if (preset === 'week') {
            loadWeekRange();
          } else if (preset === 'archive') {
            setPresetActive('archive');
            setCalendarOpen(true);
          }
        });
      });

      if (prevDayBtn) {
        prevDayBtn.addEventListener('click', () => {
          setCalendarOpen(false);
          const base = activeMode === 'week' ? todayIso : selectedIso;
          loadSingleDate(shiftIso(base, -1));
        });
      }

      if (nextDayBtn) {
        nextDayBtn.addEventListener('click', () => {
          if (selectedIso >= todayIso) return;
          setCalendarOpen(false);
          loadSingleDate(shiftIso(selectedIso, 1));
        });
      }

      if (calToggleBtn) {
        calToggleBtn.addEventListener('click', () => {
          const willOpen = calPopover ? calPopover.hidden : false;
          setCalendarOpen(willOpen);
        });
      }

      if (calPrevMonth) {
        calPrevMonth.addEventListener('click', () => {
          viewMonth -= 1;
          if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
          renderCalendar();
        });
      }

      if (calNextMonth) {
        calNextMonth.addEventListener('click', () => {
          viewMonth += 1;
          if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
          renderCalendar();
        });
      }

      if (calCloseBtn) {
        calCloseBtn.addEventListener('click', () => setCalendarOpen(false));
      }

      calJumpBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          const j = btn.getAttribute('data-ar-cal-jump');
          setCalendarOpen(false);
          if (j === 'today') loadSingleDate(todayIso);
          else if (j === 'yesterday') loadSingleDate(yesterdayIso);
        });
      });

      document.addEventListener('click', (e) => {
        if (calPopover && !calPopover.hidden && !arBox.querySelector('.sbp-ar-toolbar')?.contains(e.target)) {
          setCalendarOpen(false);
        }
      });

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && calPopover && !calPopover.hidden) {
          setCalendarOpen(false);
        }
      });

      if (searchInput) {
        searchInput.addEventListener('input', applySearchFilter);
      }
      if (searchClear && searchInput) {
        searchClear.addEventListener('click', () => {
          searchInput.value = '';
          applySearchFilter();
          searchInput.focus();
        });
      }

      bindPendingJumpButtons();
      syncNavState();
    }
  }

  // 5b. Modal de Factura Digital / Ticket de Venta Oficial (Modelo 3 Taquilla Propia y Modelo 4 B2B).
  const invModal = document.querySelector('[data-sbp-invoice-modal]');
  if (invModal) {
    const invRenderEl = invModal.querySelector('[data-invoice-render]');
    const invTabsWrap = invModal.querySelector('[data-invoice-model-tabs]');
    const invSwitchBtns = Array.from(invModal.querySelectorAll('[data-invoice-switch]'));
    const invCloseBtns = Array.from(invModal.querySelectorAll('[data-invoice-close]'));
    const invPrintBtn = invModal.querySelector('[data-invoice-print]');
    const invCopyBtn = invModal.querySelector('[data-invoice-copy]');
    const invEmailBtn = invModal.querySelector('[data-invoice-send-email]');
    const invWaBtn = invModal.querySelector('[data-invoice-whatsapp]');
    const invStatusEl = invModal.querySelector('[data-invoice-send-status]');
    let currentPlainText = '';
    let currentInvoiceDoc = null;

    function showInvStatus(msg, isError) {
      if (!invStatusEl) return;
      if (!msg) {
        invStatusEl.hidden = true;
        invStatusEl.textContent = '';
        return;
      }
      invStatusEl.hidden = false;
      invStatusEl.className = `sbp-invoice-modal__status ${isError ? 'is-error' : 'is-ok'}`;
      invStatusEl.textContent = msg;
    }

    function closeInvoiceModal() {
      invModal.hidden = true;
      document.body.classList.remove('sbp-no-scroll');
    }

    function openInvoiceDoc(doc, showModelTabs) {
      if (!invRenderEl) return;
      currentInvoiceDoc = doc || null;
      invRenderEl.innerHTML = (doc && doc.html) ? doc.html : '<div class="sbp-alert sbp-alert--error">No se pudo renderizar la factura digital.</div>';
      currentPlainText = (doc && doc.plain_text) ? doc.plain_text : invRenderEl.textContent || '';
      if (invTabsWrap) invTabsWrap.hidden = !showModelTabs;
      if (showModelTabs && doc && doc.model) {
        invSwitchBtns.forEach((b) => b.classList.toggle('sbp-chip--accent', b.getAttribute('data-invoice-switch') === doc.model));
      }
      if (invWaBtn) {
        const waHref = (doc && doc.whatsapp_url)
          ? doc.whatsapp_url
          : `https://wa.me/?text=${encodeURIComponent(currentPlainText)}`;
        invWaBtn.setAttribute('href', waHref);
      }
      if (doc && doc.email_sent && doc.email_to) {
        showInvStatus(`✓ Factura enviada automáticamente por correo a ${doc.email_to}. También puedes enviarla por WhatsApp.`, false);
      } else {
        showInvStatus('', false);
      }
      invModal.hidden = false;
      document.body.classList.add('sbp-no-scroll');
    }

    window.SBP_OPEN_INVOICE = openInvoiceDoc;

    async function fetchAndOpenInvoice(query, showTabs) {
      if (invRenderEl) invRenderEl.innerHTML = '<p style="padding:18px;color:var(--sbp-muted);">Generando factura digital oficial...</p>';
      if (invTabsWrap) invTabsWrap.hidden = !showTabs;
      invModal.hidden = false;
      document.body.classList.add('sbp-no-scroll');
      try {
        const res = await fetch(`${cfg.restUrl}lottery/invoice?${query}`, {
          headers: cfg.nonce ? { 'X-WP-Nonce': cfg.nonce } : {},
        });
        const data = await res.json();
        if (!res.ok || !data.invoice) throw new Error(data.message || 'Factura no disponible.');
        openInvoiceDoc(data.invoice, showTabs);
      } catch (err) {
        if (invRenderEl) invRenderEl.innerHTML = `<div class="sbp-alert sbp-alert--error">${err.message || 'No se pudo cargar la factura.'}</div>`;
      }
    }

    document.querySelectorAll('[data-open-invoice-sample]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const mod = btn.getAttribute('data-open-invoice-sample') || 'modelo_3';
        fetchAndOpenInvoice(`sample=${encodeURIComponent(mod)}`, true);
      });
    });

    invSwitchBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const mod = btn.getAttribute('data-invoice-switch') || 'modelo_3';
        invSwitchBtns.forEach((b) => b.classList.toggle('sbp-chip--accent', b === btn));
        fetchAndOpenInvoice(`sample=${encodeURIComponent(mod)}`, true);
      });
    });

    document.querySelectorAll('[data-view-ticket-invoice]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const code = btn.getAttribute('data-view-ticket-invoice') || '';
        if (code) fetchAndOpenInvoice(`ticket_code=${encodeURIComponent(code)}`, false);
      });
    });

    invCloseBtns.forEach((btn) => btn.addEventListener('click', closeInvoiceModal));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !invModal.hidden) closeInvoiceModal();
    });

    if (invPrintBtn) {
      invPrintBtn.addEventListener('click', () => window.print());
    }

    if (invCopyBtn) {
      invCopyBtn.addEventListener('click', () => {
        if (!navigator.clipboard || !currentPlainText) return;
        navigator.clipboard.writeText(currentPlainText).then(() => {
          const orig = invCopyBtn.textContent;
          invCopyBtn.textContent = '✓ Copiado';
          setTimeout(() => { invCopyBtn.textContent = orig; }, 1800);
        });
      });
    }

    if (invEmailBtn) {
      invEmailBtn.addEventListener('click', async () => {
        if (!currentInvoiceDoc) return;
        if (!cfg.isLoggedIn) {
          showInvStatus('Inicia sesión o regístrate (+18) para enviar la factura oficial a tu correo electrónico.', true);
          return;
        }
        const origText = invEmailBtn.textContent;
        invEmailBtn.disabled = true;
        invEmailBtn.textContent = 'Enviando correo...';
        showInvStatus('', false);
        try {
          const payload = {};
          if (currentInvoiceDoc.id && Number(currentInvoiceDoc.id) > 0) {
            payload.invoice_id = Number(currentInvoiceDoc.id);
          } else if (currentInvoiceDoc.model) {
            payload.sample = currentInvoiceDoc.model;
          }
          if (currentInvoiceDoc.player_email) {
            payload.email = currentInvoiceDoc.player_email;
          }
          const res = await fetch(`${cfg.restUrl}lottery/invoice/send`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-WP-Nonce': cfg.nonce || '',
            },
            body: JSON.stringify(payload),
          });
          const data = await res.json();
          if (!res.ok || !data.ok) {
            throw new Error(data.message || 'No se pudo enviar la factura por correo.');
          }
          showInvStatus(`✓ ${data.message || 'Factura electrónica enviada a tu correo.'}`, false);
        } catch (err) {
          showInvStatus(err.message || 'No se pudo enviar el correo. Puedes usar WhatsApp ahora mismo.', true);
        } finally {
          invEmailBtn.disabled = false;
          invEmailBtn.textContent = origText;
        }
      });
    }
  }

  // 5b-hub. Modal especial responsive de "Lotería y Casino (+18)" en el encabezado.
  const playHubModal = document.querySelector('[data-sbp-play-hub-modal]');
  if (playHubModal) {
    const openHubBtns = Array.from(document.querySelectorAll('[data-sbp-play-hub-open]'));
    const closeHubBtns = Array.from(playHubModal.querySelectorAll('[data-sbp-play-hub-close]'));
    const closePlayHub = () => {
      playHubModal.hidden = true;
      document.body.classList.remove('sbp-no-scroll');
    };
    openHubBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        playHubModal.hidden = false;
        document.body.classList.add('sbp-no-scroll');
      });
    });
    closeHubBtns.forEach((btn) => btn.addEventListener('click', closePlayHub));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !playHubModal.hidden) closePlayHub();
    });
  }

  // 5c. Registro rápido en 2 pasos (+18) y Asistente Post-Registro ("Configura tu cuenta") en `/mi-cuenta/`.
  const authBox = document.querySelector('[data-sbp-auth-box]');
  if (authBox) {
    const tabs = Array.from(authBox.querySelectorAll('[data-auth-tab]'));
    const panels = Array.from(authBox.querySelectorAll('[data-auth-panel]'));
    const heading = authBox.querySelector('h1');
    const regForm = authBox.querySelector('[data-sbp-register-form]');
    const step1 = authBox.querySelector('[data-reg-step="1"]');
    const step2 = authBox.querySelector('[data-reg-step="2"]');
    const prog1 = authBox.querySelector('[data-reg-prog="1"]');
    const prog2 = authBox.querySelector('[data-reg-prog="2"]');
    const docTypeEl = authBox.querySelector('[data-reg-doc-type]');
    const docNumEl = authBox.querySelector('[data-reg-doc-num]');
    const ageEl = authBox.querySelector('[data-reg-age]');
    const step1Err = authBox.querySelector('[data-reg-step1-err]');
    const verifiedDocEl = authBox.querySelector('[data-reg-verified-doc]');
    const regNextBtn = authBox.querySelector('[data-reg-next]');
    const regBackBtn = authBox.querySelector('[data-reg-back]');
    const passInput = authBox.querySelector('[data-reg-pass]');
    const eyeBtn = authBox.querySelector('[data-toggle-pass]');

    function switchAuthTab(mode) {
      const target = mode === 'registro' ? 'registro' : 'login';
      tabs.forEach((t) => {
        const active = t.getAttribute('data-auth-tab') === target;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      panels.forEach((p) => {
        p.hidden = p.getAttribute('data-auth-panel') !== target;
      });
      if (heading) {
        heading.textContent = target === 'registro' ? 'Crea tu Cuenta (+18)' : 'Accede a Mi Cuenta';
      }
    }

    tabs.forEach((t) => t.addEventListener('click', () => switchAuthTab(t.getAttribute('data-auth-tab'))));
    authBox.querySelectorAll('[data-auth-tab-jump]').forEach((btn) => {
      btn.addEventListener('click', () => switchAuthTab(btn.getAttribute('data-auth-tab-jump')));
    });

    function goRegStep(n) {
      if (step1) step1.hidden = n !== 1;
      if (step2) step2.hidden = n !== 2;
      if (prog1) {
        prog1.classList.toggle('is-active', n === 1);
        prog1.classList.toggle('is-done', n === 2);
      }
      if (prog2) prog2.classList.toggle('is-active', n === 2);
    }

    if (regNextBtn) {
      regNextBtn.addEventListener('click', () => {
        const rawDigits = (docNumEl?.value || '').replace(/\D/g, '');
        if (rawDigits.length < 6) {
          if (step1Err) {
            step1Err.textContent = 'Ingresa un número de cédula válido (mínimo 6 dígitos).';
            step1Err.hidden = false;
          }
          if (docNumEl) docNumEl.focus();
          return;
        }
        if (ageEl && !ageEl.checked) {
          if (step1Err) {
            step1Err.textContent = 'Debes confirmar que eres mayor de 18 años para continuar.';
            step1Err.hidden = false;
          }
          return;
        }
        if (step1Err) step1Err.hidden = true;
        const t = docTypeEl ? docTypeEl.value : 'V';
        if (verifiedDocEl) verifiedDocEl.textContent = `${t}-${docNumEl.value.trim()}`;
        goRegStep(2);
        const em = regForm?.querySelector('input[name="email"]');
        if (em) em.focus();
      });
    }

    if (regBackBtn) {
      regBackBtn.addEventListener('click', () => goRegStep(1));
    }

    authBox.querySelectorAll('[data-toggle-pass]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const inp = btn.parentElement ? btn.parentElement.querySelector('input') : null;
        if (!inp) return;
        const isPwd = inp.type === 'password';
        inp.type = isPwd ? 'text' : 'password';
        btn.textContent = isPwd ? '🙈' : '👁';
      });
    });

    if (regForm) {
      const regErr = authBox.querySelector('[data-register-error]');
      regForm.addEventListener('submit', (e) => {
        const p1 = regForm.querySelector('[data-reg-pass]')?.value || '';
        const p2 = regForm.querySelector('[data-reg-pass2]')?.value || '';
        if (p2 && p1 !== p2) {
          e.preventDefault();
          if (regErr) {
            regErr.textContent = 'Las contraseñas no coinciden. Verifica ambos campos.';
            regErr.hidden = false;
          }
        } else if (regErr) {
          regErr.hidden = true;
        }
      });
    }
  }

  // Navegación del Panel Moderno de Usuario (`/mi-cuenta/` — Pagos / Historial / Perfil).
  const accShell = document.querySelector('[data-acc-shell]');
  if (accShell) {
    const secBtns = Array.from(accShell.querySelectorAll('[data-acc-section]'));
    const secPanes = Array.from(accShell.querySelectorAll('[data-acc-pane]'));
    function openAccSection(key) {
      secBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-acc-section') === key));
      secPanes.forEach((p) => { p.hidden = p.getAttribute('data-acc-pane') !== key; });
    }
    secBtns.forEach((btn) => btn.addEventListener('click', () => openAccSection(btn.getAttribute('data-acc-section'))));

    const payTabs = Array.from(accShell.querySelectorAll('[data-pay-tab]'));
    const payPanes = Array.from(accShell.querySelectorAll('[data-pay-pane]'));
    payTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const key = tab.getAttribute('data-pay-tab');
        payTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
        payPanes.forEach((p) => { p.hidden = p.getAttribute('data-pay-pane') !== key; });
      });
    });

    const bonusTabs = Array.from(accShell.querySelectorAll('[data-bonus-tab]'));
    const bonusPanes = Array.from(accShell.querySelectorAll('[data-bonus-pane]'));
    bonusTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const key = tab.getAttribute('data-bonus-tab');
        bonusTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
        bonusPanes.forEach((p) => { p.hidden = p.getAttribute('data-bonus-pane') !== key; });
      });
    });

    accShell.querySelectorAll('[data-jump-deposit]').forEach((btn) => {
      btn.addEventListener('click', () => {
        openAccSection('pagos');
        const depTab = accShell.querySelector('[data-pay-tab="deposito"]');
        if (depTab) depTab.click();
      });
    });

    // Selector de Banco Pago Móvil (BDV / Bancamiga) + Copiar en 1 clic.
    const bankTiles = Array.from(accShell.querySelectorAll('[data-bank-pick]'));
    const showBankName = accShell.querySelector('[data-bank-show-name]');
    const showBankPhone = accShell.querySelector('[data-bank-show-phone]');
    const showBankRif = accShell.querySelector('[data-bank-show-rif]');
    const depMethodSel = accShell.querySelector('[data-deposit-method-select]');
    bankTiles.forEach((tile) => {
      tile.addEventListener('click', () => {
        bankTiles.forEach((t) => t.classList.toggle('is-active', t === tile));
        if (showBankName) showBankName.textContent = tile.getAttribute('data-bank-name') || '';
        if (showBankPhone) showBankPhone.textContent = tile.getAttribute('data-bank-phone') || '';
        if (showBankRif) showBankRif.textContent = tile.getAttribute('data-bank-rif') || '';
        if (depMethodSel && tile.getAttribute('data-bank-method')) {
          depMethodSel.value = tile.getAttribute('data-bank-method');
        }
      });
    });

    accShell.querySelectorAll('[data-copy-target]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const el = accShell.querySelector(btn.getAttribute('data-copy-target') || '');
        const txt = el ? el.textContent.trim() : '';
        if (!txt || !navigator.clipboard) return;
        navigator.clipboard.writeText(txt).then(() => {
          btn.textContent = '✓';
          setTimeout(() => { btn.textContent = '📋'; }, 1400);
        });
      });
    });

    const histTabs = Array.from(accShell.querySelectorAll('[data-hist-tab]'));
    const histPanes = Array.from(accShell.querySelectorAll('[data-hist-pane]'));
    histTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const key = tab.getAttribute('data-hist-tab');
        histTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
        histPanes.forEach((p) => { p.hidden = p.getAttribute('data-hist-pane') !== key; });
      });
    });

    const histStatusSel = accShell.querySelector('[data-hist-status-filter]');
    if (histStatusSel) {
      histStatusSel.addEventListener('change', () => {
        const val = histStatusSel.value;
        accShell.querySelectorAll('[data-ticket-status]').forEach((tr) => {
          tr.style.display = (!val || tr.getAttribute('data-ticket-status') === val) ? '' : 'none';
        });
      });
    }

    const profTabs = Array.from(accShell.querySelectorAll('[data-prof-tab]'));
    const profPanes = Array.from(accShell.querySelectorAll('[data-prof-pane]'));
    profTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const key = tab.getAttribute('data-prof-tab');
        profTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
        profPanes.forEach((p) => { p.hidden = p.getAttribute('data-prof-pane') !== key; });
      });
    });

    const profForm = accShell.querySelector('[data-sbp-profile-form]');
    const profFb = accShell.querySelector('[data-prof-feedback]');
    if (profForm) {
      profForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (profFb) profFb.innerHTML = '<div class="sbp-alert">Guardando perfil...</div>';
        try {
          const res = await fetch(`${cfg.restUrl}account/profile`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
            body: JSON.stringify({
              mode: 'save',
              first_name: (profForm.querySelector('[data-prof-first]')?.value || '').trim(),
              last_name: (profForm.querySelector('[data-prof-last]')?.value || '').trim(),
              cedula: (profForm.querySelector('[data-prof-cedula]')?.value || '').trim(),
              birth_date: (profForm.querySelector('[data-prof-birth]')?.value || '').trim(),
              gender: (profForm.querySelector('[data-prof-gender]')?.value || '').trim(),
              phone: (profForm.querySelector('[data-prof-phone]')?.value || '').trim(),
              invoice_delivery: (profForm.querySelector('[data-prof-delivery]')?.value || 'both').trim(),
            }),
          });
          const data = await res.json();
          if (!res.ok) throw new Error(data.message || 'No se pudo guardar.');
          if (profFb) profFb.innerHTML = `<div class="sbp-alert sbp-alert--success">${data.message || 'Perfil guardado correctamente.'}</div>`;
        } catch (err) {
          if (profFb) profFb.innerHTML = `<div class="sbp-alert sbp-alert--error">${err.message}</div>`;
        }
      });
    }

    const pwForm = accShell.querySelector('[data-sbp-password-form]');
    const pwFb = accShell.querySelector('[data-pw-feedback]');
    if (pwForm) {
      pwForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (pwFb) pwFb.innerHTML = '<div class="sbp-alert">Actualizando contraseña...</div>';
        try {
          const res = await fetch(`${cfg.restUrl}account/profile`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
            body: JSON.stringify({
              mode: 'password',
              current_password: pwForm.querySelector('[data-pw-current]')?.value || '',
              new_password: pwForm.querySelector('[data-pw-new]')?.value || '',
              confirm_password: pwForm.querySelector('[data-pw-confirm]')?.value || '',
            }),
          });
          const data = await res.json();
          if (!res.ok) throw new Error(data.message || 'No se pudo actualizar.');
          pwForm.reset();
          if (pwFb) pwFb.innerHTML = `<div class="sbp-alert sbp-alert--success">${data.message || 'Contraseña actualizada.'}</div>`;
        } catch (err) {
          if (pwFb) pwFb.innerHTML = `<div class="sbp-alert sbp-alert--error">${err.message}</div>`;
        }
      });
    }

    const rgForm = accShell.querySelector('[data-sbp-rg-form]');
    const rgFb = accShell.querySelector('[data-rg-feedback]');
    if (rgForm) {
      rgForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (rgFb) rgFb.innerHTML = '<div class="sbp-alert">Aplicando controles de Juego Responsable...</div>';
        try {
          const res = await fetch(`${cfg.restUrl}account/responsible-gaming`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
            body: JSON.stringify({
              daily_limit_usd: parseFloat(rgForm.querySelector('[data-rg-daily]')?.value || '500'),
              cooling_off_hours: parseInt(rgForm.querySelector('[data-rg-cool]')?.value || '0', 10),
              self_exclude_days: parseInt(rgForm.querySelector('[data-rg-exclude]')?.value || '0', 10),
            }),
          });
          const data = await res.json();
          if (!res.ok || !data.ok) throw new Error(data.message || 'No se pudieron guardar los límites.');
          if (rgFb) rgFb.innerHTML = `<div class="sbp-alert sbp-alert--success">✓ ${data.message || 'Controles aplicados.'}</div>`;
        } catch (err) {
          if (rgFb) rgFb.innerHTML = `<div class="sbp-alert sbp-alert--error">${err.message}</div>`;
        }
      });
    }
  }

  // Asistente Post-Registro ("Configura tu cuenta" con 5 pasos y confirmación de omisión).
  const onboardModal = document.querySelector('[data-sbp-onboard-modal]');
  if (onboardModal) {
    const openBtns = Array.from(document.querySelectorAll('[data-open-onboarding-wizard]'));
    const wizMain = onboardModal.querySelector('[data-wiz-main]');
    const wizSkipView = onboardModal.querySelector('[data-wiz-skip-view]');
    const panes = Array.from(onboardModal.querySelectorAll('[data-wiz-pane]'));
    const inds = Array.from(onboardModal.querySelectorAll('[data-wiz-ind]'));
    const prevBtn = onboardModal.querySelector('[data-wiz-prev]');
    const nextBtn = onboardModal.querySelector('[data-wiz-next]');
    const saveBtn = onboardModal.querySelector('[data-wiz-save]');
    const errEl = onboardModal.querySelector('[data-wiz-err]');
    const summaryEl = onboardModal.querySelector('[data-wiz-summary]');
    const dontShowEl = onboardModal.querySelector('[data-wiz-dont-show]');

    let curStep = 2; // 2=Datos personales, 3=Pago Móvil, 4=Referido, 5=Confirmar

    function valOf(sel) {
      return (onboardModal.querySelector(sel)?.value || '').trim();
    }

    function showWizErr(msg) {
      if (!errEl) return;
      if (!msg) { errEl.hidden = true; errEl.textContent = ''; }
      else { errEl.hidden = false; errEl.textContent = msg; }
    }

    function renderWizStep(step) {
      curStep = step;
      showWizErr('');
      if (wizMain) wizMain.hidden = false;
      if (wizSkipView) wizSkipView.hidden = true;

      panes.forEach((p) => { p.hidden = parseInt(p.getAttribute('data-wiz-pane') || '2', 10) !== step; });
      inds.forEach((ind) => {
        const n = parseInt(ind.getAttribute('data-wiz-ind') || '1', 10);
        ind.classList.toggle('is-done', n < step);
        ind.classList.toggle('is-active', n === step);
      });

      if (prevBtn) prevBtn.hidden = step <= 2;
      if (nextBtn) nextBtn.hidden = step >= 5;
      if (saveBtn) saveBtn.hidden = step !== 5;

      if (step === 5 && summaryEl) {
        const fn = valOf('[data-wiz-first]');
        const ln = valOf('[data-wiz-last]');
        const ced = valOf('[data-wiz-cedula]') || 'Verificada';
        const ph = valOf('[data-wiz-phone]') || 'No indicado';
        const bk = valOf('[data-wiz-bank]') || 'Pago Móvil';
        const dv = valOf('[data-wiz-delivery]') || 'both';
        const dvLbl = dv === 'email' ? 'Correo electrónico' : (dv === 'whatsapp' ? 'WhatsApp' : 'Correo y WhatsApp');
        const rf = valOf('[data-wiz-ref]') || 'Ninguno';
        summaryEl.innerHTML = `
          <div><span>Nombre completo:</span><strong>${fn} ${ln}</strong></div>
          <div><span>Cédula / RIF:</span><strong>${ced}</strong></div>
          <div><span>Teléfono / WhatsApp:</span><strong>${ph}</strong></div>
          <div><span>Método preferido:</span><strong>${bk}</strong></div>
          <div><span>Envío Factura Electrónica:</span><strong>${dvLbl}</strong></div>
          <div><span>Código referido:</span><strong>${rf}</strong></div>
        `;
      }
    }

    openBtns.forEach((b) => b.addEventListener('click', () => {
      onboardModal.hidden = false;
      renderWizStep(2);
    }));

    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        if (curStep > 2) renderWizStep(curStep - 1);
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        if (curStep === 2) {
          if (valOf('[data-wiz-first]').length < 2 || valOf('[data-wiz-last]').length < 2) {
            showWizErr('Ingresa tu nombre y apellido para continuar.');
            return;
          }
        }
        if (curStep === 3) {
          const digits = valOf('[data-wiz-phone]').replace(/\D/g, '');
          if (digits.length < 10) {
            showWizErr('Ingresa un número de teléfono venezolano válido (mín. 10 dígitos).');
            return;
          }
        }
        if (curStep < 5) renderWizStep(curStep + 1);
      });
    }

    if (saveBtn) {
      saveBtn.addEventListener('click', async () => {
        saveBtn.disabled = true;
        saveBtn.textContent = 'Guardando...';
        showWizErr('');
        try {
          const res = await fetch(`${cfg.restUrl}account/profile`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
            body: JSON.stringify({
              mode: 'save',
              first_name: valOf('[data-wiz-first]'),
              last_name: valOf('[data-wiz-last]'),
              cedula: valOf('[data-wiz-cedula]'),
              birth_date: valOf('[data-wiz-birth]'),
              phone: valOf('[data-wiz-phone]'),
              bank: valOf('[data-wiz-bank]'),
              invoice_delivery: valOf('[data-wiz-delivery]') || 'both',
              referral: valOf('[data-wiz-ref]'),
            }),
          });
          const data = await res.json();
          if (!res.ok) throw new Error(data.message || 'No se pudo guardar el perfil.');
          window.location.href = `${cfg.accountUrl || '/mi-cuenta/'}?sbp_ok=${encodeURIComponent(data.message || 'Perfil configurado correctamente.')}`;
        } catch (err) {
          showWizErr(err.message || 'Error al guardar.');
          saveBtn.disabled = false;
          saveBtn.textContent = '✓ Guardar y Activar';
        }
      });
    }

    onboardModal.querySelectorAll('[data-onboard-request-skip]').forEach((el) => {
      el.addEventListener('click', () => {
        if (wizMain) wizMain.hidden = true;
        if (wizSkipView) wizSkipView.hidden = false;
      });
    });

    const cancelSkipBtn = onboardModal.querySelector('[data-wiz-cancel-skip]');
    if (cancelSkipBtn) {
      cancelSkipBtn.addEventListener('click', () => renderWizStep(curStep));
    }

    const confirmSkipBtn = onboardModal.querySelector('[data-wiz-confirm-skip]');
    if (confirmSkipBtn) {
      confirmSkipBtn.addEventListener('click', async () => {
        const dontShow = !!(dontShowEl && dontShowEl.checked);
        try {
          await fetch(`${cfg.restUrl}account/profile`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
            body: JSON.stringify({ mode: 'skip', dont_show_again: dontShow }),
          });
        } catch (e) {}
        onboardModal.hidden = true;
      });
    }

    if (!onboardModal.hidden) renderWizStep(2);
  }

  // 6. Cabina en Vivo — 2 Agentes Comentaristas Especialistas por Deporte (Pre / En Vivo / Post + Audio).
  const studio = document.querySelector('[data-sbp-studio]');
  if (studio) {
    let currentSport = 'futbol';
    let currentPhase = 'live';
    const titleEl = studio.querySelector('[data-studio-title]');
    const matchEl = studio.querySelector('[data-studio-match]');
    const agentsEl = studio.querySelector('[data-studio-agents]');
    const feedEl = studio.querySelector('[data-studio-feed]');
    const playBtn = studio.querySelector('[data-studio-play]');
    const stopBtn = studio.querySelector('[data-studio-stop]');
    const askForm = studio.querySelector('[data-studio-ask]');

    function stopSpeech() {
      if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
      }
      studio.querySelectorAll('.sbp-agent-card').forEach((c) => c.classList.remove('is-speaking'));
      studio.querySelectorAll('.sbp-turn').forEach((t) => t.classList.remove('is-active'));
      if (stopBtn) stopBtn.hidden = true;
      if (playBtn) playBtn.disabled = false;
    }

    function speakDialogue() {
      if (!('speechSynthesis' in window)) {
        alert('Tu navegador no soporta síntesis de voz en vivo.');
        return;
      }
      stopSpeech();
      const turns = Array.from(studio.querySelectorAll('.sbp-turn'));
      if (turns.length === 0) return;

      const voices = window.speechSynthesis.getVoices().filter((v) => v.lang && v.lang.toLowerCase().startsWith('es'));
      if (stopBtn) stopBtn.hidden = false;
      if (playBtn) playBtn.disabled = true;

      let idx = 0;
      function speakNext() {
        if (idx >= turns.length) {
          stopSpeech();
          return;
        }
        const turn = turns[idx];
        const agentId = turn.getAttribute('data-turn-agent') || '';
        const voicePref = turn.getAttribute('data-turn-voice') || 'male';
        const text = turn.getAttribute('data-turn-text') || '';

        studio.querySelectorAll('.sbp-turn').forEach((t) => t.classList.toggle('is-active', t === turn));
        studio.querySelectorAll('.sbp-agent-card').forEach((c) => {
          c.classList.toggle('is-speaking', c.getAttribute('data-agent-id') === agentId);
        });

        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'es-ES';
        utter.rate = voicePref === 'male' ? 1.06 : 1.0;
        utter.pitch = voicePref === 'male' ? 0.92 : 1.16;
        if (voices.length > 0) {
          utter.voice = voicePref === 'female' && voices.length > 1 ? voices[1] : voices[0];
        }
        utter.onend = () => {
          idx += 1;
          speakNext();
        };
        utter.onerror = () => stopSpeech();
        window.speechSynthesis.speak(utter);
      }

      speakNext();
    }

    async function loadBroadcast(promptText) {
      stopSpeech();
      if (feedEl) {
        feedEl.innerHTML = '<p class="sbp-muted" style="color:#C7CEE0;">🎙️ Conectando con los dos comentaristas especialistas en cabina...</p>';
      }
      try {
        const res = await fetch(`${cfg.restUrl}commentators/broadcast`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ sport: currentSport, phase: currentPhase, prompt: promptText || '' }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error('Error al conectar con cabina.');

        if (titleEl) titleEl.textContent = data.show_title || '';
        if (matchEl && data.match) {
          matchEl.textContent = `${data.match.liga} · ${data.match.title} (${data.match.marcador || 'VS'}) · ${data.phase_label}`;
        }
        if (agentsEl && Array.isArray(data.agents)) {
          agentsEl.innerHTML = data.agents.map((ag) => `
            <div class="sbp-agent-card" data-agent-id="${ag.id}">
              <div class="sbp-agent-card__avatar" style="background:${ag.color};">${ag.avatar}</div>
              <div class="sbp-agent-card__info">
                <div class="sbp-agent-card__head">
                  <strong>${ag.name}</strong>
                  <span class="sbp-onair-tag">● AL AIRE</span>
                </div>
                <span class="sbp-agent-card__role">${ag.role}</span>
                <small>${ag.specialty}</small>
              </div>
              <div class="sbp-eq" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
            </div>
          `).join('');
        }
        if (feedEl && Array.isArray(data.dialogue)) {
          feedEl.innerHTML = data.dialogue.map((t) => `
            <div class="sbp-turn" data-turn-agent="${t.agent_id}" data-turn-voice="${t.voice}" data-turn-text="${t.text.replace(/"/g, '&quot;')}">
              <div class="sbp-turn__avatar" style="background:${t.color};">${t.avatar}</div>
              <div class="sbp-turn__bubble">
                <div class="sbp-turn__meta">
                  <strong>${t.speaker}</strong>
                  <span>${t.role}</span>
                  <span class="sbp-turn__tag">${t.tag}</span>
                </div>
                <p>${t.text}</p>
              </div>
            </div>
          `).join('');
        }
      } catch (err) {
        if (feedEl) {
          feedEl.innerHTML = '<div class="sbp-alert sbp-alert--error">No se pudo actualizar la transmisión en cabina.</div>';
        }
      }
    }

    studio.querySelectorAll('[data-studio-sport]').forEach((btn) => {
      btn.addEventListener('click', () => {
        currentSport = btn.getAttribute('data-studio-sport') || 'futbol';
        studio.querySelectorAll('[data-studio-sport]').forEach((b) => b.classList.toggle('sbp-chip--accent', b === btn));
        loadBroadcast('');
      });
    });

    studio.querySelectorAll('[data-studio-phase]').forEach((btn) => {
      btn.addEventListener('click', () => {
        currentPhase = btn.getAttribute('data-studio-phase') || 'live';
        studio.querySelectorAll('[data-studio-phase]').forEach((b) => b.classList.toggle('sbp-chip--accent', b === btn));
        loadBroadcast('');
      });
    });

    if (playBtn) playBtn.addEventListener('click', speakDialogue);
    if (stopBtn) stopBtn.addEventListener('click', stopSpeech);

    if (askForm) {
      askForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const input = askForm.querySelector('input');
        const q = (input?.value || '').trim();
        if (!q) return;
        loadBroadcast(q);
        if (input) input.value = '';
      });
    }
  }

  // 7b. Lobby interactivo de Casino Online (Fase 2) + Motores Demo/Real conectados a Billetera Única.
  const casLobby = document.querySelector('[data-sbp-casino-lobby]');
  if (casLobby) {
    const rateBs = Math.max(1, parseFloat(casLobby.getAttribute('data-rate') || '50') || 50);
    const isLogged = casLobby.getAttribute('data-logged') === '1';
    let realBalance = Math.max(0, parseFloat(casLobby.getAttribute('data-balance') || '0') || 0);
    let demoBalance = 1000.0;

    const searchInp = casLobby.querySelector('[data-cas-search-input]');
    const filterBtns = Array.from(casLobby.querySelectorAll('[data-cas-filter]'));
    const cards = Array.from(casLobby.querySelectorAll('[data-cas-card]'));
    const secBlocks = Array.from(casLobby.querySelectorAll('[data-cas-section-block]'));
    const emptyMsg = casLobby.querySelector('[data-cas-empty]');

    let activeFilter = 'all';
    let favSet = new Set();
    try {
      const savedFavs = JSON.parse(localStorage.getItem('sbp_casino_favs') || '[]');
      if (Array.isArray(savedFavs)) favSet = new Set(savedFavs);
    } catch (e) {}

    function syncFavStars() {
      casLobby.querySelectorAll('[data-cas-fav]').forEach((btn) => {
        const slug = btn.getAttribute('data-cas-fav') || '';
        const isFav = favSet.has(slug);
        btn.classList.toggle('is-fav', isFav);
        const svg = btn.querySelector('svg');
        if (svg) {
          svg.setAttribute('fill', isFav ? 'currentColor' : 'none');
        }
      });
    }

    const chromeEls = Array.from(casLobby.querySelectorAll('[data-cas-chrome]'));
    const arPanel = casLobby.querySelector('[data-cas-section-block="arrejuntao"]');
    const arPanelTitle = casLobby.querySelector('[data-cas-ar-title]');
    const arPanelSub = casLobby.querySelector('[data-cas-ar-subtitle]');
    const arToTaquillaBtn = casLobby.querySelector('[data-cas-ar-to-taquilla]');
    const depPanel = casLobby.querySelector('[data-cas-section-block="deportes"]');
    const recPanel = casLobby.querySelector('[data-cas-section-block="recargas"]');
    const platPanel = casLobby.querySelector('[data-cas-section-block="plataforma"]');
    const platSoloBar = casLobby.querySelector('[data-cas-plat-solo-bar]');
    const INTERNAL_PANELS = ['arrejuntao', 'deportes', 'recargas', 'plataforma'];

    function activateEmbeddedArrejuntao(mode) {
      if (!arPanel) return;
      const isResults = mode === 'resultados';
      arPanel.classList.toggle('is-results-only', isResults);
      if (arPanelTitle) {
        arPanelTitle.textContent = isResults ? 'RESULTADOS OFICIALES · EL ARREJUNTAO' : 'EL ARREJUNTAO';
      }
      if (arPanelSub) {
        arPanelSub.textContent = isResults
          ? 'Sorteos En Vivo · Lotería de Cojedes · Buscador y Calendario'
          : 'Taquilla Oficial Integrada · Billetera Única';
      }
      if (arToTaquillaBtn) {
        arToTaquillaBtn.hidden = !isResults;
      }
      if (isResults) {
        setTimeout(() => arPanel.scrollIntoView({ behavior: 'smooth', block: 'start' }), 40);
        return;
      }
      if (mode) {
        const targetCard = arPanel.querySelector(`[data-product-card="${mode}"]`);
        if (targetCard) targetCard.click();
      }
    }

    const casDrawer = casLobby.querySelector('[data-cas-drawer]');
    const casDrawerOpen = casLobby.querySelector('[data-cas-drawer-open]');
    const casDrawerClose = casLobby.querySelector('[data-cas-drawer-close]');
    const casDrawerBackdrop = casLobby.querySelector('[data-cas-drawer-backdrop]');

    function setCasDrawer(open) {
      if (!casDrawer) return;
      casDrawer.classList.toggle('is-open', open);
      if (casDrawerBackdrop) casDrawerBackdrop.hidden = !open;
      if (casDrawerOpen) casDrawerOpen.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.classList.toggle('sbp-no-scroll', open);
    }

    if (casDrawerOpen) casDrawerOpen.addEventListener('click', () => setCasDrawer(true));
    if (casDrawerClose) casDrawerClose.addEventListener('click', () => setCasDrawer(false));
    if (casDrawerBackdrop) casDrawerBackdrop.addEventListener('click', () => setCasDrawer(false));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && casDrawer && casDrawer.classList.contains('is-open')) setCasDrawer(false);
    });

    function syncAllNavActive(filterKey, arMode) {
      filterBtns.forEach((b) => {
        const bf = b.getAttribute('data-cas-filter') || '';
        const bm = b.getAttribute('data-cas-ar-mode') || '';
        const match = bf === filterKey && (filterKey !== 'arrejuntao' || bm === (arMode || 'combinadas'));
        b.classList.toggle('is-active', match);
      });
    }

    if (arToTaquillaBtn) {
      arToTaquillaBtn.addEventListener('click', () => {
        activeFilter = 'arrejuntao';
        syncAllNavActive('arrejuntao', 'combinadas');
        applyCasinoFilters('combinadas');
      });
    }

    function applyCasinoFilters(arMode) {
      const q = (searchInp?.value || '').trim().toLowerCase();
      const isInternal = INTERNAL_PANELS.includes(activeFilter);

      chromeEls.forEach((el) => { el.style.display = isInternal ? 'none' : ''; });
      if (arPanel) arPanel.hidden = activeFilter !== 'arrejuntao';
      if (depPanel) depPanel.hidden = activeFilter !== 'deportes';
      if (recPanel) recPanel.hidden = activeFilter !== 'recargas';
      if (platSoloBar) platSoloBar.hidden = activeFilter !== 'plataforma';

      if (isInternal) {
        secBlocks.forEach((blk) => {
          const bKey = blk.getAttribute('data-cas-section-block') || '';
          blk.style.display = bKey === activeFilter ? '' : 'none';
        });
        if (emptyMsg) emptyMsg.hidden = true;
        if (activeFilter === 'arrejuntao' && arMode) activateEmbeddedArrejuntao(arMode);
        return;
      }

      let visibleTotal = 0;

      cards.forEach((card) => {
        const sec = card.getAttribute('data-cas-section') || '';
        const isNew = card.getAttribute('data-cas-new') === '1';
        const slug = card.getAttribute('data-cas-slug') || '';
        const hay = card.getAttribute('data-cas-search') || '';

        let ok = true;
        if (activeFilter === 'slots' || activeFilter === 'live' || activeFilter === 'crash' || activeFilter === 'mini') {
          ok = sec === activeFilter;
        } else if (activeFilter === 'new') {
          ok = isNew;
        } else if (activeFilter === 'fav') {
          ok = favSet.has(slug);
        }
        if (ok && q) ok = hay.includes(q);
        card.style.display = ok ? '' : 'none';
        if (ok) visibleTotal++;
      });

      secBlocks.forEach((blk) => {
        const bKey = blk.getAttribute('data-cas-section-block') || '';
        if (bKey === 'plataforma') {
          blk.style.display = (activeFilter === 'all' && !q) ? '' : 'none';
          return;
        }
        if (INTERNAL_PANELS.includes(bKey)) {
          blk.style.display = 'none';
          return;
        }
        if (bKey === 'rally' || bKey === 'arrejuntao-banner') {
          blk.style.display = (activeFilter === 'all' && !q) ? '' : 'none';
          return;
        }
        const hasVisible = Array.from(blk.querySelectorAll('[data-cas-card]')).some((c) => c.style.display !== 'none');
        blk.style.display = hasVisible ? '' : 'none';
      });

      if (emptyMsg) emptyMsg.hidden = visibleTotal > 0;
    }

    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        activeFilter = btn.getAttribute('data-cas-filter') || 'all';
        const arMode = btn.getAttribute('data-cas-ar-mode') || '';
        syncAllNavActive(activeFilter, arMode);
        setCasDrawer(false);
        applyCasinoFilters(arMode);
      });
    });

    casLobby.querySelectorAll('[data-cas-ar-open]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const mode = btn.getAttribute('data-cas-ar-open') || 'combinadas';
        activeFilter = 'arrejuntao';
        syncAllNavActive('arrejuntao', mode);
        setCasDrawer(false);
        applyCasinoFilters(mode);
        if (arPanel) arPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });

    casLobby.querySelectorAll('[data-cas-filter-jump]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const f = btn.getAttribute('data-cas-filter-jump') || 'all';
        activeFilter = f;
        syncAllNavActive(f, '');
        setCasDrawer(false);
        if (searchInp) searchInp.value = '';
        applyCasinoFilters();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    });

    if (searchInp) searchInp.addEventListener('input', applyCasinoFilters);

    casLobby.querySelectorAll('[data-cas-fav]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const slug = btn.getAttribute('data-cas-fav') || '';
        if (!slug) return;
        if (favSet.has(slug)) favSet.delete(slug); else favSet.add(slug);
        try { localStorage.setItem('sbp_casino_favs', JSON.stringify(Array.from(favSet))); } catch (err) {}
        syncFavStars();
        if (activeFilter === 'fav') applyCasinoFilters();
      });
    });

    const promoDock = casLobby.querySelector('[data-cas-promo-dock]');
    const promoClose = casLobby.querySelector('[data-cas-promo-close]');
    if (promoDock && promoClose) {
      promoClose.addEventListener('click', () => { promoDock.hidden = true; });
    }

    // Modal interactivo de juego.
    const modal = casLobby.querySelector('[data-sbp-casino-modal]');
    if (modal) {
      const mIco = modal.querySelector('[data-cas-m-ico]');
      const mTitle = modal.querySelector('[data-cas-m-title]');
      const mMeta = modal.querySelector('[data-cas-m-meta]');
      const modeBtns = Array.from(modal.querySelectorAll('[data-cas-mode]'));
      const balLbl = modal.querySelector('[data-cas-bal-label]');
      const balVal = modal.querySelector('[data-cas-bal-val]');
      const lastWinEl = modal.querySelector('[data-cas-last-win]');
      const boardEl = modal.querySelector('[data-cas-board]');
      const optsEl = modal.querySelector('[data-cas-engine-opts]');
      const resEl = modal.querySelector('[data-cas-result]');
      const stakeBtns = Array.from(modal.querySelectorAll('[data-cas-stake]'));
      const stakeBsEl = modal.querySelector('[data-cas-stake-bs]');
      const playBtn = modal.querySelector('[data-cas-play-btn]');
      const authNote = modal.querySelector('[data-cas-auth-note]');

      let curGame = null;
      let curMode = isLogged ? 'real' : 'demo';
      let curStake = 1.0;
      let curOpt = 'rojo';
      let curTarget = 2.0;

      function syncBalUI() {
        const b = curMode === 'real' ? realBalance : demoBalance;
        if (balLbl) balLbl.textContent = curMode === 'real' ? 'Billetera Única (Real)' : 'Saldo Demo Virtual';
        if (balVal) balVal.textContent = `$${b.toFixed(2)} USD`;
        if (authNote) authNote.hidden = !(curMode === 'real' && !isLogged);
        if (playBtn) playBtn.disabled = (curMode === 'real' && !isLogged);
      }

      function renderEngineStage() {
        if (!curGame || !boardEl || !optsEl) return;
        const eng = curGame.engine;
        optsEl.innerHTML = '';
        optsEl.hidden = true;

        if (eng === 'slot') {
          boardEl.innerHTML = `
            <div class="sbp-slot-grid" data-slot-grid>
              <div class="sbp-slot-cell">🍒</div><div class="sbp-slot-cell">⭐</div><div class="sbp-slot-cell">💎</div>
              <div class="sbp-slot-cell">7️⃣</div><div class="sbp-slot-cell">7️⃣</div><div class="sbp-slot-cell">7️⃣</div>
              <div class="sbp-slot-cell">🔔</div><div class="sbp-slot-cell">🍋</div><div class="sbp-slot-cell">🍒</div>
            </div>
            <div class="sbp-slot-paytable">7️⃣×3 = ×50 · 💎×3 = ×20 · ⭐×3 = ×10 · 🔔×3 = ×6 · 🍋×3 = ×3.5 · 🍒×3 = ×2.5</div>
          `;
          if (playBtn) playBtn.textContent = '🎰 GIRAR RODILLOS';
        } else if (eng === 'crash') {
          curTarget = 2.0;
          boardEl.innerHTML = `
            <div class="sbp-crash-screen">
              <div class="sbp-crash-plane" data-crash-plane>${curGame.icon}</div>
              <div class="sbp-crash-mult" data-crash-mult>1.00x</div>
              <small>Define tu Auto-Retiro y despega antes del Crash</small>
            </div>
          `;
          optsEl.hidden = false;
          optsEl.innerHTML = `
            <span>Auto-Retiro objetivo:</span>
            <div class="sbp-cas-opt-pills">
              ${[1.5, 2.0, 3.0, 5.0, 10.0].map((m) => `<button type="button" class="sbp-chip ${m === 2.0 ? 'sbp-chip--accent' : ''}" data-crash-target="${m}">${m.toFixed(1)}x</button>`).join('')}
            </div>
          `;
          optsEl.querySelectorAll('[data-crash-target]').forEach((b) => {
            b.addEventListener('click', () => {
              curTarget = parseFloat(b.getAttribute('data-crash-target') || '2') || 2.0;
              optsEl.querySelectorAll('[data-crash-target]').forEach((x) => x.classList.toggle('sbp-chip--accent', x === b));
            });
          });
          if (playBtn) playBtn.textContent = '🚀 DESPEGAR';
        } else if (eng === 'roulette') {
          curOpt = 'rojo';
          boardEl.innerHTML = `
            <div class="sbp-roul-screen">
              <div class="sbp-roul-ball is-red" data-roul-ball>0</div>
              <small>Ruleta Europea 0–36 · Pago instantáneo</small>
            </div>
          `;
          optsEl.hidden = false;
          optsEl.innerHTML = `
            <span>Tu jugada:</span>
            <div class="sbp-cas-opt-pills">
              <button type="button" class="sbp-chip sbp-chip--accent" data-opt-pick="rojo">🔴 Rojo (×2)</button>
              <button type="button" class="sbp-chip" data-opt-pick="negro">⚫ Negro (×2)</button>
              <button type="button" class="sbp-chip" data-opt-pick="par">Par (×2)</button>
              <button type="button" class="sbp-chip" data-opt-pick="impar">Impar (×2)</button>
              <button type="button" class="sbp-chip" data-opt-pick="verde">🟢 0 Verde (×36)</button>
            </div>
          `;
          optsEl.querySelectorAll('[data-opt-pick]').forEach((b) => {
            b.addEventListener('click', () => {
              curOpt = b.getAttribute('data-opt-pick') || 'rojo';
              optsEl.querySelectorAll('[data-opt-pick]').forEach((x) => x.classList.toggle('sbp-chip--accent', x === b));
            });
          });
          if (playBtn) playBtn.textContent = '🎡 GIRAR RULETA';
        } else if (eng === 'blackjack') {
          boardEl.innerHTML = `
            <div class="sbp-bj-screen">
              <div class="sbp-bj-row"><span>Crupier</span><div class="sbp-bj-cards" data-bj-dealer><span class="sbp-bj-card">A♠</span><span class="sbp-bj-card">?</span></div></div>
              <div class="sbp-bj-row"><span>Tu Mano</span><div class="sbp-bj-cards" data-bj-player><span class="sbp-bj-card">K♥</span><span class="sbp-bj-card">A♦</span></div></div>
            </div>
          `;
          if (playBtn) playBtn.textContent = '🃏 REPARTIR MANO';
        } else {
          curOpt = 'over50';
          boardEl.innerHTML = `
            <div class="sbp-dice-screen">
              <div class="sbp-dice-num" data-dice-num>50</div>
              <small>Lanzamiento Provably Fair (1 – 100)</small>
            </div>
          `;
          optsEl.hidden = false;
          optsEl.innerHTML = `
            <span>Predicción:</span>
            <div class="sbp-cas-opt-pills">
              <button type="button" class="sbp-chip sbp-chip--accent" data-opt-pick="over50">&gt; 50 (×1.95)</button>
              <button type="button" class="sbp-chip" data-opt-pick="under50">&le; 50 (×1.95)</button>
              <button type="button" class="sbp-chip" data-opt-pick="over75">&gt; 75 (×3.80)</button>
              <button type="button" class="sbp-chip" data-opt-pick="over90">&gt; 90 (×9.50)</button>
            </div>
          `;
          optsEl.querySelectorAll('[data-opt-pick]').forEach((b) => {
            b.addEventListener('click', () => {
              curOpt = b.getAttribute('data-opt-pick') || 'over50';
              optsEl.querySelectorAll('[data-opt-pick]').forEach((x) => x.classList.toggle('sbp-chip--accent', x === b));
            });
          });
          if (playBtn) playBtn.textContent = '🎲 LANZAR AHORA';
        }
      }

      function openGameByCard(card, desiredMode) {
        if (!card) return;
        curGame = {
          slug: card.getAttribute('data-cas-slug') || '',
          title: card.getAttribute('data-cas-title') || 'Juego',
          engine: card.getAttribute('data-cas-engine') || 'slot',
          provider: card.getAttribute('data-cas-provider') || 'Sportsbet',
          rtp: card.getAttribute('data-cas-rtp') || '96.5%',
          icon: card.getAttribute('data-cas-icon') || '🎰',
        };
        curMode = desiredMode === 'real' ? (isLogged ? 'real' : 'real') : 'demo';
        if (mIco) mIco.textContent = curGame.icon;
        if (mTitle) mTitle.textContent = curGame.title;
        if (mMeta) mMeta.textContent = `${curGame.provider} · RTP ${curGame.rtp}`;
        modeBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-cas-mode') === curMode));
        if (resEl) { resEl.className = 'sbp-cas-result'; resEl.innerHTML = 'Elige tu apuesta y presiona <strong>Jugar</strong> para comenzar.'; }
        if (lastWinEl) lastWinEl.textContent = '$0.00';
        renderEngineStage();
        syncBalUI();
        modal.hidden = false;
        document.body.classList.add('sbp-no-scroll');
      }

      function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('sbp-no-scroll');
      }

      cards.forEach((card) => {
        card.querySelectorAll('[data-cas-launch]').forEach((btn) => {
          btn.addEventListener('click', (e) => {
            e.stopPropagation();
            openGameByCard(card, btn.getAttribute('data-cas-launch') || 'demo');
          });
        });
        card.addEventListener('click', () => openGameByCard(card, isLogged ? 'real' : 'demo'));
      });

      casLobby.querySelectorAll('[data-cas-quick-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const slug = btn.getAttribute('data-cas-quick-open') || '';
          const match = cards.find((c) => c.getAttribute('data-cas-slug') === slug);
          if (match) openGameByCard(match, isLogged ? 'real' : 'demo');
        });
      });

      modal.querySelectorAll('[data-cas-modal-close]').forEach((b) => b.addEventListener('click', closeModal));
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) closeModal(); });

      modeBtns.forEach((b) => {
        b.addEventListener('click', () => {
          curMode = b.getAttribute('data-cas-mode') || 'demo';
          modeBtns.forEach((x) => x.classList.toggle('is-active', x === b));
          syncBalUI();
        });
      });

      stakeBtns.forEach((b) => {
        b.addEventListener('click', () => {
          curStake = parseFloat(b.getAttribute('data-cas-stake') || '1') || 1.0;
          stakeBtns.forEach((x) => x.classList.toggle('sbp-chip--accent', x === b));
          if (stakeBsEl) stakeBsEl.textContent = `≈ Bs. ${(curStake * rateBs).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        });
      });

      if (playBtn) {
        playBtn.addEventListener('click', async () => {
          if (!curGame) return;
          if (curMode === 'demo' && demoBalance < curStake) {
            demoBalance = 1000.0;
          }
          playBtn.disabled = true;
          const prevLabel = playBtn.textContent;
          playBtn.textContent = 'Jugando...';
          if (resEl) { resEl.className = 'sbp-cas-result'; resEl.textContent = 'Resolviendo jugada en servidor seguro...'; }

          try {
            const res = await fetch(`${cfg.restUrl}casino/play`, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                ...(cfg.nonce ? { 'X-WP-Nonce': cfg.nonce } : {}),
              },
              body: JSON.stringify({
                game_slug: curGame.slug,
                mode: curMode,
                stake: curStake,
                bet_option: curOpt,
                target_mult: curTarget,
              }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
              throw new Error(data.message || 'No se pudo procesar la jugada.');
            }

            if (curMode === 'real' && typeof data.balance_available === 'number') {
              realBalance = data.balance_available;
              document.querySelectorAll('[data-sbp-wallet-balance]').forEach((el) => {
                el.textContent = `$${realBalance.toFixed(2)} USD`;
              });
            } else if (curMode === 'demo') {
              demoBalance = Math.max(0, demoBalance - curStake + Number(data.payout || 0));
            }

            const out = data.outcome || {};
            if (curGame.engine === 'slot' && Array.isArray(out.reels)) {
              const grid = boardEl.querySelector('[data-slot-grid]');
              if (grid) {
                grid.innerHTML = out.reels.flat().map((s) => `<div class="sbp-slot-cell ${data.won ? 'is-win' : ''}">${s}</div>`).join('');
              }
            } else if (curGame.engine === 'crash') {
              const mEl = boardEl.querySelector('[data-crash-mult]');
              if (mEl) {
                mEl.textContent = `${Number(out.crash_point || 1).toFixed(2)}x`;
                mEl.style.color = data.won ? '#16A34A' : '#DC2626';
              }
            } else if (curGame.engine === 'roulette') {
              const bEl = boardEl.querySelector('[data-roul-ball]');
              if (bEl) {
                bEl.textContent = String(out.number ?? 0);
                bEl.className = `sbp-roul-ball ${out.color === 'verde' ? 'is-green' : (out.color === 'negro' ? 'is-black' : 'is-red')}`;
              }
            } else if (curGame.engine === 'blackjack') {
              const dEl = boardEl.querySelector('[data-bj-dealer]');
              const pEl = boardEl.querySelector('[data-bj-player]');
              if (dEl && Array.isArray(out.dealer_cards)) dEl.innerHTML = out.dealer_cards.map((c) => `<span class="sbp-bj-card">${c}</span>`).join('') + `<em class="sbp-bj-score">${out.dealer_score}</em>`;
              if (pEl && Array.isArray(out.player_cards)) pEl.innerHTML = out.player_cards.map((c) => `<span class="sbp-bj-card">${c}</span>`).join('') + `<em class="sbp-bj-score">${out.player_score}</em>`;
            } else if (curGame.engine === 'dice') {
              const nEl = boardEl.querySelector('[data-dice-num]');
              if (nEl) {
                nEl.textContent = String(out.roll ?? 50);
                nEl.style.color = data.won ? '#16A34A' : '#DC2626';
              }
            }

            if (lastWinEl) lastWinEl.textContent = `$${Number(data.payout || 0).toFixed(2)}`;
            if (resEl) {
              resEl.className = `sbp-cas-result ${data.won ? 'is-win' : 'is-loss'}`;
              resEl.innerHTML = `<strong>${out.summary || ''}</strong> ${data.won ? `· Premio: <strong>$${Number(data.payout).toFixed(2)} USD</strong> (Bs. ${Number(data.payout_bs || 0).toLocaleString('es-VE', { minimumFractionDigits: 2 })})` : ''} <small style="display:block;opacity:0.75;margin-top:3px;">Hash verificación: ${data.round_hash || ''}</small>`;
            }
            syncBalUI();
          } catch (err) {
            if (resEl) {
              resEl.className = 'sbp-cas-result is-loss';
              resEl.textContent = err.message || 'Error al jugar.';
            }
          } finally {
            playBtn.disabled = (curMode === 'real' && !isLogged);
            playBtn.textContent = prevLabel;
          }
        });
      }
    }

    syncFavStars();
    applyCasinoFilters();

    // 7c. Sportsbook & Parley Betslip interno dentro del Casino VIP.
    const sbRoot = casLobby.querySelector('[data-sbp-casino-parley]');
    if (sbRoot) {
      const sbRate = Math.max(1, parseFloat(sbRoot.getAttribute('data-rate') || String(rateBs)) || 50);
      const statusTabs = Array.from(sbRoot.querySelectorAll('[data-sb-status]'));
      const sportBtns = Array.from(sbRoot.querySelectorAll('[data-sb-sport]'));
      const rows = Array.from(sbRoot.querySelectorAll('[data-sb-row]'));
      const pickBtns = Array.from(sbRoot.querySelectorAll('[data-sb-pick]'));
      const legsEl = sbRoot.querySelector('[data-sb-legs]');
      const countEl = sbRoot.querySelector('[data-sb-count]');
      const oddEl = sbRoot.querySelector('[data-sb-total-odd]');
      const payoutEl = sbRoot.querySelector('[data-sb-payout]');
      const stakeEl = sbRoot.querySelector('[data-sb-stake]');
      const qStakeBtns = Array.from(sbRoot.querySelectorAll('[data-sb-qstake]'));
      const reserveBtn = sbRoot.querySelector('[data-sb-reserve]');
      const clearBtn = sbRoot.querySelector('[data-sb-clear]');
      const fbEl = sbRoot.querySelector('[data-sb-feedback]');
      const mentorRangeBtns = Array.from(sbRoot.querySelectorAll('[data-sb-mentor-target]'));
      const mentorRunBtn = sbRoot.querySelector('[data-sb-mentor-run]');

      let sbStatus = 'all';
      let sbSport = 'all';
      let mentorLegsCount = 2;
      const slipMap = new Map(); // matchId -> pick object (1 pick por partido)

      function filterSbRows() {
        rows.forEach((r) => {
          const okSt = sbStatus === 'all' || r.getAttribute('data-sb-status') === sbStatus;
          const okSp = sbSport === 'all' || r.getAttribute('data-sb-sport') === sbSport;
          r.style.display = (okSt && okSp) ? '' : 'none';
        });
      }

      function syncPickButtons() {
        const activeIds = new Set(Array.from(slipMap.values()).map((p) => p.pickId));
        pickBtns.forEach((b) => {
          b.classList.toggle('is-selected', activeIds.has(b.getAttribute('data-pick-id') || ''));
        });
      }

      function renderBetslip() {
        const list = Array.from(slipMap.values());
        const stake = Math.max(0, parseFloat(stakeEl?.value || '5') || 0);
        const totalOdd = list.length > 0 ? list.reduce((acc, it) => acc * it.odd, 1) : 0;
        const winUsd = stake * totalOdd;
        const winBs = winUsd * sbRate;

        if (countEl) countEl.textContent = `${list.length} ${list.length === 1 ? 'logro' : 'logros'}`;
        if (oddEl) oddEl.textContent = `${totalOdd.toFixed(2)}×`;
        if (payoutEl) {
          payoutEl.textContent = `$${winUsd.toFixed(2)} (Bs ${winBs.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })})`;
        }
        if (reserveBtn) reserveBtn.disabled = list.length === 0;

        if (legsEl) {
          if (list.length === 0) {
            legsEl.innerHTML = '<div class="sbp-sb-empty"><strong>Tu cupón está vacío</strong><small>Selecciona cuotas de los partidos a la izquierda para armar tu Parley combinado.</small></div>';
          } else {
            legsEl.innerHTML = list.map((it) => `
              <div class="sbp-sb-leg">
                <div>
                  <strong>${it.match}</strong>
                  <small>${it.market}</small>
                </div>
                <div class="sbp-sb-leg__r">
                  <span>${it.odd.toFixed(2)}</span>
                  <button type="button" data-sb-rm="${it.matchId}" aria-label="Quitar">&times;</button>
                </div>
              </div>
            `).join('');
            legsEl.querySelectorAll('[data-sb-rm]').forEach((rm) => {
              rm.addEventListener('click', () => {
                slipMap.delete(rm.getAttribute('data-sb-rm') || '');
                syncPickButtons();
                renderBetslip();
              });
            });
          }
        }
      }

      statusTabs.forEach((t) => {
        t.addEventListener('click', () => {
          sbStatus = t.getAttribute('data-sb-status') || 'all';
          statusTabs.forEach((x) => x.classList.toggle('is-active', x === t));
          filterSbRows();
        });
      });

      sportBtns.forEach((b) => {
        b.addEventListener('click', () => {
          sbSport = b.getAttribute('data-sb-sport') || 'all';
          sportBtns.forEach((x) => x.classList.toggle('is-active', x === b));
          filterSbRows();
        });
      });

      pickBtns.forEach((b) => {
        b.addEventListener('click', () => {
          const matchId = b.getAttribute('data-match-id') || '';
          const pickId = b.getAttribute('data-pick-id') || '';
          const existing = slipMap.get(matchId);
          if (existing && existing.pickId === pickId) {
            slipMap.delete(matchId);
          } else {
            slipMap.set(matchId, {
              matchId,
              pickId,
              match: b.getAttribute('data-match') || '',
              market: b.getAttribute('data-market') || '',
              odd: parseFloat(b.getAttribute('data-odd') || '1') || 1,
            });
          }
          if (fbEl) fbEl.hidden = true;
          syncPickButtons();
          renderBetslip();
        });
      });

      if (stakeEl) stakeEl.addEventListener('input', renderBetslip);
      qStakeBtns.forEach((q) => {
        q.addEventListener('click', () => {
          if (stakeEl) stakeEl.value = q.getAttribute('data-sb-qstake') || '5';
          qStakeBtns.forEach((x) => x.classList.toggle('is-active', x === q));
          renderBetslip();
        });
      });

      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          slipMap.clear();
          if (fbEl) fbEl.hidden = true;
          syncPickButtons();
          renderBetslip();
        });
      }

      if (reserveBtn) {
        reserveBtn.addEventListener('click', () => {
          const list = Array.from(slipMap.values());
          if (list.length === 0) return;
          const code = 'PAR-' + Math.random().toString(36).slice(2, 7).toUpperCase();
          const totalOdd = list.reduce((a, i) => a * i.odd, 1);
          const stake = Math.max(0.5, parseFloat(stakeEl?.value || '5') || 5);
          const summary = `Parley ${code} (${list.length} logros · Cuota ${totalOdd.toFixed(2)}× · Apuesta $${stake.toFixed(2)} → Ganancia $${(stake * totalOdd).toFixed(2)})\n` +
            list.map((i, idx) => `${idx + 1}. ${i.match} — ${i.market} (${i.odd.toFixed(2)})`).join('\n');
          if (navigator.clipboard) navigator.clipboard.writeText(summary).catch(() => {});
          if (fbEl) {
            fbEl.hidden = false;
            fbEl.innerHTML = `<strong>✓ Cupón ${code} generado y copiado</strong><small>${list.length} logros · Cuota ${totalOdd.toFixed(2)}× · Ganancia est.: $${(stake * totalOdd).toFixed(2)} USD</small>`;
          }
        });
      }

      mentorRangeBtns.forEach((b) => {
        b.addEventListener('click', () => {
          const t = parseInt(b.getAttribute('data-sb-mentor-target') || '3', 10);
          mentorLegsCount = t >= 20 ? 4 : (t >= 8 ? 3 : 2);
          mentorRangeBtns.forEach((x) => x.classList.toggle('is-active', x === b));
        });
      });

      if (mentorRunBtn) {
        mentorRunBtn.addEventListener('click', () => {
          slipMap.clear();
          const shuffledRows = [...rows].sort(() => Math.random() - 0.5).slice(0, mentorLegsCount);
          shuffledRows.forEach((r) => {
            const btns = Array.from(r.querySelectorAll('[data-sb-pick]'));
            if (btns.length === 0) return;
            const pick = btns[Math.floor(Math.random() * Math.min(3, btns.length))];
            slipMap.set(pick.getAttribute('data-match-id') || '', {
              matchId: pick.getAttribute('data-match-id') || '',
              pickId: pick.getAttribute('data-pick-id') || '',
              match: pick.getAttribute('data-match') || '',
              market: pick.getAttribute('data-market') || '',
              odd: parseFloat(pick.getAttribute('data-odd') || '1') || 1,
            });
          });
          syncPickButtons();
          renderBetslip();
        });
      }

      renderBetslip();
    }

    // 7d. Configurador Interactivo de Plataforma Casino VIP (Límites, Cajero, Bonos, Agentes, KYC/AML y Riesgo).
    const platModal = casLobby.querySelector('[data-sbp-platform-modal]');
    if (platModal) {
      const platTabs = Array.from(platModal.querySelectorAll('[data-plat-tab]'));
      const platPanes = Array.from(platModal.querySelectorAll('[data-plat-pane]'));
      const platForm = platModal.querySelector('[data-sbp-platform-form]');
      const platFb = platModal.querySelector('[data-plat-feedback]');
      const platSaveBtn = platModal.querySelector('[data-plat-save-btn]');

      function switchPlatTab(key) {
        const target = key || 'limites';
        platTabs.forEach((t) => t.classList.toggle('is-active', t.getAttribute('data-plat-tab') === target));
        platPanes.forEach((p) => { p.hidden = p.getAttribute('data-plat-pane') !== target; });
      }

      function openPlatModal(tabKey) {
        switchPlatTab(tabKey || 'limites');
        if (platFb) platFb.hidden = true;
        platModal.hidden = false;
        document.body.classList.add('sbp-no-scroll');
      }

      function closePlatModal() {
        platModal.hidden = true;
        document.body.classList.remove('sbp-no-scroll');
      }

      casLobby.querySelectorAll('[data-cas-plat-open]').forEach((btn) => {
        btn.addEventListener('click', () => openPlatModal(btn.getAttribute('data-cas-plat-open') || 'limites'));
      });
      platModal.querySelectorAll('[data-plat-modal-close]').forEach((b) => b.addEventListener('click', closePlatModal));
      platTabs.forEach((t) => t.addEventListener('click', () => switchPlatTab(t.getAttribute('data-plat-tab'))));
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !platModal.hidden) closePlatModal();
      });

      if (platForm) {
        platForm.addEventListener('submit', async (e) => {
          e.preventDefault();
          const fd = new FormData(platForm);
          const payload = {
            daily_deposit_limit_usd: parseFloat(fd.get('daily_deposit_limit_usd') || '500'),
            cooling_off_hours: parseInt(fd.get('cooling_off_hours') || '24', 10),
            self_exclusion_enabled: platForm.querySelector('[name="self_exclusion_enabled"]')?.checked ? 1 : 0,
            auto_approve_payout_usd: parseFloat(fd.get('auto_approve_payout_usd') || '100'),
            manual_review_threshold_usd: parseFloat(fd.get('manual_review_threshold_usd') || '250'),
            payment_cascade_enabled: platForm.querySelector('[name="payment_cascade_enabled"]')?.checked ? 1 : 0,
            welcome_bonus_pct: parseInt(fd.get('welcome_bonus_pct') || '100', 10),
            bonus_rollover_x: parseInt(fd.get('bonus_rollover_x') || '15', 10),
            cashback_pct: parseInt(fd.get('cashback_pct') || '10', 10),
            free_spins_welcome: parseInt(fd.get('free_spins_welcome') || '50', 10),
            agent_model: String(fd.get('agent_model') || 'revshare'),
            agent_revshare_pct: parseInt(fd.get('agent_revshare_pct') || '30', 10),
            agent_cpa_usd: parseFloat(fd.get('agent_cpa_usd') || '15'),
            agent_levels: parseInt(fd.get('agent_levels') || '3', 10),
            kyc_required_payout_usd: parseFloat(fd.get('kyc_required_payout_usd') || '100'),
            deposit_velocity_limit_hr: parseInt(fd.get('deposit_velocity_limit_hr') || '5', 10),
            multi_account_block: platForm.querySelector('[name="multi_account_block"]')?.checked ? 1 : 0,
            audit_trail_enabled: platForm.querySelector('[name="audit_trail_enabled"]')?.checked ? 1 : 0,
          };

          if (platSaveBtn) { platSaveBtn.disabled = true; platSaveBtn.textContent = 'Guardando...'; }
          try {
            const res = await fetch(`${cfg.restUrl}casino/platform-config`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
              body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'No se pudo guardar la configuración.');
            const saved = data.config || payload;
            Object.keys(saved).forEach((k) => {
              casLobby.querySelectorAll(`[data-plat-val="${k}"]`).forEach((el) => {
                el.textContent = String(saved[k]);
              });
            });
            if (platFb) {
              platFb.hidden = false;
              platFb.className = 'sbp-plat-feedback is-ok';
              platFb.textContent = `✓ ${data.message || 'Reglas guardadas correctamente.'}`;
            }
          } catch (err) {
            if (platFb) {
              platFb.hidden = false;
              platFb.className = 'sbp-plat-feedback is-err';
              platFb.textContent = err.message || 'Error al guardar.';
            }
          } finally {
            if (platSaveBtn) { platSaveBtn.disabled = false; platSaveBtn.textContent = 'Guardar Reglas de Plataforma'; }
          }
        });
      }
    }
  }

  // 7. Lista de espera para Casino Online (Fase 2).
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
  // 8d. Pestañas interactivas de la sección Fórmula 1 — Temporada 2026.
  document.querySelectorAll('[data-sbp-f1-hub]').forEach((hub) => {
    const tabs = hub.querySelectorAll('[data-f1-tab]');
    const panels = hub.querySelectorAll('[data-f1-panel]');
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const key = tab.getAttribute('data-f1-tab') || 'calendario';
        tabs.forEach((t) => {
          const active = t === tab;
          t.classList.toggle('is-active', active);
          t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => {
          p.hidden = p.getAttribute('data-f1-panel') !== key;
        });
      });
    });
  });

  // 8c. Sección interactiva de Pronósticos para Parley (filtros + calculadora combinada + copiar).
  document.querySelectorAll('[data-sbp-parlay-hub]').forEach((hub) => {
    const filterBtns = hub.querySelectorAll('[data-parlay-filter]');
    const cards = hub.querySelectorAll('[data-pick-card]');
    const toggleBtns = hub.querySelectorAll('[data-parlay-toggle]');
    const legsEl = hub.querySelector('[data-parlay-legs]');
    const countEl = hub.querySelector('[data-parlay-count]');
    const oddsEl = hub.querySelector('[data-parlay-total-odds]');
    const payoutEl = hub.querySelector('[data-parlay-payout]');
    const stakeInput = hub.querySelector('[data-parlay-stake]');
    const copyBtn = hub.querySelector('[data-parlay-copy]');
    const clearBtn = hub.querySelector('[data-parlay-clear]');

    const selected = new Map();

    // Inicializar picks preseleccionados.
    toggleBtns.forEach((btn) => {
      if (btn.classList.contains('is-active')) {
        const id = btn.getAttribute('data-pick-id') || '';
        selected.set(id, {
          id,
          match: btn.getAttribute('data-pick-match') || '',
          label: btn.getAttribute('data-pick-label') || '',
          odds: parseFloat(btn.getAttribute('data-pick-odds') || '1') || 1,
        });
      }
    });

    function renderParlay() {
      const list = Array.from(selected.values());
      const stake = Math.max(0, parseFloat(stakeInput?.value || '10') || 0);
      const totalOdds = list.length > 0 ? list.reduce((acc, item) => acc * item.odds, 1) : 0;
      const estPayout = stake * totalOdds;

      if (countEl) {
        countEl.textContent = `${list.length} ${list.length === 1 ? 'logro' : 'logros'}`;
      }
      if (oddsEl) {
        oddsEl.textContent = list.length > 0 ? `${totalOdds.toFixed(2)}x` : '0.00x';
      }
      if (payoutEl) {
        payoutEl.textContent = `$${estPayout.toFixed(2)}`;
      }
      if (legsEl) {
        if (list.length === 0) {
          legsEl.innerHTML = '<p class="sbp-parlay-empty">Selecciona 2 o más pronósticos a la izquierda para calcular tu Parley.</p>';
        } else {
          legsEl.innerHTML = list.map((item) => `
            <div class="sbp-parlay-leg">
              <div>
                <strong>${item.match}</strong>
                <span>${item.label}</span>
              </div>
              <div class="sbp-parlay-leg__right">
                <em>${item.odds.toFixed(2)}</em>
                <button type="button" data-parlay-remove="${item.id}" aria-label="Quitar">✕</button>
              </div>
            </div>
          `).join('');

          legsEl.querySelectorAll('[data-parlay-remove]').forEach((rmBtn) => {
            rmBtn.addEventListener('click', () => {
              const id = rmBtn.getAttribute('data-parlay-remove') || '';
              selected.delete(id);
              syncCardButtons();
              renderParlay();
            });
          });
        }
      }
    }

    function syncCardButtons() {
      toggleBtns.forEach((btn) => {
        const id = btn.getAttribute('data-pick-id') || '';
        const isPicked = selected.has(id);
        btn.classList.toggle('is-active', isPicked);
        btn.textContent = isPicked ? '✓ En tu Parley (Quitar)' : '+ Añadir a mi Parley';
        const card = btn.closest('[data-pick-card]');
        if (card) card.classList.toggle('is-picked', isPicked);
      });
    }

    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const filter = btn.getAttribute('data-parlay-filter') || 'all';
        filterBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        cards.forEach((card) => {
          const sp = card.getAttribute('data-pick-sport') || '';
          card.style.display = (filter === 'all' || sp === filter) ? '' : 'none';
        });
      });
    });

    toggleBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-pick-id') || '';
        if (selected.has(id)) {
          selected.delete(id);
        } else {
          selected.set(id, {
            id,
            match: btn.getAttribute('data-pick-match') || '',
            label: btn.getAttribute('data-pick-label') || '',
            odds: parseFloat(btn.getAttribute('data-pick-odds') || '1') || 1,
          });
        }
        syncCardButtons();
        renderParlay();
      });
    });

    if (stakeInput) {
      stakeInput.addEventListener('input', renderParlay);
    }

    hub.querySelectorAll('[data-parlay-quick]').forEach((qBtn) => {
      qBtn.addEventListener('click', () => {
        if (stakeInput) {
          stakeInput.value = qBtn.getAttribute('data-parlay-quick') || '10';
          renderParlay();
        }
      });
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        selected.clear();
        syncCardButtons();
        renderParlay();
      });
    }

    if (copyBtn) {
      copyBtn.addEventListener('click', async () => {
        const list = Array.from(selected.values());
        if (list.length === 0) return;
        const totalOdds = list.reduce((acc, item) => acc * item.odds, 1);
        const stake = Math.max(0, parseFloat(stakeInput?.value || '10') || 0);
        const text = [
          'Pronósticos Parley — Sportsbet Parlay',
          ...list.map((i, idx) => `${idx + 1}. ${i.match}: ${i.label} (${i.odds.toFixed(2)})`),
          `Cuota combinada: ${totalOdds.toFixed(2)}x | Estimado ($${stake}): $${(stake * totalOdds).toFixed(2)}`,
          'https://sportsbetparlay.com/pronosticos-parley/',
        ].join('\n');
        try {
          await navigator.clipboard.writeText(text);
          const prev = copyBtn.textContent;
          copyBtn.textContent = '¡Parley copiado al portapapeles!';
          setTimeout(() => { copyBtn.textContent = prev; }, 2000);
        } catch (e) {
          window.prompt('Copia tu Parley:', text);
        }
      });
    }

    renderParlay();
  });

  // 8b. Selector interactivo de Videos y Resúmenes Deportivos en portada.
  document.querySelectorAll('[data-sbp-video-hub]').forEach((hub) => {
    const poster = hub.querySelector('[data-video-poster]');
    const catEl = hub.querySelector('[data-video-cat]');
    const titleEl = hub.querySelector('[data-video-title]');
    const durEl = hub.querySelector('[data-video-duration]');
    const ytLink = hub.querySelector('[data-video-link]');
    const secLink = hub.querySelector('[data-video-section-link]');
    const items = hub.querySelectorAll('[data-video-pick]');

    items.forEach((btn) => {
      btn.addEventListener('click', () => {
        items.forEach((b) => b.classList.toggle('is-active', b === btn));
        if (poster) poster.src = btn.getAttribute('data-v-thumb') || '';
        if (catEl) catEl.textContent = btn.getAttribute('data-v-cat') || '';
        if (titleEl) titleEl.textContent = btn.getAttribute('data-v-title') || '';
        if (durEl) durEl.textContent = `Duración: ${btn.getAttribute('data-v-dur') || ''}`;
        if (ytLink) ytLink.href = btn.getAttribute('data-v-yt') || '#';
        if (secLink) secLink.href = btn.getAttribute('data-v-link') || '/en-vivo/';
      });
    });
  });

  // 8c. Portada Destacada #1: UEFA Champions League + "Qué ver en el fútbol internacional hoy"
  //     Reproductor con 3 fases por encuentro (Previa · Durante el Partido · Post-Partido) y reloj VET.
  document.querySelectorAll('[data-sbp-matchday-hub]').forEach((hub) => {
    const posterEl = hub.querySelector('[data-md-poster]');
    const tourneyEl = hub.querySelector('[data-md-tourney]');
    const statusBadgeEl = hub.querySelector('[data-md-status-badge]');
    const homeCrestEl = hub.querySelector('[data-md-home-crest]');
    const awayCrestEl = hub.querySelector('[data-md-away-crest]');
    const homeNameEl = hub.querySelector('[data-md-home-name]');
    const awayNameEl = hub.querySelector('[data-md-away-name]');
    const scoreEl = hub.querySelector('[data-md-score]');
    const playInlineBtns = Array.from(hub.querySelectorAll('[data-md-play-inline]'));
    const embedWrapEl = hub.querySelector('[data-md-embed-wrap]');
    const embedFrameEl = hub.querySelector('[data-md-embed-frame]');
    const embedCaptionEl = hub.querySelector('[data-md-embed-caption]');
    const embedExtEl = hub.querySelector('[data-md-embed-ext]');
    const embedCloseBtn = hub.querySelector('[data-md-embed-close]');
    const videoTitleEl = hub.querySelector('[data-md-video-title]');
    const summaryEl = hub.querySelector('[data-md-summary]');
    const venueEl = hub.querySelector('[data-md-venue]');
    const channelEl = hub.querySelector('[data-md-channel]');
    const watchBtnEl = hub.querySelector('[data-md-watch-btn]');
    const watchLabelEl = hub.querySelector('[data-md-watch-label]');
    const phaseBtns = Array.from(hub.querySelectorAll('[data-md-phase]'));
    const uclCards = Array.from(hub.querySelectorAll('.sbp-ucl-match-card[data-md-select]'));
    const agendaRows = Array.from(hub.querySelectorAll('[data-md-row]'));
    const filterBtns = Array.from(hub.querySelectorAll('[data-md-filter]'));
    const vetClockEl = hub.querySelector('[data-vet-clock] strong');
    const playerEl = hub.querySelector('[data-md-player]');

    let currentMatch = null;
    let currentPhase = 'post';
    let embedOpen = false;
    let embedReqSeq = 0;

    function parseMatchAttr(el) {
      const raw = el ? el.getAttribute('data-md-match') : '';
      if (!raw) return null;
      try {
        return JSON.parse(raw);
      } catch (e) {
        return null;
      }
    }

    function computeAutoPhase(match) {
      if (!match) return 'pre';
      if (match.kickoff_iso) {
        const koMs = Date.parse(match.kickoff_iso);
        if (!Number.isNaN(koMs)) {
          const diffMin = Math.floor((Date.now() - koMs) / 60000);
          if (diffMin >= 0 && diffMin <= 125) return 'live';
          if (diffMin > 125) return 'post';
          return 'pre';
        }
      }
      return match.default_phase || 'post';
    }

    function buildCrestMarkup(name, abbr, color, logoUrl, size) {
      const safeName = String(name || '').replace(/"/g, '&quot;');
      const safeAbbr = String(abbr || 'FC').replace(/</g, '&lt;');
      const safeColor = String(color || '#1D4ED8').replace(/"/g, '');
      const s = Number(size) || 44;
      if (logoUrl) {
        const safeUrl = String(logoUrl).replace(/"/g, '&quot;');
        return `<img class="sbp-md-crest" src="${safeUrl}" alt="${safeName}" width="${s}" height="${s}" onerror="this.style.display='none';if(this.nextElementSibling){this.nextElementSibling.style.display='inline-flex';}" /><span class="sbp-md-shield" style="--club-bg:${safeColor};width:${s}px;height:${s}px;display:none;" aria-hidden="true">${safeAbbr}</span>`;
      }
      return `<span class="sbp-md-shield" style="--club-bg:${safeColor};width:${s}px;height:${s}px;" aria-hidden="true">${safeAbbr}</span>`;
    }

    function renderMatchPlayer(match, requestedPhase) {
      if (!match || !match.videos) return;
      currentMatch = match;
      const phase = ['pre', 'live', 'post'].includes(requestedPhase) ? requestedPhase : computeAutoPhase(match);
      currentPhase = phase;
      const vid = match.videos[phase] || match.videos.post || match.videos.pre;

      if (posterEl && match.image) {
        posterEl.src = match.image;
        posterEl.alt = `${match.home || ''} vs ${match.away || ''}`;
      }
      if (tourneyEl) {
        tourneyEl.textContent = `${match.tournament || ''} · ${match.stage || ''}`.replace(/^\s*·\s*|\s*·\s*$/g, '');
      }
      if (statusBadgeEl) {
        statusBadgeEl.classList.remove('is-pre', 'is-live', 'is-post');
        statusBadgeEl.classList.add(`is-${phase}`);
        statusBadgeEl.textContent =
          phase === 'live'
            ? '● EN VIVO · ENCUENTRO'
            : phase === 'post'
            ? '✓ POST-PARTIDO · RESUMEN'
            : '⏱ PREVIA ACTIVA';
      }
      if (homeCrestEl) {
        homeCrestEl.innerHTML = buildCrestMarkup(match.home, match.home_abbr, match.home_color, match.home_logo, 44);
      }
      if (awayCrestEl) {
        awayCrestEl.innerHTML = buildCrestMarkup(match.away, match.away_abbr, match.away_color, match.away_logo, 44);
      }
      if (homeNameEl) homeNameEl.textContent = match.home || '';
      if (awayNameEl) awayNameEl.textContent = match.away || '';
      if (scoreEl) scoreEl.textContent = match.score ? match.score : (match.time_vet || 'HOY');
      if (videoTitleEl && vid) videoTitleEl.textContent = vid.title || '';
      if (summaryEl) summaryEl.textContent = match.summary || '';
      if (venueEl) venueEl.textContent = `🏟️ ${match.venue || ''}`;
      if (channelEl) channelEl.textContent = `📺 ${match.channel || ''}`;
      if (watchBtnEl && vid) watchBtnEl.href = vid.url || '#';
      if (watchLabelEl && vid) watchLabelEl.textContent = vid.label || 'Ver Video';

      phaseBtns.forEach((btn) => {
        const isAct = btn.getAttribute('data-md-phase') === phase;
        btn.classList.toggle('is-active', isAct);
        btn.setAttribute('aria-selected', isAct ? 'true' : 'false');
      });

      uclCards.forEach((card) => {
        const m = parseMatchAttr(card);
        card.classList.toggle('is-active', Boolean(m && m.id === match.id));
      });
      agendaRows.forEach((row) => {
        const m = parseMatchAttr(row);
        row.classList.toggle('is-selected', Boolean(m && m.id === match.id));
      });
    }

    function closeInlineEmbed() {
      embedOpen = false;
      embedReqSeq += 1;
      if (embedWrapEl) embedWrapEl.hidden = true;
      if (embedFrameEl) embedFrameEl.innerHTML = '';
    }

    async function openInlineEmbed(match, phase) {
      if (!match || !match.videos || !embedWrapEl || !embedFrameEl) return;
      const vid = match.videos[phase] || match.videos.post || match.videos.pre;
      if (!vid) return;

      embedOpen = true;
      const reqId = ++embedReqSeq;
      embedWrapEl.hidden = false;
      if (embedCaptionEl) {
        embedCaptionEl.textContent = `${match.home} vs ${match.away} · ${vid.label || ''}`;
      }
      if (embedExtEl) {
        embedExtEl.href = vid.url || '#';
      }

      function mountIframe(embedUrl, watchUrl) {
        if (reqId !== embedReqSeq) return;
        if (embedExtEl && watchUrl) embedExtEl.href = watchUrl;
        if (watchBtnEl && watchUrl) watchBtnEl.href = watchUrl;
        const safeSrc = String(embedUrl).replace(/"/g, '&quot;');
        const safeTitle = String(vid.title || 'Video deportivo').replace(/"/g, '&quot;');
        embedFrameEl.innerHTML = `<iframe src="${safeSrc}" title="${safeTitle}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>`;
      }

      // 1. Si ya hay un ID manual guardado desde wp-admin, reproducir inmediatamente.
      if (vid.embed_id && /^[a-zA-Z0-9_-]{11}$/.test(vid.embed_id)) {
        mountIframe(
          `https://www.youtube-nocookie.com/embed/${vid.embed_id}?autoplay=1&rel=0&modestbranding=1`,
          `https://www.youtube.com/watch?v=${vid.embed_id}`
        );
        return;
      }

      // 2. Resolver video oficial automáticamente desde el endpoint REST de WordPress.
      embedFrameEl.innerHTML = '<div class="sbp-ucl-embed__state"><span>Cargando video oficial del encuentro...</span></div>';
      try {
        const params = new URLSearchParams({
          match_id: match.id || '',
          phase: phase || 'post',
          q: vid.query || `${match.home || ''} ${match.away || ''} ${match.tournament || ''}`,
        });
        const res = await fetch(`${cfg.restUrl}matchday-video?${params.toString()}`);
        const data = await res.json();
        if (reqId !== embedReqSeq) return;
        if (res.ok && data && data.embed_url) {
          if (data.video_id) {
            vid.embed_id = data.video_id;
          }
          mountIframe(data.embed_url, data.watch_url || vid.url);
          return;
        }
        throw new Error('fallback');
      } catch (err) {
        if (reqId !== embedReqSeq) return;
        const fallbackUrl = String(vid.url || '#').replace(/"/g, '&quot;');
        embedFrameEl.innerHTML = `<div class="sbp-ucl-embed__state"><p style="margin:0;">Este video se reproduce directamente en YouTube.</p><a class="sbp-btn sbp-btn--sm sbp-ucl-watch-cta" href="${fallbackUrl}" target="_blank" rel="noopener noreferrer">▶ Abrir Video en YouTube ↗</a></div>`;
      }
    }

    // Estado inicial desde la primera tarjeta Champions League.
    if (uclCards.length > 0) {
      const initMatch = parseMatchAttr(uclCards[0]);
      if (initMatch) {
        currentMatch = initMatch;
        currentPhase = computeAutoPhase(initMatch);
      }
    }

    // Botones "▶ Reproducir Aquí" (círculo central + botón verde).
    playInlineBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        if (currentMatch) {
          openInlineEmbed(currentMatch, currentPhase);
        }
      });
    });

    if (embedCloseBtn) {
      embedCloseBtn.addEventListener('click', closeInlineEmbed);
    }

    // Cambio de fase dentro del reproductor (1. Previa | 2. En Vivo | 3. Resumen Post-Partido).
    phaseBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const ph = btn.getAttribute('data-md-phase') || 'pre';
        if (currentMatch) {
          renderMatchPlayer(currentMatch, ph);
          if (embedOpen) {
            openInlineEmbed(currentMatch, ph);
          }
        }
      });
    });

    // Selección de partido desde tarjetas Champions League o botón de partido en la tabla de hoy.
    hub.querySelectorAll('[data-md-select]').forEach((trigger) => {
      trigger.addEventListener('click', () => {
        const match = parseMatchAttr(trigger);
        if (!match) return;
        const autoPh = computeAutoPhase(match);
        renderMatchPlayer(match, autoPh);
        if (embedOpen) {
          openInlineEmbed(match, autoPh);
        }
        if (playerEl && trigger.closest('[data-md-row]')) {
          playerEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      });
    });

    // Botones directos por fase en cada fila de la agenda (Previa · En Vivo · Resumen) -> reproducen embebido al instante.
    hub.querySelectorAll('[data-md-select-phase]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const match = parseMatchAttr(btn);
        const phase = btn.getAttribute('data-md-select-phase') || 'pre';
        if (!match) return;
        renderMatchPlayer(match, phase);
        openInlineEmbed(match, phase);
        if (playerEl) {
          playerEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      });
    });

    // Filtros por torneo en "Qué ver en el fútbol internacional hoy".
    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-md-filter') || 'all';
        filterBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        agendaRows.forEach((row) => {
          const rKey = row.getAttribute('data-md-filter-key') || '';
          row.style.display = (key === 'all' || rKey === key) ? '' : 'none';
        });
      });
    });

    // Reloj en vivo hora de Venezuela (UTC-4) y transición automática Previa → En Vivo → Finalizado.
    function syncVenezuelaLifecycle() {
      if (vetClockEl) {
        try {
          vetClockEl.textContent = new Intl.DateTimeFormat('es-VE', {
            timeZone: 'America/Caracas',
            hour: 'numeric',
            minute: '2-digit',
            hour12: true,
          }).format(new Date());
        } catch (e) {
          // Fallback silencioso si el navegador no soporta timeZone IANA.
        }
      }

      agendaRows.forEach((row) => {
        const ko = row.getAttribute('data-md-kickoff') || '';
        const koMs = Date.parse(ko);
        if (Number.isNaN(koMs)) return;
        const diffMin = Math.floor((Date.now() - koMs) / 60000);
        const phase = diffMin >= 0 && diffMin <= 125 ? 'live' : (diffMin > 125 ? 'post' : 'pre');

        row.classList.remove('is-phase-pre', 'is-phase-live', 'is-phase-post');
        row.classList.add(`is-phase-${phase}`);

        const stateEl = row.querySelector('[data-md-row-state]');
        if (stateEl) {
          stateEl.classList.remove('is-pre', 'is-live', 'is-post');
          stateEl.classList.add(`is-${phase}`);
          stateEl.textContent = phase === 'live' ? '● EN VIVO' : (phase === 'post' ? '✓ Finalizado' : 'Previa');
        }

        row.querySelectorAll('[data-md-select-phase]').forEach((vbtn) => {
          vbtn.classList.toggle('is-recommended', vbtn.getAttribute('data-md-select-phase') === phase);
        });
      });
    }

    syncVenezuelaLifecycle();
    setInterval(syncVenezuelaLifecycle, 60000);
  });

  // 8. Copiar enlace en botones de compartir noticias.
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-copy-url]');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    const url = btn.getAttribute('data-copy-url') || window.location.href;
    try {
      await navigator.clipboard.writeText(url);
      btn.classList.add('is-copied');
      const prevTitle = btn.getAttribute('title') || 'Copiar enlace';
      btn.setAttribute('title', '¡Enlace copiado!');
      setTimeout(() => {
        btn.classList.remove('is-copied');
        btn.setAttribute('title', prevTitle);
      }, 1800);
    } catch (err) {
      window.prompt('Copia este enlace:', url);
    }
  });

  // 9. Botón 1-clic "Auto-Publicar: ACTIVO / PAUSADO" (solo visible para Administradores).
  document.querySelectorAll('[data-sbp-autopub-toggle]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!cfg.restUrl) return;
      btn.disabled = true;
      try {
        const res = await fetch(`${cfg.restUrl}social/toggle`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': cfg.nonce || '',
          },
          body: JSON.stringify({}),
        });
        const data = await res.json();
        if (res.ok && typeof data.active === 'boolean') {
          const on = data.active;
          btn.classList.toggle('is-active', on);
          btn.setAttribute('aria-pressed', on ? 'true' : 'false');
          const lbl = btn.querySelector('.sbp-autopub-toggle__label');
          if (lbl) {
            lbl.textContent = on ? 'Auto-Publicar: ACTIVO' : 'Auto-Publicar: PAUSADO';
          }
        }
      } catch (err) {
        // Silencioso en caso de fallo de red.
      } finally {
        btn.disabled = false;
      }
    });
  });
})();
