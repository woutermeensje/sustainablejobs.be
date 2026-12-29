/**
 * "Mijn vacatures": vacatures bewaren met het hartje (in localStorage, dus ook zonder account),
 * de lijst tonen in een zijpaneel via het hartje in de header en de lijst naar jezelf mailen.
 */
const STORAGE_KEY = 'omj-favorite-vacancies';

function readFavorites() {
    try {
        const ids = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
        return Array.isArray(ids) ? ids.map(String) : [];
    } catch (e) {
        return [];
    }
}

function writeFavorites(ids) {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(ids)); } catch (e) { /* privémodus: alleen deze pagina */ }
}

const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
}[c]));

let favorites = readFavorites();

// Vertaalde teksten staan als JSON op het zijpaneel (partials/navigation.blade.php); Engels als terugval.
const t = {
    toggle: 'My saved jobs',
    toggleCount: 'My saved jobs (:count saved)',
    remove: 'Remove :title from my saved jobs',
    loading: 'Loading…',
    loadFailed: 'The jobs could not be loaded. Please try again later.',
    sending: 'Sending…',
    tooSoon: 'You have just sent the list. Please try again in a few minutes.',
    sendFailed: 'Sending failed.',
    offline: 'Sending failed. Please check your connection.',
};
try {
    Object.assign(t, JSON.parse(document.querySelector('[data-favorites-i18n]')?.dataset.favoritesI18n || '{}'));
} catch (e) { /* ongeldige JSON: Engelse teksten */ }

function renderHearts() {
    document.querySelectorAll('[data-favorite]').forEach((button) => {
        const saved = favorites.includes(button.dataset.favorite);
        button.setAttribute('aria-pressed', String(saved));
        button.classList.toggle('is-saved', saved);
        const icon = button.querySelector('i');
        if (icon) icon.className = (saved ? 'ph-fill' : 'ph') + ' ph-heart';
    });

    document.querySelectorAll('[data-favorites-count]').forEach((badge) => {
        badge.textContent = String(favorites.length);
        badge.hidden = favorites.length === 0;
    });
    document.querySelectorAll('[data-favorites-toggle]').forEach((toggle) => {
        toggle.setAttribute('aria-label', favorites.length
            ? t.toggleCount.replace(':count', favorites.length)
            : t.toggle);
    });
}

function toggleFavorite(id) {
    favorites = favorites.includes(id) ? favorites.filter((v) => v !== id) : [id, ...favorites];
    writeFavorites(favorites);
    renderHearts();
}

function initDrawer() {
    const drawer = document.querySelector('[data-favorites-drawer]');
    if (!drawer) return;

    const list = drawer.querySelector('[data-favorites-list]');
    const empty = drawer.querySelector('[data-favorites-empty]');
    const form = drawer.querySelector('[data-favorites-mail]');
    const status = drawer.querySelector('[data-favorites-mail-status]');
    let lastToggle = null;

    const idsQuery = () => favorites.map((id) => 'ids[]=' + encodeURIComponent(id)).join('&');

    function renderList(vacancies) {
        list.innerHTML = vacancies.map((v) => `
            <li class="fav-item">
                <a class="fav-item__link" href="${escapeHtml(v.url)}">
                    <span class="fav-item__title">${escapeHtml(v.title)}</span>
                    <span class="fav-item__meta">${escapeHtml(v.company)}${v.location ? ' · ' + escapeHtml(v.location) : ''}</span>
                </a>
                <button class="fav-item__remove" type="button" aria-label="${escapeHtml(t.remove).replace(':title', escapeHtml(v.title))}" data-favorite-remove="${escapeHtml(v.id)}">
                    <i class="ph ph-x" aria-hidden="true"></i>
                </button>
            </li>`).join('');
        empty.hidden = vacancies.length > 0;
        form.hidden = vacancies.length === 0;
    }

    async function load() {
        if (!favorites.length) {
            renderList([]);
            return;
        }
        list.innerHTML = `<li class="fav-drawer__loading">${escapeHtml(t.loading)}</li>`;
        empty.hidden = true;
        try {
            const response = await fetch(drawer.dataset.favoritesUrl + '?' + idsQuery(), { headers: { Accept: 'application/json' } });
            const data = await response.json();
            // Offline gehaalde of verlopen vacatures verdwijnen ook uit de bewaarde lijst.
            const current = data.vacancies.map((v) => v.id);
            if (current.length !== favorites.length) {
                favorites = favorites.filter((id) => current.includes(id));
                writeFavorites(favorites);
                renderHearts();
            }
            renderList(data.vacancies);
        } catch (e) {
            list.innerHTML = `<li class="fav-drawer__loading">${escapeHtml(t.loadFailed)}</li>`;
        }
    }

    function setOpen(open, trigger) {
        drawer.hidden = !open;
        document.documentElement.classList.toggle('has-fav-drawer', open);
        if (open) {
            lastToggle = trigger || null;
            status.textContent = '';
            load();
            drawer.querySelector('.fav-drawer__close').focus();
        } else if (lastToggle) {
            lastToggle.focus();
        }
    }

    document.querySelectorAll('[data-favorites-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => setOpen(true, toggle));
    });
    drawer.querySelectorAll('[data-favorites-close]').forEach((el) => el.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !drawer.hidden) setOpen(false);
    });

    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-favorite-remove]');
        if (!remove) return;
        toggleFavorite(remove.dataset.favoriteRemove);
        remove.closest('.fav-item').remove();
        if (!list.children.length) renderList([]);
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type=submit]');
        const body = new FormData(form);
        favorites.forEach((id) => body.append('ids[]', id));

        button.disabled = true;
        status.className = 'fav-drawer__mail-status';
        status.textContent = t.sending;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json().catch(() => ({}));
            const message = response.status === 429
                ? t.tooSoon
                : (data.errors?.email?.[0] || data.message || t.sendFailed);
            status.textContent = message;
            status.classList.add(response.ok ? 'is-success' : 'is-error');
        } catch (e) {
            status.textContent = t.offline;
            status.classList.add('is-error');
        } finally {
            button.disabled = false;
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-favorite]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.stopPropagation();
            toggleFavorite(button.dataset.favorite);
        });
    });
    initDrawer();
    renderHearts();

    // Bewaard in een ander tabblad: hartjes en teller bijwerken.
    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY) {
            favorites = readFavorites();
            renderHearts();
        }
    });
});
