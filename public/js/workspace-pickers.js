(() => {
    if (typeof HTMLElement.prototype.showPopover !== 'function') {
        return;
    }

    const monthFormat = new Intl.DateTimeFormat('pl-PL', {month: 'long', year: 'numeric', timeZone: 'UTC'});
    const shortMonthFormat = new Intl.DateTimeFormat('pl-PL', {month: 'short', timeZone: 'UTC'});
    const dateFormat = new Intl.DateTimeFormat('pl-PL', {dateStyle: 'medium', timeZone: 'UTC'});
    const fullDate = new Intl.DateTimeFormat('pl-PL', {dateStyle: 'full', timeZone: 'UTC'});
    const dayNames = ['Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'So', 'Nd'];
    const dateKey = date => date.toISOString().slice(0, 10);
    const parseDate = value => new Date(value + 'T00:00:00Z');
    const firstOfMonth = date => parseDate(dateKey(date).slice(0, 7) + '-01');
    const isMonthValue = value => /^\d{4}-(0[1-9]|1[0-2])$/.test(value);

    function element(tag, style, text = '') {
        const node = document.createElement(tag);
        node.className = style;
        node.textContent = text;
        return node;
    }

    function button(style, text, label = '') {
        const node = element('button', style, text);
        node.type = 'button';
        if (label) {
            node.setAttribute('aria-label', label);
        }
        return node;
    }

    function positionPanel(panel, trigger) {
        const rect = trigger.getBoundingClientRect();
        const width = Math.min(window.innerWidth - 16, panel.classList.contains('picker-calendar')
            ? 332 : Math.max(220, rect.width));
        panel.style.width = width + 'px';
        panel.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8)) + 'px';

        const below = window.innerHeight - rect.bottom - 14;
        const above = rect.top - 14;
        const openUp = below < Math.min(panel.scrollHeight, 360) && above > below;
        const space = openUp ? above : below;
        panel.style.maxHeight = Math.min(Math.max(space, 120), window.innerHeight - 16, 400) + 'px';
        const top = openUp ? rect.top - panel.offsetHeight - 6 : rect.bottom + 6;
        panel.style.top = Math.max(8, Math.min(top, window.innerHeight - panel.offsetHeight - 8)) + 'px';
    }

    function fillOptions(field, panel, commit) {
        const options = [];
        for (const option of field.options) {
            const group = option.closest('optgroup');
            if (option.disabled || option.hidden || group?.disabled || group?.hidden) {
                continue;
            }

            const item = button('picker-option', option.label);
            item.tabIndex = -1;
            item.setAttribute('aria-pressed', String(option.selected));
            item.addEventListener('click', () => {
                field.selectedIndex = option.index;
                commit();
            });
            options.push(item);
        }

        panel.append(...options);
        if (!options.length) {
            panel.append(element('p', 'picker-empty', 'Brak dostępnych opcji'));
        }

        return options.find(item => item.getAttribute('aria-pressed') === 'true') ?? options[0];
    }

    function fillCalendar(field, panel, commit) {
        const local = new Date();
        const today = [
            String(local.getFullYear()).padStart(4, '0'),
            String(local.getMonth() + 1).padStart(2, '0'),
            String(local.getDate()).padStart(2, '0'),
        ].join('-');
        const min = field.min || '0001-01-01';
        const max = field.max || '9999-12-31';
        const allowed = value => value >= min && value <= max;
        const clamp = value => value < min ? min : value > max ? max : value;
        let active = parseDate(clamp(field.value || today));

        function choose(value) {
            field.value = value;
            commit();
        }

        function shiftMonth(amount) {
            const month = firstOfMonth(active);
            month.setUTCMonth(month.getUTCMonth() + amount);
            const year = month.getUTCFullYear();
            active = parseDate(year < 1 ? min : year > 9999 ? max : clamp(dateKey(month)));
        }

        function draw() {
            const month = firstOfMonth(active);
            const monthKey = dateKey(month);
            const header = element('div', 'picker-calendar-header');
            const title = element('strong', 'picker-calendar-month', monthFormat.format(month));
            title.setAttribute('aria-live', 'polite');

            function monthButton(amount, text, label, disabled) {
                const control = button('picker-calendar-nav', text, label);
                control.disabled = disabled;
                control.addEventListener('click', () => {
                    shiftMonth(amount);
                    const day = draw();
                    (panel.querySelector('[aria-label="' + label + '"]:not(:disabled)') ?? day)?.focus();
                });
                return control;
            }

            header.append(
                monthButton(-1, '‹', 'Poprzedni miesiąc', monthKey <= min.slice(0, 7) + '-01'),
                title,
                monthButton(1, '›', 'Następny miesiąc', monthKey >= max.slice(0, 7) + '-01'),
            );

            const grid = element('div', 'picker-calendar-grid');
            for (const name of dayNames) {
                const weekday = element('span', 'picker-weekday', name);
                weekday.setAttribute('aria-hidden', 'true');
                grid.append(weekday);
            }
            const leading = (month.getUTCDay() + 6) % 7;
            let focusDay;
            for (let index = 0; index < 42; index++) {
                const date = new Date(month);
                date.setUTCDate(index + 1 - leading);
                if (date.getUTCMonth() !== month.getUTCMonth()) {
                    grid.append(element('span', 'picker-calendar-blank'));
                    continue;
                }

                const value = dateKey(date);
                const day = button('picker-day', String(date.getUTCDate()), fullDate.format(date));
                day.disabled = !allowed(value);
                day.setAttribute('aria-pressed', String(value === field.value));
                if (value === today) {
                    day.setAttribute('aria-current', 'date');
                }
                day.tabIndex = value === dateKey(active) && !day.disabled ? 0 : -1;
                if (day.tabIndex === 0) {
                    focusDay = day;
                }
                day.addEventListener('focus', () => {
                    focusDay.tabIndex = -1;
                    day.tabIndex = 0;
                    focusDay = day;
                    active = date;
                });
                day.addEventListener('click', () => choose(value));
                grid.append(day);
            }

            grid.addEventListener('keydown', event => {
                const days = {ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7}[event.key];
                if (days) {
                    const target = new Date(active);
                    target.setUTCDate(target.getUTCDate() + days);
                    const year = target.getUTCFullYear();
                    active = parseDate(year < 1 ? min : year > 9999 ? max : clamp(dateKey(target)));
                } else if (event.key === 'PageUp' || event.key === 'PageDown') {
                    shiftMonth((event.key === 'PageUp' ? -1 : 1) * (event.shiftKey ? 12 : 1));
                } else {
                    return;
                }
                event.preventDefault();
                draw()?.focus();
            });

            const footer = element('div', 'picker-calendar-footer');
            const now = button('picker-calendar-action', 'Dzisiaj');
            now.disabled = !allowed(today);
            now.addEventListener('click', () => choose(today));
            footer.append(now);
            if (!field.required) {
                const clear = button('picker-calendar-action', 'Wyczyść');
                clear.disabled = !field.value;
                clear.addEventListener('click', () => choose(''));
                footer.append(clear);
            }

            panel.replaceChildren(header, grid, footer);
            return focusDay;
        }

        return draw();
    }

    function fillMonths(field, panel, commit) {
        const now = new Date();
        const min = field.min || '0001-01';
        const max = field.max || '9999-12';
        const current = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
        const initial = isMonthValue(field.value) ? field.value : current;
        let year = Number((initial < min ? min : initial > max ? max : initial).slice(0, 4));

        function choose(value) {
            field.value = value;
            commit();
        }

        function draw() {
            const header = element('div', 'picker-calendar-header');
            const title = element('strong', 'picker-calendar-month', String(year));
            title.setAttribute('aria-live', 'polite');
            const prev = button('picker-calendar-nav', '‹', 'Poprzedni rok');
            const next = button('picker-calendar-nav', '›', 'Następny rok');
            prev.disabled = year <= Number(min.slice(0, 4));
            next.disabled = year >= Number(max.slice(0, 4));
            for (const [control, step] of [[prev, -1], [next, 1]]) {
                control.addEventListener('click', () => {
                    year += step;
                    const target = draw();
                    (panel.querySelector(`[aria-label="${control.getAttribute('aria-label')}"]:not(:disabled)`) ?? target)?.focus();
                });
            }
            header.append(prev, title, next);
            const grid = element('div', 'picker-calendar-grid picker-calendar-grid--months');
            const months = [];
            for (let month = 1; month <= 12; month++) {
                const key = `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}`;
                const date = parseDate(key + '-01');
                const item = button('picker-day', shortMonthFormat.format(date), monthFormat.format(date));
                item.disabled = key < min || key > max;
                item.setAttribute('aria-pressed', String(key === field.value));
                if (key === current) item.setAttribute('aria-current', 'date');
                item.addEventListener('click', () => choose(key));
                months.push(item);
            }
            grid.append(...months);
            const footer = element('div', 'picker-calendar-footer');
            const thisMonth = button('picker-calendar-action', 'Bieżący miesiąc');
            thisMonth.disabled = current < min || current > max;
            thisMonth.addEventListener('click', () => choose(current));
            footer.append(thisMonth);
            if (!field.required) {
                const clear = button('picker-calendar-action', 'Wyczyść');
                clear.disabled = !field.value;
                clear.addEventListener('click', () => choose(''));
                footer.append(clear);
            }
            panel.replaceChildren(header, grid, footer);
            return months.find(item => !item.disabled && item.getAttribute('aria-pressed') === 'true')
                ?? months.find(item => !item.disabled && item.hasAttribute('aria-current'))
                ?? months.find(item => !item.disabled);
        }

        return draw();
    }

    function enhance(field) {
        const label = field.labels[0];
        if (!field.id || !label || (field instanceof HTMLSelectElement && (field.multiple || field.size > 1))) {
            return;
        }

        const month = field.getAttribute('type') === 'month';
        const calendar = month || field.type === 'date';
        const id = field.id;
        const trigger = button('workspace-picker-trigger');
        const value = element('span', 'picker-value');
        const icon = element('span', calendar ? 'picker-icon picker-icon-calendar' : 'picker-icon picker-icon-chevron');
        const panel = element('div', calendar ? 'workspace-picker-panel picker-calendar' : 'workspace-picker-panel');
        const error = element('small', 'picker-error');
        label.id ||= id + '-label';
        trigger.id = id + '-picker';
        value.id = id + '-picker-value';
        panel.id = id + '-picker-panel';
        error.id = id + '-picker-error';
        error.hidden = true;
        error.setAttribute('role', 'alert');
        icon.setAttribute('aria-hidden', 'true');
        trigger.setAttribute('aria-labelledby', label.id + ' ' + value.id);
        trigger.setAttribute('aria-controls', panel.id);
        trigger.setAttribute('popovertarget', panel.id);
        trigger.setAttribute('aria-expanded', 'false');
        panel.tabIndex = -1;
        panel.setAttribute('popover', 'auto');
        panel.setAttribute('role', 'group');
        panel.setAttribute('aria-labelledby', label.id);
        trigger.append(value, icon);

        function sync() {
            const placeholder = month ? 'Wybierz miesiąc' : calendar ? 'Wybierz datę' : 'Wybierz opcję';
            const selected = month
                ? (isMonthValue(field.value) ? monthFormat.format(parseDate(field.value + '-01')) : '')
                : calendar ? (field.value ? dateFormat.format(parseDate(field.value)) : '') : field.selectedOptions[0]?.label;
            value.textContent = selected || placeholder;
            trigger.dataset.empty = String(!field.value);
            trigger.disabled = field.matches(':disabled') || field.readOnly;
            if (trigger.disabled && panel.matches(':popover-open')) {
                panel.hidePopover();
            }
            if (field.validity.valid) {
                error.hidden = true;
                trigger.removeAttribute('aria-invalid');
                const description = field.getAttribute('aria-describedby');
                if (description) {
                    trigger.setAttribute('aria-describedby', description);
                } else {
                    trigger.removeAttribute('aria-describedby');
                }
            }
        }

        function commit() {
            field.dispatchEvent(new Event('input', {bubbles: true}));
            field.dispatchEvent(new Event('change', {bubbles: true}));
            sync();
            if (panel.matches(':popover-open')) {
                panel.hidePopover();
            }
            trigger.focus({preventScroll: true});
        }

        function open() {
            if (panel.matches(':popover-open')) {
                return;
            }
            panel.replaceChildren();
            const draw = month ? fillMonths : calendar ? fillCalendar : fillOptions;
            const target = draw(field, panel, commit);
            panel.showPopover({source: trigger});
            positionPanel(panel, trigger);
            (target ?? panel).focus({preventScroll: true});
            if (!calendar) {
                target?.scrollIntoView({block: 'nearest'});
            }
        }

        trigger.addEventListener('click', event => {
            event.preventDefault();
            if (panel.matches(':popover-open')) {
                panel.hidePopover();
            } else {
                open();
            }
        });
        trigger.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                open();
            }
        });
        panel.addEventListener('toggle', event => {
            trigger.setAttribute('aria-expanded', String(event.newState === 'open'));
        });
        panel.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                panel.hidePopover();
                trigger.focus();
                return;
            }

            if (calendar || !['ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) {
                return;
            }
            const options = [...panel.querySelectorAll('.picker-option')];
            if (!options.length) {
                return;
            }
            event.preventDefault();
            const current = options.indexOf(document.activeElement);
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? options.length - 1
                : Math.max(0, Math.min(options.length - 1, current + (event.key === 'ArrowDown' ? 1 : -1)));
            options[next].focus();
        });
        panel.addEventListener('focusout', event => {
            if (event.relatedTarget && !panel.contains(event.relatedTarget) && event.relatedTarget !== trigger
                && panel.matches(':popover-open')) {
                panel.hidePopover();
            }
        });
        field.addEventListener('input', sync);
        field.addEventListener('change', sync);
        field.addEventListener('invalid', event => {
            event.preventDefault();
            error.textContent = field.validationMessage;
            error.hidden = false;
            trigger.setAttribute('aria-invalid', 'true');
            trigger.setAttribute('aria-describedby', error.id);
            if (!field.form?.querySelector('.workspace-picker-trigger[aria-invalid="true"]:focus')) {
                trigger.focus();
            }
        });
        field.form?.addEventListener('reset', () => queueMicrotask(() => {
            error.hidden = true;
            trigger.removeAttribute('aria-invalid');
            trigger.removeAttribute('aria-describedby');
            sync();
        }));
        new MutationObserver(sync).observe(field, {
            subtree: !calendar,
            childList: !calendar,
            attributes: true,
            attributeFilter: ['disabled', 'readonly', 'hidden', 'selected', 'label', 'required'],
        });

        field.after(trigger, panel, error);
        field.hidden = true;
        label.htmlFor = trigger.id;
        sync();
    }

    for (const field of document.querySelectorAll('.workspace-field :is(select, input[type="date"], input[type="month"])')) {
        enhance(field);
    }

    function reposition(event) {
        const panel = document.querySelector('.workspace-picker-panel:popover-open');
        if (panel && !panel.contains(event.target instanceof Node ? event.target : null)) {
            positionPanel(panel, panel.previousElementSibling);
        }
    }

    window.addEventListener('resize', reposition);
    document.addEventListener('scroll', reposition, true);
})();
