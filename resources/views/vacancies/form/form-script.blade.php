<script>
    (function () {
        const form = document.querySelector('[data-vacancy-wizard]');
        if (!form) return;

        // ---------- Logo: voorbeeld ----------
        const logoInput = form.querySelector('#logo');
        const logoPreview = form.querySelector('[data-logo-preview]');

        logoInput?.addEventListener('change', () => {
            const file = logoInput.files?.[0];
            if (file) showError('logo', false);
            if (!logoPreview) return;
            logoPreview.hidden = !(file && file.type.startsWith('image/'));
            if (!logoPreview.hidden) logoPreview.src = URL.createObjectURL(file);
        });

        // ---------- Pakket: toelichting ----------
        function syncPackage() {
            const select = form.querySelector('[data-package-input]');
            const pkg = select?.value || '';
            const isPaid = pkg !== '' && select.selectedOptions[0]?.dataset.free === '0';

            form.querySelectorAll('[data-package-hint]').forEach((hint) => {
                hint.hidden = hint.dataset.packageHint === 'paid' ? !isPaid : hint.dataset.packageHint !== pkg;
            });
        }

        form.querySelector('[data-package-input]')?.addEventListener('change', syncPackage);
        if (form.querySelector('[data-package-input]')) syncPackage();

        // ---------- Validatie per stap ----------
        function showError(name, visible) {
            const error = form.querySelector(`[data-error-for="${name}"]`);
            if (error) error.hidden = !visible;
        }

        // Foutmelding verbergen zodra er alsnog een keuze is gemaakt.
        form.querySelector('select[name="employment_types[]"]')?.addEventListener('change', (e) => {
            if (Array.from(e.target.options).some((option) => option.selected)) showError('employment_types', false);
        });
        form.querySelector('[data-package-input]')?.addEventListener('change', (e) => {
            if (e.target.value) showError('package', false);
        });

        // Geeft het eerste ongeldige veld in een container terug (of null) en toont eigen foutmeldingen.
        function firstInvalidIn(container) {
            let firstInvalid = null;

            const pkgSelect = container.querySelector('[data-package-input]');
            if (pkgSelect) {
                const ok = pkgSelect.value !== '';
                showError('package', !ok);
                if (!ok) firstInvalid = pkgSelect.parentElement.querySelector('.portal-ms__control') || pkgSelect;
            }

            const types = container.querySelector('select[name="employment_types[]"]');
            if (types) {
                const ok = Array.from(types.options).some((option) => option.selected);
                showError('employment_types', !ok);
                if (!ok) firstInvalid = firstInvalid || types.parentElement.querySelector('.portal-ms__control') || types;
            }

            container.querySelectorAll('input, select, textarea').forEach((field) => {
                if (firstInvalid || field.type === 'hidden' || field.name === 'package') return;
                // Velden die binnen de container verborgen zijn tellen niet mee.
                const hiddenParent = field.closest('[hidden]');
                if (hiddenParent && hiddenParent !== container && container.contains(hiddenParent)) return;
                if (!field.checkValidity()) firstInvalid = field;
            });

            // Verplichte rich text velden (Quill): de textarea zelf is verborgen en niet meer 'required'.
            window.OmjQuillEditor?.getInstances().forEach((instance) => instance.sync());
            container.querySelectorAll('textarea[data-quill-required="1"]').forEach((field) => {
                const wrapper = field.closest('.quill-field');
                const empty = field.value.replace(/<[^>]*>/g, '').trim() === '';
                wrapper?.classList.toggle('is-invalid', empty);
                if (empty && !firstInvalid) firstInvalid = field;
            });

            // Het uploadveld is visueel verborgen; toon daarom een eigen melding.
            const logo = container.querySelector('[data-logo-input]');
            if (logo) showError('logo', firstInvalid === logo);

            return firstInvalid;
        }

        function report(field) {
            const quillWrapper = field.closest('.quill-field');
            if (quillWrapper) {
                quillWrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
                quillWrapper.querySelector('.ql-editor')?.focus();
                return;
            }
            if (field.classList.contains('file-input')) {
                form.querySelector(`label[for="${field.id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            if (field.tagName !== 'BUTTON' && typeof field.reportValidity === 'function') field.reportValidity();
            field.focus();
        }

        // ---------- Wizard (alleen bij plaatsen) ----------
        const steps = Array.from(form.querySelectorAll('.vacancy-step[data-step]'));
        const indicators = Array.from(form.querySelectorAll('[data-step-indicator]'));

        if (form.hasAttribute('data-vacancy-wizard') && steps.length) {
            let current = 1;

            const show = (step, scroll = true) => {
                current = step;
                steps.forEach((el) => { el.hidden = Number(el.dataset.step) !== step; });
                indicators.forEach((el) => {
                    const n = Number(el.dataset.stepIndicator);
                    el.classList.toggle('is-active', n === step);
                    el.classList.toggle('is-done', n < step);
                    n === step ? el.setAttribute('aria-current', 'step') : el.removeAttribute('aria-current');
                });
                if (scroll) form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            };

            const stepEl = (n) => steps.find((el) => Number(el.dataset.step) === n);

            // Vooruit alleen als de tussenliggende stappen kloppen; terug mag altijd.
            const goTo = (target) => {
                for (let n = Math.min(current, target); n < target; n++) {
                    const invalid = firstInvalidIn(stepEl(n));
                    if (invalid) {
                        if (n !== current) show(n);
                        report(invalid);
                        return;
                    }
                }
                show(target);
            };

            form.querySelectorAll('[data-step-next]').forEach((btn) => btn.addEventListener('click', () => goTo(current + 1)));
            form.querySelectorAll('[data-step-prev]').forEach((btn) => btn.addEventListener('click', () => show(current - 1)));
            indicators.forEach((btn) => btn.addEventListener('click', () => {
                const target = Number(btn.dataset.stepIndicator);
                target < current ? show(target) : goTo(target);
            }));

            form.addEventListener('submit', (event) => {
                for (const el of steps) {
                    const invalid = firstInvalidIn(el);
                    if (invalid) {
                        event.preventDefault();
                        show(Number(el.dataset.step));
                        report(invalid);
                        return;
                    }
                }
            });

            show(Math.min(Math.max(Number(form.dataset.startStep || 1), 1), steps.length), false);
        }
    })();
</script>
