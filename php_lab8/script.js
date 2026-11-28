'use strict';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

/* ---------- Підтвердження небезпечних дій (атрибут data-confirm на формі) ---------- */
// Це зручність для користувача, а не захист: справжній захист — POST + CSRF-токен на сервері.
document.addEventListener('submit', (event) => {
    const message = event.target.dataset ? event.target.dataset.confirm : null;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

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

function truncate(text, length = 60) {
    return text.length <= length ? text : text.slice(0, length).trimEnd() + '…';
}

/* ---------- Сторінка живого пошуку (live.php) ---------- */

function initLive() {
    const resultsEl = document.getElementById('live-results');
    const searchEl = document.getElementById('search');
    const counterEl = document.getElementById('counter');
    const messageEl = document.getElementById('message');
    const formEl = document.getElementById('add-form');
    const submitBtn = document.getElementById('submit-btn');

    let currentQuery = '';
    let requestId = 0; // застарілі відповіді не перезаписують свіжіші
    let searchTimer = null;

    function showState(text, isError = false) {
        resultsEl.innerHTML =
            `<tr class="state-row ${isError ? 'error' : ''}"><td colspan="5">${escapeHtml(text)}</td></tr>`;
    }

    function showMessage(text, type) {
        messageEl.innerHTML = `<div class="alert alert-${type}">${escapeHtml(text)}</div>`;
    }

    function errorText(error) {
        return error instanceof TypeError
            ? 'Помилка мережі: не вдалося зв\'язатися із сервером.'
            : error.message;
    }

    // Розбір відповіді: якщо HTTP-статус не 2xx — кидаємо помилку з текстом від API
    async function parseResponse(response) {
        let body = null;
        try {
            body = await response.json();
        } catch (e) {
            // тіло не JSON
        }

        if (!response.ok || !body || !body.success) {
            throw new Error((body && body.error) || `Помилка сервера (HTTP ${response.status}).`);
        }
        return body.data;
    }

    async function loadList() {
        const myRequest = ++requestId;
        showState('Завантаження…');

        try {
            const response = await fetch('api.php?resource=articles&q=' + encodeURIComponent(currentQuery));
            const articles = await parseResponse(response);

            if (myRequest !== requestId) return;

            counterEl.textContent = `Знайдено: ${articles.length}`;

            if (articles.length === 0) {
                showState(currentQuery ? 'За вашим запитом нічого не знайдено.' : 'Статей поки немає.');
                return;
            }

            resultsEl.innerHTML = '';
            for (const article of articles.slice(0, 200)) {
                const tr = document.createElement('tr');
                // усі дані екрануємо перед вставкою в innerHTML
                tr.innerHTML = `
                    <td>${Number(article.id)}</td>
                    <td>
                        <strong>${escapeHtml(article.title)}</strong><br>
                        <span class="muted">${escapeHtml(truncate(article.content))}</span>
                    </td>
                    <td>${escapeHtml(article.author)}
                        <span class="muted">(${Number(article.author_articles_count)})</span></td>
                    <td>${escapeHtml(formatDate(article.published_at))}</td>
                    <td>
                        <button type="button" class="btn btn-light btn-sm"
                                data-publish="${Number(article.id)}">Опублікувати</button>
                    </td>`;
                resultsEl.appendChild(tr);
            }
        } catch (error) {
            if (myRequest !== requestId) return;
            counterEl.textContent = '';
            showState(errorText(error), true);
        }
    }

    // Усі POST-запити до API йдуть із CSRF-токеном у заголовку
    async function apiPost(url, payload) {
        const headers = { 'X-CSRF-Token': csrfToken };
        const options = { method: 'POST', headers };

        if (payload) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        }

        return parseResponse(await fetch(url, options));
    }

    searchEl.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            currentQuery = searchEl.value.trim();
            loadList();
        }, 250);
    });

    resultsEl.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-publish]');
        if (!button) return;

        button.disabled = true;
        messageEl.innerHTML = '';

        try {
            await apiPost(`api.php?resource=articles&action=publish&id=${encodeURIComponent(button.dataset.publish)}`);
            showMessage('Статтю опубліковано.', 'success');
            await loadList();
        } catch (error) {
            showMessage(errorText(error), 'error');
            button.disabled = false;
        }
    });

    formEl.addEventListener('submit', async (event) => {
        event.preventDefault();
        messageEl.innerHTML = '';
        submitBtn.disabled = true;

        try {
            await apiPost('api.php?resource=articles', {
                title: formEl.elements.title.value,
                content: formEl.elements.content.value,
                author: formEl.elements.author.value,
                published_at: formEl.elements.published_at.value,
            });
            formEl.reset();
            showMessage('Статтю створено.', 'success');
            await loadList();
        } catch (error) {
            showMessage(errorText(error), 'error');
        } finally {
            submitBtn.disabled = false;
        }
    });

    loadList();
}

if (document.getElementById('live-results')) {
    initLive();
}
