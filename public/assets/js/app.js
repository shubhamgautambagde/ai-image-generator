/* Progressive enhancement for PixelForge. Vanilla ES6; no build step. */
(function () {
  'use strict';

  const tokenMeta = document.querySelector('meta[name="csrf-token"]');
  const CSRF = tokenMeta ? tokenMeta.content : '';

  async function api(url, options) {
    options = options || {};
    const headers = Object.assign({
      'X-CSRF-Token': CSRF,
      'Accept': 'application/json',
      'Content-Type': 'application/json'
    }, options.headers || {});
    const res = await fetch(url, Object.assign({}, options, { headers }));
    let data = null;
    try { data = await res.json(); } catch (e) { /* non-JSON response */ }
    return { ok: res.ok && data && data.ok !== false, status: res.status, data };
  }

  /* Mobile navigation toggle */
  document.querySelectorAll('[data-nav-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const nav = document.querySelector(btn.getAttribute('data-nav-toggle') || '[data-nav]');
      const target = btn.nextElementSibling;
      if (target && target.hasAttribute('data-nav')) {
        target.classList.toggle('open');
        btn.setAttribute('aria-expanded', target.classList.contains('open') ? 'true' : 'false');
      }
    });
  });

  /* Job status polling */
  const pollers = new Map();
  function pollJob(id, card) {
    if (pollers.has(id)) return;
    const timer = setInterval(async () => {
      const { ok, data } = await api('/api/jobs/' + encodeURIComponent(id));
      if (!ok || !data || !data.job) { clearInterval(timer); pollers.delete(id); return; }
      const job = data.job;
      const statusEl = card.querySelector('[data-job-status]');
      const progressEl = card.querySelector('[data-job-progress] > span');
      if (statusEl) {
        statusEl.textContent = job.status;
        statusEl.className = 'badge badge-' + job.status;
      }
      if (progressEl) progressEl.style.width = (job.progress || 0) + '%';
      if (['succeeded', 'failed', 'rejected', 'cancelled'].includes(job.status)) {
        clearInterval(timer);
        pollers.delete(id);
        if (job.asset) {
          const holder = card.querySelector('[data-job-asset]');
          if (holder) {
            holder.innerHTML =
              '<a href="' + job.asset.url + '" target="_blank" rel="noopener">' +
              '<img src="/preview/' + job.asset.id + '" alt="Generated result" loading="lazy"></a>' +
              '<p class="small muted">' + job.asset.width + '×' + job.asset.height + ' · ' + job.asset.mime + '</p>' +
              '<a class="btn btn-primary btn-sm" href="' + job.asset.url + '">Download</a>';
          }
        } else if (job.error) {
          const holder = card.querySelector('[data-job-asset]');
          if (holder) holder.innerHTML = '<p class="flash flash-warning">' + job.error + '</p>';
        }
        const list = document.querySelector('[data-job-list]');
        if (list) list.dataset.dirty = '1';
      }
    }, 2200);
    pollers.set(id, timer);
  }

  function renderJobCard(job) {
    const tpl = document.querySelector('[data-job-card-template]');
    const node = tpl ? tpl.content.firstElementChild.cloneNode(true) : document.createElement('div');
    node.dataset.jobId = job.id;
    const status = node.querySelector('[data-job-status]');
    if (status) { status.textContent = job.status; status.className = 'badge badge-' + job.status; }
    const prompt = node.querySelector('[data-job-prompt]');
    if (prompt) prompt.textContent = job.prompt || '';
    const prog = node.querySelector('[data-job-progress] > span');
    if (prog) prog.style.width = (job.progress || 0) + '%';
    pollJob(job.id, node);
    return node;
  }

  /* Studio form submit */
  const studioForm = document.querySelector('#studio-form');
  if (studioForm) {
    studioForm.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const submitBtn = studioForm.querySelector('[type="submit"]');
      submitBtn.disabled = true;
      const body = Object.fromEntries(new FormData(studioForm).entries());
      const { ok, data } = await api('/api/jobs', { method: 'POST', body: JSON.stringify(body) });
      submitBtn.disabled = false;
      if (!ok) {
        const errBox = studioForm.querySelector('[data-form-errors]');
        const errors = (data && data.error && data.error.message) ? [data.error.message] : ['Could not queue the job.'];
        if (errBox) errBox.innerHTML = '<div class="flash flash-error">' + errors.join(' ') + '</div>';
        return;
      }
      const list = document.querySelector('[data-job-list]');
      if (list && data.job) {
        list.prepend(renderJobCard(data.job));
      }
      studioForm.reset();
    });
  }

  /* Favorite toggle buttons */
  document.querySelectorAll('[data-favorite]').forEach((btn) => {
    btn.addEventListener('click', async (ev) => {
      ev.preventDefault();
      const id = btn.getAttribute('data-favorite');
      const { ok, data } = await api('/api/assets/' + encodeURIComponent(id) + '/favorite', { method: 'POST' });
      if (ok) {
        btn.textContent = data.favorite ? '★ Favorited' : '☆ Favorite';
        btn.classList.toggle('btn-primary', !!data.favorite);
      }
    });
  });

  /* Variation forms */
  document.querySelectorAll('[data-variation-form]').forEach((form) => {
    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const id = form.getAttribute('data-variation-form');
      const body = Object.fromEntries(new FormData(form).entries());
      const { ok, data } = await api('/api/assets/' + encodeURIComponent(id) + '/variation', { method: 'POST', body: JSON.stringify(body) });
      if (ok) {
        FlashLike('Variation queued. It appears in your Jobs list shortly.');
        setTimeout(() => window.location.reload(), 900);
      } else {
        FlashLike((data && data.error && data.error.message) || 'Variation could not be queued.', true);
      }
    });
  });

  function FlashLike(message, isError) {
    const box = document.createElement('div');
    box.className = isError ? 'flash flash-error' : 'flash flash-success';
    box.textContent = message;
    document.querySelector('main')?.prepend(box);
    setTimeout(() => box.remove(), 4000);
  }

  /* Provider connection test (admin settings) */
  document.querySelectorAll('[data-provider-test]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const box = document.querySelector('[data-test-result]');
      btn.disabled = true;
      const { ok, data } = await api('/admin/settings/provider/test', {
        method: 'POST',
        body: JSON.stringify({ provider: btn.getAttribute('data-provider') })
      });
      btn.disabled = false;
      if (box) {
        box.textContent = (data && data.message) || (ok ? 'Connection OK.' : 'Connection failed.');
        box.className = 'callout ' + (ok ? '' : 'callout-danger');
      }
    });
  });

  /* Light queue drain for hosts without cron (rate-limited server-side). */
  const tickle = document.querySelector('[data-tickle]');
  if (tickle) {
    setInterval(async () => {
      if (document.hidden) return;
      await api('/api/internal/tickle', { method: 'POST' });
    }, 12000);
  }
})();
