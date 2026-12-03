(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);
  const api = document.body.dataset.api;
  const activeStatuses = new Set(['queued', 'fetching', 'retrying_fetch', 'translating']);
  const state = { key: '', data: null, selectedId: null, starting: false, timer: null, controller: null, generation: 0, providers: [], providersLoaded: false, providerSaving: false, modelGeneration: 0, builtInPrompt: '' };
  const labels = {
    queued: ['Queued', 'neutral'], fetching: ['Fetching news', 'blue'], retrying_fetch: ['Retrying fetch', 'amber'],
    translating: ['Translating to A2', 'blue'], saving: ['Saving source', 'blue'], saving_a2: ['Saving A2', 'blue'],
    retrying: ['Retry scheduled', 'amber'], completed: ['Completed', 'green'], skipped: ['Skipped', 'neutral'],
    failed: ['Failed', 'red'], completed_with_errors: ['Finished with errors', 'amber'],
  };
  const duration = (ms) => {
    if (ms === null || ms === undefined) return 'Not recorded';
    if (ms < 1000) return `${Math.round(ms)} ms`;
    if (ms < 60000) return `${(ms / 1000).toFixed(1)} s`;
    return `${Math.floor(ms / 60000)}m ${Math.round((ms % 60000) / 1000)}s`;
  };
  const itemDuration = (item) => {
    if (item.status === 'translating' && item.translation_started_at) return (item.translation_duration_ms || 0) + Math.max(0, Date.now() - new Date(item.translation_started_at).getTime());
    return item.translation_duration_ms;
  };
  const providerName = (id) => ({ ollama: 'Ollama', gemini: 'Gemini', fontys: 'Fontys' }[id] || id);
  const date = (value, options = {}) => value ? new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Europe/Amsterdam', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', ...options,
  }).format(new Date(value)) : '—';
  const el = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  };
  const text = (id, value) => { $(id).textContent = String(value); };
  const badge = (status) => el('span', `badge ${labels[status]?.[1] || 'neutral'}`, labels[status]?.[0] || status);
  const notice = (id, message) => {
    text(id, message || '');
    $(id).hidden = !message;
  };

  async function request(url, options = {}) {
    const response = await fetch(url, {
      ...options,
      cache: 'no-store',
      headers: { Accept: 'application/json', 'X-Admin-Key': state.key, ...(options.body ? { 'Content-Type': 'application/json' } : {}) },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      const error = new Error(data.message || `The server returned ${response.status}. Please try again.`);
      error.status = response.status;
      throw error;
    }
    return data;
  }

  function signOut(message = '') {
    state.generation++;
    state.controller?.abort();
    clearTimeout(state.timer);
    state.key = '';
    state.data = null;
    state.selectedId = null;
    state.providers = [];
    state.providersLoaded = false;
    $('provider-api-key').value = '';
    $('provider-clear-key').checked = false;
    $('admin-key').value = '';
    $('dashboard').hidden = true;
    $('login').hidden = false;
    if ($('article-dialog').open) $('article-dialog').close();
    notice('login-error', message);
    $('admin-key').focus();
  }

  async function refresh() {
    clearTimeout(state.timer);
    state.controller?.abort();
    const controller = new AbortController();
    state.controller = controller;
    const generation = ++state.generation;
    const timeout = setTimeout(() => controller.abort(), 12000);
    try {
      const suffix = state.selectedId === null ? '' : `?run_id=${state.selectedId}`;
      const data = await request(api + suffix, { signal: controller.signal });
      if (generation !== state.generation) return;
      state.data = data;
      render(data);
      $('login').hidden = true;
      $('dashboard').hidden = false;
      $('admin-key').value = '';
      notice('connection-error', '');
      $('live-dot').classList.remove('offline');
      text('live-label', 'Live updates');
      text('updated-at', `Updated ${new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Europe/Amsterdam' }).format(new Date())}`);
    } catch (error) {
      if (generation !== state.generation) return;
      if (error.status === 401) {
        signOut('The admin key is invalid or has changed. Please sign in again.');
        return;
      }
      if (!state.data) {
        notice('login-error', error.name === 'AbortError' ? 'The server took too long to respond.' : error.message);
        state.key = '';
      } else {
        notice('connection-error', 'Connection interrupted. The last known state is shown; reconnecting automatically.');
        $('live-dot').classList.add('offline');
        text('live-label', 'Reconnecting');
      }
    } finally {
      clearTimeout(timeout);
      if (state.key && generation === state.generation) state.timer = setTimeout(refresh, document.hidden ? 15000 : 3000);
    }
  }

  function updateStartButton() {
    const active = state.data?.active_run_id != null;
    const provider = state.providers.find((item) => item.id === $('run-provider').value);
    $('start-button').disabled = state.starting || active || !provider?.ready || !$('run-model').value.trim() || !$('run-prompt').value.trim();
    text('start-button', state.starting ? 'Starting run…' : active ? 'Run in progress' : '▶  Start run');
  }

  function step(id, mode) {
    const node = $(id);
    node.className = `pipeline-step ${mode}`;
    node.querySelector('.step-icon').textContent = mode === 'done' ? '✓' : { 'step-fetch': '1', 'step-translate': '2', 'step-save': '3' }[id];
  }

  function render(data) {
    const focused = document.activeElement;
    const focusPreview = focused?.dataset?.preview;
    const focusRun = focused?.dataset?.runId;
    text('library-total', data.library.total.toLocaleString('en-GB'));
    text('library-a2', data.library.a2.toLocaleString('en-GB'));
    text('next-run', date(data.schedule.next_run_at));
    text('schedule-timezone', data.schedule.timezone);
    const workerState = { busy: 'Worker is processing', idle: 'Worker is ready', offline: 'No recent worker signal' }[data.worker.state];
    text('worker-state', workerState);
    text('worker-last-seen', data.worker.last_seen_at ? `Last signal ${date(data.worker.last_seen_at)}` : 'Start the queue worker to process runs');
    $('worker-dot').classList.toggle('offline', data.worker.state === 'offline');
    $('worker-warning').hidden = data.worker.state !== 'offline';
    updateStartButton();
    renderRun(data.run);
    renderHistory(data.runs, data.run?.id);
    updateProviderSaveState();
    if (focusPreview) document.querySelector(`[data-preview="${CSS.escape(focusPreview)}"]`)?.focus({ preventScroll: true });
    if (focusRun) document.querySelector(`[data-run-id="${CSS.escape(focusRun)}"]`)?.focus({ preventScroll: true });
  }

  function renderRun(run) {
    if (!run) {
      $('article-rows').replaceChildren();
      $('articles-empty').hidden = false;
      return;
    }
    const active = activeStatuses.has(run.status);
    text('run-eyebrow', active ? 'CURRENT RUN' : 'RUN DETAILS');
    text('run-heading', `Run #${String(run.id).padStart(3, '0')}`);
    const status = badge(run.status);
    $('run-status').className = status.className;
    $('run-status').textContent = status.textContent;
    const savedPrompt = run.system_prompt || 'The prompt was not recorded for this older run.';
    if ($('used-prompt').value !== savedPrompt) $('used-prompt').value = savedPrompt;
    text('run-description', `${run.source === 'manual' ? 'Manual import' : 'Scheduled / CLI import'} · Up to ${run.requested_count} articles · ${date(run.created_at)} · ${providerName(run.provider || 'ollama')} / ${run.model || 'model not recorded'}`);
    $('run-progress-number').replaceChildren(document.createTextNode(run.progress), el('span', '', '%'));
    text('run-progress-text', run.fetched_at ? `${run.completed_count + run.skipped_count + run.failed_count} of ${run.total} articles handled` : run.status === 'queued' ? 'Waiting for the worker' : run.status === 'failed' ? 'Run stopped' : 'Requesting articles from NewsAPI');
    $('run-progress').value = run.progress;
    step('step-fetch', run.fetched_at ? 'done' : ['fetching', 'retrying_fetch'].includes(run.status) ? 'active' : '');
    step('step-translate', run.fetched_at ? active ? 'active' : 'done' : '');
    step('step-save', run.fetched_at && !active ? 'done' : run.completed_count > 0 ? 'active' : '');
    text('fetch-detail', run.fetched_at ? `${run.fetched_count} articles returned` : run.status === 'queued' ? 'Waiting to start' : 'Getting the latest matches');
    text('translate-detail', run.fetched_at ? `${run.pending_count} remaining` : 'Easy-to-read Dutch');
    text('save-detail', `${run.completed_count} A2 versions saved`);
    const liveTime = (run.items || []).reduce((total, item) => item.status === 'translating' && item.translation_started_at ? total + Math.max(0, Date.now() - new Date(item.translation_started_at).getTime()) : total, 0);
    text('run-llm-time', duration(run.llm_duration_ms === null ? null : run.llm_duration_ms + liveTime));
    text('run-wall-time', run.started_at ? (run.elapsed_duration_ms < 1000 ? '<1 s' : duration(run.elapsed_duration_ms)) : 'Not started');
    text('count-saved', run.completed_count);
    text('count-pending', run.pending_count);
    text('count-skipped', run.skipped_count);
    text('count-failed', run.failed_count);
    let message = run.error;
    if (!message && run.fetched_at && run.fetched_count < run.requested_count) message = `NewsAPI returned ${run.fetched_count} of the ${run.requested_count} requested articles. Progress is based on the results returned.`;
    if (!message && run.skipped_count > 0) message = `${run.skipped_count} article${run.skipped_count === 1 ? ' was' : 's were'} skipped because an A2 version already exists or the source data is incomplete.`;
    notice('run-notice', message);
    renderArticles(run.items || []);
  }

  function renderArticles(items) {
    text('article-count-label', `${items.length} ARTICLE${items.length === 1 ? '' : 'S'}`);
    $('articles-empty').hidden = items.length > 0;
    const rows = items.map((item) => {
      const row = el('tr');
      const titleCell = el('td');
      titleCell.append(el('span', 'article-title', item.title), el('span', 'article-subtitle', item.source_title || (item.article_id ? `Article #${item.article_id}` : 'Source pending')));
      const stageCell = el('td');
      stageCell.append(badge(item.status));
      if (item.message) stageCell.append(el('span', 'article-message', item.message));
      const attemptsCell = el('td', '', item.attempts || '—');
      const timeCell = el('td', 'duration-cell', item.status === 'skipped' ? 'No call' : duration(itemDuration(item)));
      const detailCell = el('td');
      if (item.original_body || item.a2_body) {
        const button = el('button', 'preview-button', item.a2_body ? 'View versions' : 'View source');
        button.type = 'button';
        button.dataset.preview = item.id;
        button.setAttribute('aria-label', `View versions of ${item.title}`);
        detailCell.append(button);
      } else detailCell.append(el('span', 'article-subtitle', 'Not saved yet'));
      row.append(titleCell, stageCell, attemptsCell, timeCell, detailCell);
      return row;
    });
    $('article-rows').replaceChildren(...rows);
  }

  function renderHistory(runs, selectedId) {
    $('history-empty').hidden = runs.length > 0;
    $('history-rows').replaceChildren(...runs.map((run) => {
      const row = el('div', `history-row${run.id === selectedId ? ' selected' : ''}`);
      const title = el('div');
      const button = el('button', 'history-title', `Run #${String(run.id).padStart(3, '0')}`);
      button.type = 'button';
      button.dataset.runId = run.id;
      if (run.id === selectedId) button.setAttribute('aria-current', 'true');
      title.append(button, el('span', 'history-meta', `${date(run.created_at)} · ${run.source === 'manual' ? 'Manual' : 'Scheduled / CLI'} · ${run.requested_count} requested · ${providerName(run.provider || 'ollama')} / ${run.model || 'model unknown'} · LLM ${duration(run.llm_duration_ms)}`));
      const results = el('div', 'history-results');
      results.append(el('span', '', `${run.completed_count} saved · ${run.skipped_count} skipped`), badge(run.status));
      row.append(title, results);
      return row;
    }));
  }

  $('login-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    $('login-button').disabled = true;
    text('login-button', 'Connecting…');
    notice('login-error', '');
    state.key = $('admin-key').value.trim();
    await refresh();
    if (state.key && state.data) await loadProviders();
    $('login-button').disabled = false;
    text('login-button', 'Open dashboard');
  });
  $('sign-out').addEventListener('click', () => signOut());
  $('start-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    if (state.starting || state.data?.active_run_id != null) return;
    state.starting = true;
    updateStartButton();
    notice('start-error', '');
    try {
      const result = await request(api + '/runs', { method: 'POST', body: JSON.stringify({ article_count: Number($('article-count').value), provider: $('run-provider').value, model: $('run-model').value.trim(), retranslate: $('retranslate').checked, prompt: $('run-prompt').value.trim() }), signal: AbortSignal.timeout(12000) });
      state.selectedId = result.id;
      await refresh();
    } catch (error) {
      if (error.status === 401) signOut('Your admin key is no longer valid.');
      else {
        notice('start-error', error.name === 'TimeoutError' ? 'Could not confirm the new run. Checking the current state before you try again.' : error.message);
        await refresh();
      }
    } finally {
      state.starting = false;
      updateStartButton();
    }
  });
  document.querySelectorAll('[data-count]').forEach((button) => button.addEventListener('click', () => {
    $('article-count').value = button.dataset.count;
    $('article-count').dispatchEvent(new Event('input'));
  }));
  $('article-count').addEventListener('input', () => document.querySelectorAll('[data-count]').forEach((button) => button.classList.toggle('selected', button.dataset.count === $('article-count').value)));
  $('history-rows').addEventListener('click', (event) => {
    const button = event.target.closest('[data-run-id]');
    if (!button) return;
    state.selectedId = Number(button.dataset.runId);
    refresh();
  });
  $('article-rows').addEventListener('click', (event) => {
    const button = event.target.closest('[data-preview]');
    if (!button) return;
    const item = state.data?.run?.items.find((article) => article.id === Number(button.dataset.preview));
    if (!item) return;
    text('preview-title', item.title);
    text('preview-original', item.original_body || 'Original snippet has not been saved yet.');
    text('preview-model', item.a2_model ? `${providerName(item.a2_provider)} / ${item.a2_model} · ${duration(item.a2_duration_ms)} for this saved version` : 'Model and timing were not recorded for this version.');
    text('preview-a2-title', item.a2_title || 'Translation pending');
    text('preview-a2', item.a2_body || 'The Dutch A2 version will appear after conversion completes.');
    $('preview-source').hidden = true;
    if (item.url) {
      try {
        const url = new URL(item.url);
        if (['http:', 'https:'].includes(url.protocol)) {
          $('preview-source').href = url.href;
          $('preview-source').hidden = false;
        }
      } catch { /* Invalid legacy URLs are not shown. */ }
    }
    $('article-dialog').showModal();
  });
  $('close-preview').addEventListener('click', () => $('article-dialog').close());

  function updateProviderSaveState() {
    const activeRun = state.data?.runs.find((run) => run.id === state.data?.active_run_id);
    const inUse = activeRun?.provider === $('settings-provider').value;
    $('provider-save').disabled = state.providerSaving || inUse;
    text('provider-save', state.providerSaving ? 'Saving…' : inUse ? 'Provider currently in use' : 'Save provider settings');
  }

  function renderProviderForm() {
    const provider = state.providers.find((item) => item.id === $('settings-provider').value);
    if (!provider) return;
    $('provider-default-model').value = provider.model || '';
    $('provider-default-prompt').value = provider.prompt || state.builtInPrompt;
    $('provider-base-url').value = provider.id === 'fontys' ? provider.base_url || '' : '';
    $('provider-api-key').value = '';
    $('provider-clear-key').checked = false;
    $('provider-key-field').hidden = provider.id === 'ollama';
    $('provider-url-field').hidden = provider.id !== 'fontys';
    text('provider-key-status', provider.has_api_key ? 'A key is saved. Leave this field blank to keep it. Keys are encrypted and never returned to the browser.' : 'No key is configured. Paste your provider key here to save it encrypted.');
    text('provider-endpoint', provider.id === 'fontys' ? 'Use the OpenAI-compatible endpoint supplied by Fontys.' : `Endpoint: ${provider.base_url}`);
    notice('provider-error', '');
    text('provider-save-status', '');
    updateProviderSaveState();
  }

  async function loadProviders() {
    const key = state.key;
    try {
      const result = await request(api + '/providers', { signal: AbortSignal.timeout(12000) });
      if (state.key !== key) return;
      state.providers = result.providers;
      state.builtInPrompt = result.built_in_prompt;
      if (!state.providersLoaded) {
        $('run-provider').value = result.default_provider || 'ollama';
        $('settings-provider').value = $('run-provider').value;
      }
      state.providersLoaded = true;
      renderProviderForm();
      chooseProvider();
    } catch (error) {
      if (error.status === 401) signOut('Please sign in again.');
      else notice('model-status', 'Could not load provider settings. Sign in again to retry.');
    }
  }

  function chooseProvider() {
    const provider = state.providers.find((item) => item.id === $('run-provider').value);
    if (!provider) return;
    $('run-model').value = provider.model || '';
    $('run-prompt').value = provider.prompt || state.builtInPrompt;
    $('available-models').replaceChildren();
    text('model-status', provider.ready ? 'Choose an available model or type its exact ID.' : 'Configure this provider’s URL and API key below before starting a run.');
    updateStartButton();
    if (provider.ready) loadModels();
  }

  async function loadModels() {
    const provider = $('run-provider').value;
    const generation = ++state.modelGeneration;
    $('load-models').disabled = true;
    text('model-status', 'Loading available models…');
    try {
      const result = await request(api + `/providers/${provider}/models`, { signal: AbortSignal.timeout(20000) });
      if (generation !== state.modelGeneration || provider !== $('run-provider').value || !state.key) return;
      $('available-models').replaceChildren(...result.models.map((model) => {
        const option = document.createElement('option');
        option.value = model;
        return option;
      }));
      text('model-status', result.models.length ? `${result.models.length} models available. Choose one or enter an exact model ID.` : 'No models were listed. You can enter an exact model ID manually.');
    } catch (error) {
      if (generation !== state.modelGeneration || provider !== $('run-provider').value) return;
      if (error.status === 401) signOut('Please sign in again.');
      else text('model-status', 'Model list unavailable. Check your settings or enter an exact model ID manually.');
    } finally {
      if (generation === state.modelGeneration) $('load-models').disabled = false;
      updateStartButton();
    }
  }

  $('run-provider').addEventListener('change', chooseProvider);
  $('run-model').addEventListener('input', updateStartButton);
  $('run-prompt').addEventListener('input', updateStartButton);
  $('reset-run-prompt').addEventListener('click', () => {
    const provider = state.providers.find((item) => item.id === $('run-provider').value);
    $('run-prompt').value = provider?.prompt || state.builtInPrompt;
    updateStartButton();
  });
  $('reset-provider-prompt').addEventListener('click', () => { $('provider-default-prompt').value = state.builtInPrompt; });
  $('load-models').addEventListener('click', loadModels);
  $('settings-provider').addEventListener('change', renderProviderForm);
  document.querySelector('.settings-link').addEventListener('click', () => {
    $('provider-settings').open = true;
    $('settings-provider').value = $('run-provider').value;
    renderProviderForm();
  });
  $('provider-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const provider = $('settings-provider').value;
    const data = { model: $('provider-default-model').value.trim() || null, prompt: $('provider-default-prompt').value.trim() };
    if (provider === 'fontys') data.base_url = $('provider-base-url').value.trim() || null;
    if (provider !== 'ollama') {
      const key = $('provider-api-key').value.trim();
      if (key) data.api_key = key;
      data.clear_key = $('provider-clear-key').checked;
    }
    state.providerSaving = true;
    updateProviderSaveState();
    notice('provider-error', '');
    try {
      const result = await request(api + `/providers/${provider}`, { method: 'POST', body: JSON.stringify(data), signal: AbortSignal.timeout(12000) });
      if (!state.key) return;
      state.providers = result.providers;
      renderProviderForm();
      text('provider-save-status', 'Saved. API keys stay on the backend.');
      if ($('run-provider').value === provider) chooseProvider();
    } catch (error) {
      if (error.status === 401) signOut('Please sign in again.');
      else notice('provider-error', error.message);
    } finally {
      $('provider-api-key').value = '';
      state.providerSaving = false;
      updateProviderSaveState();
    }
  });

  document.addEventListener('visibilitychange', () => { if (!document.hidden && state.key) refresh(); });
})();
