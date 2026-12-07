<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Worker overview · Newsfluencer</title>
    <link rel="stylesheet" href="/admin-assets/worker.css?v={{ filemtime(public_path('admin-assets/worker.css')) }}">
    <script defer src="/admin-assets/worker.js?v={{ filemtime(public_path('admin-assets/worker.js')) }}"></script>
</head>
<body data-api="{{ route('admin.worker.status', absolute: false) }}">
    <section id="login" class="login-screen">
        <div class="login-card">
            <div class="brand"><span class="brand-mark" aria-hidden="true">N<span></span></span><span>newsfluencer<span class="brand-subtitle">ADMIN WORKSPACE</span></span></div>
            <span class="eyebrow">A LITTLE LESS COMPLEXITY</span>
            <h1>Your news worker,<br>in one place.</h1>
            <p>Start an import, follow every article, and see when the Dutch A2 version is ready.</p>
            <form id="login-form">
                <label for="admin-key">Admin access key</label>
                <input id="admin-key" name="admin-key" type="password" autocomplete="current-password" required placeholder="Enter your admin key">
                <p class="field-hint">Use ADMIN_ACCESS_KEY from your project’s .env file.</p>
                <button type="submit" id="login-button" class="primary wide">Open dashboard</button>
                <p id="login-error" class="error-text" role="alert" hidden></p>
            </form>
            <span class="login-note">Your key stays in this tab and is cleared when you sign out.</span>
        </div>
        <div class="login-illustration" aria-hidden="true"><div class="illustration-label">FROM NEWS TO UNDERSTANDING</div><div class="paper"><div class="paper-tag">THE DAILY NEWS</div><div class="paper-title">A world of news.<br>A little clearer.</div><div class="paper-lines"></div><div class="a2-stamp">A2<span>IN DUTCH</span></div><div class="paper-lines short"></div></div><div class="illustration-caption">Fetch. Simplify. Share.</div></div>
    </section>

    <div id="dashboard" class="app-shell" hidden>
        <aside class="sidebar">
            <div class="brand"><span class="brand-mark" aria-hidden="true">N<span></span></span><span>newsfluencer<span class="brand-subtitle">ADMIN WORKSPACE</span></span></div>
            <span class="nav-label">WORKSPACE</span>
            <a class="nav-link active" href="#overview"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>Worker overview</a>
            <a class="nav-link" href="#article-section"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>Run articles</a>
            <a class="nav-link" href="#history-section"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 11a9 9 0 1 1 3 8M3 4v7h7M12 7v5l3 2"/></svg>Run history</a>
            <div class="sidebar-bottom"><span class="sidebar-label">MADE FOR UNDERSTANDING</span><p>News in plain Dutch.<br>One article at a time.</p><span class="version">NewsAPI · LLM providers · A2</span></div>
        </aside>
        <div class="workspace">
            <header class="topbar"><div><span class="breadcrumb">Workspace</span><span class="breadcrumb-separator">/</span><strong>Worker overview</strong></div><button id="sign-out" class="text-button">Sign out</button></header>
            <main id="overview">
                <div class="page-heading"><div><span class="eyebrow">NEWSFLUENCER OPERATIONS</span><h1>Worker overview</h1><p>From the latest news to easy-to-read Dutch. Follow it all here.</p></div><div class="live-state"><span id="live-dot" class="status-dot"></span><span id="live-label">Connecting</span><small id="updated-at">Checking for updates</small></div></div>
                <div id="connection-error" class="notice error-notice" role="alert" hidden></div>
                <div class="metrics">
                    <div class="metric"><span class="metric-icon blue" aria-hidden="true">▤</span><div><span class="metric-label">Articles in database</span><strong id="library-total">—</strong><small>Original news saved</small></div></div>
                    <div class="metric"><span class="metric-icon green" aria-hidden="true">A2</span><div><span class="metric-label">Dutch A2 versions</span><strong id="library-a2">—</strong><small>Simplified and saved</small></div></div>
                    <div class="metric"><span class="metric-icon amber" aria-hidden="true">◷</span><div><span class="metric-label">Next scheduled import</span><strong id="next-run" class="next-time">—</strong><small id="schedule-timezone">Europe/Amsterdam</small></div></div>
                </div>
                <div class="run-grid">
                    <section class="panel new-run-panel"><div class="section-heading"><h2>Start a new run</h2><span class="outline-badge">MANUAL</span></div><p class="muted">Choose how many articles to fetch. The worker takes care of the rest.</p>
                        <form id="start-form"><label for="article-count">Number of articles</label><div class="count-control"><input id="article-count" name="article-count" type="number" min="1" max="100" step="1" value="10" required><span>articles</span></div><div class="presets" aria-label="Quick article counts"><button type="button" data-count="5">5</button><button type="button" data-count="10" class="selected">10</button><button type="button" data-count="25">25</button><button type="button" data-count="50">50</button></div><p class="field-hint">Fetch up to 100 articles per run.</p>
                            <label for="run-provider" class="spaced-label">Translation provider</label>
                            <span class="select-wrap"><select id="run-provider"><option value="ollama">Ollama (local)</option><option value="gemini">Google Gemini</option><option value="fontys">Fontys (OpenAI compatible)</option></select></span>
                            <label for="run-model" class="spaced-label">Model</label>
                            <input id="run-model" list="available-models" autocomplete="off" required placeholder="Model ID">
                            <datalist id="available-models"></datalist>
                            <button type="button" id="load-models" class="preview-button">Refresh available models</button>
                            <p id="model-status" class="field-hint" role="status">Loading provider settings…</p>
                            <details class="prompt-editor"><summary>LLM prompt for this run</summary>
                                <label for="run-prompt" class="spaced-label">Translation instructions</label>
                                <textarea id="run-prompt" rows="8" maxlength="10000" required placeholder="Describe how the LLM should rewrite each article."></textarea>
                                <p class="field-hint">Starts with this provider’s default. Edits apply to this run only. The article is added automatically; no placeholders are needed. The worker appends the required JSON output format.</p>
                                <button id="reset-run-prompt" type="button" class="preview-button">Reset to provider default</button>
                            </details>
                            <a class="settings-link" href="#provider-settings">Configure providers and API keys</a>
                            <label class="checkbox-label"><input id="retranslate" type="checkbox"><span>Translate existing articles again</span></label>
                            <p class="field-hint">When enabled, the chosen model creates a new A2 version. Earlier run previews are kept.</p><button id="start-button" class="primary wide" type="submit"><span aria-hidden="true">▶</span> Start run</button><p id="start-error" class="error-text" role="alert" hidden></p></form>
                        <div class="worker-health"><span id="worker-dot" class="status-dot offline"></span><div><strong id="worker-state">Checking worker</strong><span id="worker-last-seen">Waiting for a signal</span></div></div><p id="worker-warning" class="field-hint" hidden>The queue can accept a run, but processing starts when the worker is online.</p>
                    </section>
                    <section class="panel progress-panel" aria-labelledby="run-heading"><div class="section-heading"><div><span class="eyebrow" id="run-eyebrow">CURRENT RUN</span><h2 id="run-heading">Ready when you are</h2></div><span id="run-status" class="badge neutral">No runs yet</span></div><p id="run-description" class="muted">Start your first run to follow its progress.</p>
                        <div class="progress-summary"><strong id="run-progress-number">0<span>%</span></strong><span id="run-progress-text">No active run</span></div><progress id="run-progress" max="100" value="0" aria-label="Run progress"></progress>
                        <div class="pipeline"><div class="pipeline-step" id="step-fetch"><span class="step-icon">1</span><div><strong>Fetch news</strong><small id="fetch-detail">Waiting to start</small></div></div><div class="pipeline-step" id="step-translate"><span class="step-icon">2</span><div><strong>Translate to A2</strong><small id="translate-detail">Easy-to-read Dutch</small></div></div><div class="pipeline-step" id="step-save"><span class="step-icon">3</span><div><strong>Save versions</strong><small id="save-detail">Original + A2 text</small></div></div></div>
                        <details class="run-prompt-preview"><summary>Prompt used for this run</summary><label class="visually-hidden" for="used-prompt">Saved system prompt</label><textarea id="used-prompt" rows="8" readonly></textarea></details>
                        <div class="run-timing"><div><span>Total LLM time</span><strong id="run-llm-time">—</strong></div><div><span>Run elapsed</span><strong id="run-wall-time">—</strong></div></div><p class="field-hint timing-hint">LLM time includes provider requests and retries. Queue waits and retry delays are excluded.</p>
                        <div class="run-totals"><div><strong id="count-saved">0</strong><span>Saved</span></div><div><strong id="count-pending">0</strong><span>In progress</span></div><div><strong id="count-skipped">0</strong><span>Skipped</span></div><div><strong id="count-failed">0</strong><span>Failed</span></div></div><p id="run-notice" class="notice" role="status" hidden></p>
                    </section>
                </div>
                <details id="provider-settings" class="panel provider-settings">
                    <summary><span>LLM provider settings</span><span class="muted">Models, endpoints and encrypted API keys</span></summary>
                    <form id="provider-form" class="provider-form">
                        <div><label for="settings-provider">Provider</label><span class="select-wrap"><select id="settings-provider"><option value="ollama">Ollama (local)</option><option value="gemini">Google Gemini</option><option value="fontys">Fontys (OpenAI compatible)</option></select></span><p id="provider-endpoint" class="field-hint"></p></div>
                        <div><label for="provider-default-model">Default model ID</label><input id="provider-default-model" autocomplete="off" placeholder="Model name from your provider"><p class="field-hint">Used as the initial model choice. Each run keeps its selected model.</p></div>
                        <div id="provider-url-field" hidden><label for="provider-base-url">Fontys API base URL</label><input id="provider-base-url" type="url" placeholder="https://your-provider.example/v1"><p class="field-hint">Include the API version prefix, for example /v1. Do not include /chat/completions.</p></div>
                        <div id="provider-key-field" hidden><label for="provider-api-key">API key</label><input id="provider-api-key" type="password" autocomplete="new-password" placeholder="Paste a key to add or replace it"><p id="provider-key-status" class="field-hint"></p><label class="checkbox-label"><input id="provider-clear-key" type="checkbox"><span>Remove the saved key</span></label></div>
                        <div class="provider-prompt-field"><label for="provider-default-prompt">Default LLM prompt</label><textarea id="provider-default-prompt" rows="6" maxlength="10000" required></textarea><p class="field-hint">Used for future runs with this provider, including scheduled runs. The JSON output format is appended automatically.</p><button id="reset-provider-prompt" class="preview-button" type="button">Reset to built-in A2 prompt</button></div>
                        <div class="provider-actions"><button id="provider-save" class="primary" type="submit">Save provider settings</button><p id="provider-save-status" class="field-hint" role="status"></p><p id="provider-error" class="error-text" role="alert" hidden></p></div>
                    </form>
                </details>
                <section id="article-section" class="panel articles-panel"><div class="section-heading"><div><h2>Articles in this run</h2><p class="muted">Follow each article from source to saved A2 version.</p></div><span id="article-count-label" class="outline-badge">0 ARTICLES</span></div><div class="table-scroll"><table><thead><tr><th>ARTICLE</th><th>STAGE</th><th>ATTEMPTS</th><th>LLM TIME</th><th>DETAILS</th></tr></thead><tbody id="article-rows"></tbody></table></div><div id="articles-empty" class="empty-state"><span class="empty-icon" aria-hidden="true">▤</span><strong>Your articles will appear here</strong><p>Choose an article count and start a run.</p></div></section>
                <section id="history-section" class="panel history-panel"><div class="section-heading"><div><h2>Recent runs</h2><p class="muted">Manual and scheduled imports, in one timeline.</p></div><span class="outline-badge">LAST 20 RUNS</span></div><div id="history-rows" class="history-list"></div><p id="history-empty" class="empty-state">No runs have been recorded yet.</p></section>
                <footer>Newsfluencer admin <span>Progress refreshes every 3 seconds · Times shown in Amsterdam time</span></footer>
            </main>
        </div>
    </div>
    <dialog id="article-dialog"><div class="dialog-header"><div><span class="eyebrow">ARTICLE PREVIEW</span><h2 id="preview-title"></h2></div><button id="close-preview" class="close-button" aria-label="Close preview">×</button></div><div class="comparison"><section><span class="outline-badge">ORIGINAL SNIPPET</span><p id="preview-original"></p></section><section><span class="badge green">DUTCH · A2</span><p id="preview-model" class="field-hint"></p><h3 id="preview-a2-title"></h3><p id="preview-a2"></p></section></div><a id="preview-source" target="_blank" rel="noopener noreferrer">Read the source article</a></dialog>
</body>
</html>
