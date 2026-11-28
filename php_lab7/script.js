'use strict';

const SCENARIOS = {
    list_slow: {
        label: 'Список: N+1 (mode=slow)',
        url: 'api.php?resource=articles&mode=slow&profile=1',
    },
    list_fast: {
        label: 'Список: GROUP BY (mode=fast)',
        url: 'api.php?resource=articles&mode=fast&profile=1',
    },
    recent_slow: {
        label: 'Останні 5: без кешу (mode=slow)',
        url: 'api.php?resource=articles&recent=5&mode=slow&profile=1',
    },
    recent_fast: {
        label: 'Останні 5: з кешем (mode=fast)',
        url: 'api.php?resource=articles&recent=5&mode=fast&profile=1',
    },
};

const resultsEl = document.getElementById('results');
const recentEl = document.getElementById('recent');
const summaryEl = document.getElementById('summary');
const messageEl = document.getElementById('message');

let runCounter = 0;
const lastRun = {}; // останній результат кожного сценарію (для підсумку)

/* ---------- Допоміжні функції ---------- */

function escapeHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function formatDate(isoDate) {
    const [y, m, d] = String(isoDate).split('-');
    return `${d}.${m}.${y}`;
}

function showMessage(text, type) {
    messageEl.innerHTML = `<div class="alert alert-${type}">${escapeHtml(text)}</div>`;
}

function cacheBadge(cache) {
    if (cache === 'hit') return '<span class="badge badge-hit">hit</span>';
    if (cache === 'miss') return '<span class="badge badge-popular">miss</span>';
    return '<span class="badge badge-normal">вимкнено</span>';
}

/* ---------- Запуск сценарію ---------- */

async function runScenario(id) {
    const scenario = SCENARIOS[id];
    const started = performance.now();

    try {
        const response = await fetch(scenario.url);
        const text = await response.text();
        const fullMs = performance.now() - started;

        let body = null;
        try {
            body = JSON.parse(text);
        } catch (e) {
            // відповідь не JSON — оброблено нижче
        }

        if (!response.ok || !body || !body.success) {
            throw new Error((body && body.error) || `Помилка сервера (HTTP ${response.status}).`);
        }

        const meta = body.meta || {};
        const run = {
            id,
            label: scenario.label,
            rows: meta.rows ?? body.data.length,
            serverMs: meta.time_ms,
            fullMs,
            memory: meta.peak_memory_mb,
            queries: meta.sql_queries,
            cache: meta.cache || null,
            sizeKb: text.length / 1024,
        };

        lastRun[id] = run;
        addRow(run);
        updateSummary();

        if (id.startsWith('recent')) {
            renderRecent(body.data);
        }
    } catch (error) {
        const msg = error instanceof TypeError
            ? 'Помилка мережі: не вдалося зв\'язатися із сервером.'
            : error.message;
        showMessage(`${scenario.label}: ${msg}`, 'error');
    }
}

function addRow(run) {
    runCounter++;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>${runCounter}</td>
        <td>${escapeHtml(run.label)}</td>
        <td class="num">${run.rows}</td>
        <td class="num">${run.serverMs.toFixed(2)}</td>
        <td class="num">${run.fullMs.toFixed(0)}</td>
        <td class="num">${run.memory.toFixed(2)}</td>
        <td class="num"><strong>${run.queries}</strong></td>
        <td>${cacheBadge(run.cache)}</td>
        <td class="num">${run.sizeKb.toFixed(1)}</td>`;
    resultsEl.appendChild(tr);
}

function renderRecent(articles) {
    recentEl.innerHTML = '';
    for (const article of articles) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${Number(article.id)}</td>
            <td>${escapeHtml(article.title)}</td>
            <td>${escapeHtml(article.author)}</td>
            <td>${escapeHtml(formatDate(article.published_at))}</td>`;
        recentEl.appendChild(tr);
    }
}

function updateSummary() {
    const slow = lastRun.list_slow;
    const fast = lastRun.list_fast;
    if (!slow || !fast) return;

    const speedup = slow.serverMs / fast.serverMs;

    summaryEl.innerHTML = `
        <h2>Підсумок</h2>
        <p>SQL-запитів на список: <strong>${slow.queries}</strong> (N+1) → <strong>${fast.queries}</strong> (GROUP BY)</p>
        <p>Час на сервері: <strong>${slow.serverMs.toFixed(2)} мс</strong> → <strong>${fast.serverMs.toFixed(2)} мс</strong>
           (у ${speedup.toFixed(1)} раза швидше)</p>
        <p>Повний час запиту в браузері: <strong>${slow.fullMs.toFixed(0)} мс</strong> → <strong>${fast.fullMs.toFixed(0)} мс</strong></p>`;
}

/* ---------- Кнопки ---------- */

document.querySelectorAll('[data-scenario]').forEach((button) => {
    button.addEventListener('click', async () => {
        messageEl.innerHTML = '';
        button.disabled = true;
        await runScenario(button.dataset.scenario);
        button.disabled = false;
    });
});

document.getElementById('run-all').addEventListener('click', async (event) => {
    const button = event.currentTarget;
    messageEl.innerHTML = '';
    button.disabled = true;

    // «Останні 5: з кешем» запускаємо двічі: перший раз miss, другий — hit
    for (const id of ['list_slow', 'list_fast', 'recent_slow', 'recent_fast', 'recent_fast']) {
        await runScenario(id);
    }

    button.disabled = false;
});

document.getElementById('clear-results').addEventListener('click', () => {
    resultsEl.innerHTML = '';
    runCounter = 0;
    messageEl.innerHTML = '';
});

document.getElementById('create-article').addEventListener('click', async (event) => {
    const button = event.currentTarget;
    button.disabled = true;
    messageEl.innerHTML = '';

    try {
        const response = await fetch('api.php?resource=articles&profile=1', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                title: 'Тестова стаття (перевірка кешу) ' + new Date().toLocaleTimeString('uk-UA'),
                content: 'Стаття створена кнопкою для перевірки інвалідації кешу.',
                author: 'Олена Коваленко',
            }),
        });
        const body = await response.json();

        if (!response.ok || !body.success) {
            throw new Error(body.error || `Помилка сервера (HTTP ${response.status}).`);
        }

        const cleared = body.meta ? body.meta.cache_cleared_files : 0;
        showMessage(
            `Статтю створено (id=${body.data.id}). Видалено файлів кешу: ${cleared}. ` +
            'Наступний запит «Останні 5: з кешем» має показати miss.',
            'success'
        );
    } catch (error) {
        const msg = error instanceof TypeError
            ? 'Помилка мережі: не вдалося зв\'язатися із сервером.'
            : error.message;
        showMessage(msg, 'error');
    } finally {
        button.disabled = false;
    }
});
