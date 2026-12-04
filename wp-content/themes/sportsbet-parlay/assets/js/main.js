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
})();
