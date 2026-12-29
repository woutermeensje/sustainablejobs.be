<script>
    (function () {
        const normalize = (str) => String(str || '').trim().toLowerCase();
        const escapeHtml = (str) => String(str).replace(/[&<>"']/g, (s) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        }[s]));

        function initMultiSelect(select) {
            if (select.dataset.msReady === '1') return;
            select.dataset.msReady = '1';
            select.style.display = 'none';

            const wrapper = document.createElement('div');
            wrapper.className = 'portal-ms';
            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(select);

            const control = document.createElement('button');
            control.type = 'button';
            control.className = 'portal-ms__control';
            control.setAttribute('aria-expanded', 'false');
            control.innerHTML = '<span class="portal-ms__value"></span><i class="ph ph-caret-down portal-ms__chev"></i>';
            wrapper.appendChild(control);

            const panel = document.createElement('div');
            panel.className = 'portal-ms__panel';
            panel.innerHTML = '<input type="text" class="portal-ms__search" placeholder="Search or add new..."><div class="portal-ms__options"></div>';
            wrapper.appendChild(panel);

            const valueNode = control.querySelector('.portal-ms__value');
            const searchInput = panel.querySelector('.portal-ms__search');
            const optionsNode = panel.querySelector('.portal-ms__options');
            const placeholder = select.dataset.placeholder || 'Select options...';
            const allowCustom = select.dataset.allowCustom === '1';
            searchInput.placeholder = select.dataset.searchPlaceholder || (allowCustom ? 'Search or add new...' : 'Search...');
            // Korte keuzelijsten (bijv. salarisperiode) hebben geen zoekveld nodig.
            if (select.dataset.noSearch === '1') searchInput.hidden = true;
            const emptyLabel = select.dataset.emptyLabel || 'No results';
            // Zonder 'multiple' werkt het veld als enkele keuze: kiezen vervangt de waarde en sluit het paneel.
            const isSingle = !select.multiple;
            if (isSingle) wrapper.classList.add('portal-ms--single');

            // Een lege keuze met tekst (bijv. "No field") is bij een enkele keuze ook te kiezen; zonder tekst niet.
            const options = () => Array.from(select.options).filter((o) => o.value !== '' || (isSingle && o.textContent.trim() !== ''));

            function renderValue() {
                const labels = options().filter((o) => o.selected).map((o) => o.textContent.trim());
                valueNode.classList.toggle('is-placeholder', labels.length === 0);
                if (!labels.length) {
                    valueNode.innerHTML = escapeHtml(placeholder);
                } else if (isSingle) {
                    valueNode.textContent = labels[0];
                } else {
                    valueNode.innerHTML = labels.map((v) => `<span class="portal-ms__chip">${escapeHtml(v)}</span>`).join('');
                }
            }

            function renderOptions() {
                const q = normalize(searchInput.value);
                const matched = options().filter((o) => normalize(o.textContent).includes(q));
                optionsNode.innerHTML = matched.map((o) => `
                    <button type="button" class="portal-ms__option ${o.selected ? 'is-selected' : ''}" data-value="${escapeHtml(o.value)}">
                        ${escapeHtml(o.textContent)}
                    </button>`).join('') || `<div class="portal-ms__empty">${escapeHtml(emptyLabel)}</div>`;

                const exists = options().some((o) => normalize(o.value) === q);
                if (allowCustom && q.length > 1 && !exists) {
                    optionsNode.insertAdjacentHTML('beforeend',
                        `<button type="button" class="portal-ms__create" data-create="${escapeHtml(searchInput.value.trim())}">+ Add: "${escapeHtml(searchInput.value.trim())}"</button>`);
                }
            }

            function setOpen(open) {
                wrapper.classList.toggle('is-open', open);
                control.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    renderOptions();
                    searchInput.focus();
                }
            }

            function addCustom(value) {
                const clean = value.trim();
                if (!clean) return;
                const existing = options().find((o) => normalize(o.value) === normalize(clean));
                if (existing) {
                    existing.selected = true;
                } else {
                    select.add(new Option(clean, clean, true, true));
                }
                select.dispatchEvent(new Event('change', { bubbles: true }));
                searchInput.value = '';
                renderValue();
                renderOptions();
            }

            control.addEventListener('click', () => setOpen(!wrapper.classList.contains('is-open')));
            searchInput.addEventListener('input', renderOptions);
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (allowCustom) addCustom(searchInput.value);
                }
                if (e.key === 'Escape') setOpen(false);
            });
            optionsNode.addEventListener('click', (e) => {
                const option = e.target.closest('[data-value]');
                const create = e.target.closest('[data-create]');
                if (option) {
                    const target = options().find((o) => o.value === option.dataset.value);
                    if (target) target.selected = isSingle ? true : !target.selected;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    renderValue();
                    if (isSingle) {
                        setOpen(false);
                        control.focus();
                    } else {
                        renderOptions();
                    }
                } else if (create) {
                    addCustom(create.dataset.create);
                }
            });
            // composedPath: een aangeklikte optie is na het opnieuw renderen al uit de DOM verdwenen.
            document.addEventListener('click', (e) => {
                if (!e.composedPath().includes(wrapper)) setOpen(false);
            });

            // Waarden die een script zet (bijv. "Fill in with AI") meteen tonen.
            select.addEventListener('change', renderValue);

            renderValue();
        }

        document.querySelectorAll('.portal-select-multiselect').forEach(initMultiSelect);
    })();
</script>
