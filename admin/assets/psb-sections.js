(function () {
    var cards = document.querySelectorAll('.psb-admin-section');
    if (!cards.length) return;

    var pageKey = 'psbAdminSections:' + (document.body.getAttribute('data-psb-page') || location.pathname);
    var hashId = (location.hash || '').replace('#', '');

    function loadState() {
        try {
            return JSON.parse(localStorage.getItem(pageKey) || '{}') || {};
        } catch (err) {
            return {};
        }
    }

    function saveState(state) {
        localStorage.setItem(pageKey, JSON.stringify(state));
    }

    function sectionId(card, title, index) {
        if (card.id) return card.id;
        var slug = String(title || 'bagian').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        return slug || ('bagian-' + index);
    }

    function setOpen(section, open, state) {
        section.classList.toggle('is-open', open);
        var toggle = section.querySelector(':scope > .card-body > .psb-admin-section-head .psb-admin-section-toggle, :scope > .psb-admin-section-toggle');
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (section.dataset.sectionId) {
            state[section.dataset.sectionId] = open;
        }
    }

    function makeToggle(title) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'psb-admin-section-toggle';
        btn.setAttribute('aria-expanded', 'false');
        var label = document.createElement('span');
        label.className = 'psb-admin-section-title';
        label.textContent = title;
        var icon = document.createElement('i');
        icon.className = 'bi bi-chevron-down';
        icon.setAttribute('aria-hidden', 'true');
        btn.appendChild(label);
        btn.appendChild(icon);
        return btn;
    }

    function enhanceInner(form) {
        if (!form || form.dataset.psbInnerReady) return;
        form.dataset.psbInnerReady = '1';
        var children = Array.prototype.slice.call(form.children);
        var current = null;
        children.forEach(function (child) {
            if (child.tagName === 'H6') {
                var wrap = document.createElement('div');
                wrap.className = 'psb-admin-subsection';
                wrap.dataset.sectionId = (form.id || 'form') + '-' + String(child.textContent || '').toLowerCase().replace(/[^a-z0-9]+/g, '-');
                var toggle = makeToggle(child.textContent.trim());
                var body = document.createElement('div');
                body.className = 'psb-admin-section-body';
                wrap.appendChild(toggle);
                wrap.appendChild(body);
                form.insertBefore(wrap, child);
                child.remove();
                current = wrap;
                return;
            }
            if (!current) return;
            if (child.matches('button[type="submit"]') || child.querySelector(':scope > button[type="submit"]')) {
                current = null;
                return;
            }
            current.querySelector('.psb-admin-section-body').appendChild(child);
        });
    }

    var state = loadState();

    cards.forEach(function (card, index) {
        var body = card.querySelector(':scope > .card-body');
        if (!body) return;

        var titleEl = body.querySelector('h6');
        var title = titleEl ? titleEl.textContent.trim() : 'Bagian';
        var id = sectionId(card, title, index);
        card.dataset.sectionId = id;
        if (!card.id) card.id = id;

        var head = document.createElement('div');
        head.className = 'psb-admin-section-head';
        var toggle = makeToggle(title);
        head.appendChild(toggle);

        var actions = body.querySelector('.p-3 .d-flex.gap-2');
        if (actions) head.appendChild(actions);

        var panel = document.createElement('div');
        panel.className = 'psb-admin-section-body';
        if (body.classList.contains('p-0')) panel.classList.add('p-0-keep');

        if (titleEl) titleEl.remove();
        while (body.firstChild) panel.appendChild(body.firstChild);

        body.appendChild(head);
        body.appendChild(panel);

        var form = panel.querySelector('form');
        if (form) enhanceInner(form);

        var shouldOpen = hashId !== '' && (card.id === hashId || !!card.querySelector('#' + hashId));
        if (!shouldOpen && Object.prototype.hasOwnProperty.call(state, id)) {
            shouldOpen = !!state[id];
        }
        setOpen(card, shouldOpen, state);

        toggle.addEventListener('click', function () {
            var open = !card.classList.contains('is-open');
            setOpen(card, open, state);
            saveState(state);
        });

        panel.querySelectorAll('.psb-admin-subsection').forEach(function (sub) {
            var subId = sub.dataset.sectionId;
            var subToggle = sub.querySelector('.psb-admin-section-toggle');
            var subOpen = Object.prototype.hasOwnProperty.call(state, subId) ? !!state[subId] : false;
            setOpen(sub, subOpen, state);
            subToggle.addEventListener('click', function () {
                var open = !sub.classList.contains('is-open');
                setOpen(sub, open, state);
                saveState(state);
            });
        });
    });

    saveState(state);

    var toolbar = document.querySelector('.psb-admin-section-toolbar');
    if (toolbar) {
        toolbar.addEventListener('click', function (ev) {
            var btn = ev.target.closest('[data-psb-sections]');
            if (!btn) return;
            var open = btn.getAttribute('data-psb-sections') === 'open';
            document.querySelectorAll('.psb-admin-section, .psb-admin-subsection').forEach(function (section) {
                setOpen(section, open, state);
            });
            saveState(state);
        });
    }

    if (hashId) {
        var target = document.getElementById(hashId);
        if (target) target.scrollIntoView({ block: 'start' });
    }
})();
