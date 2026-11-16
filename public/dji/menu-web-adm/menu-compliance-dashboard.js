(function () {
    'use strict';

    function ready(callback) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', callback);
            return;
        }

        callback();
    }

    function showPanel(root, key) {
        const panels = Array.from(root.querySelectorAll('[data-compliance-panel]'));
        const requested = panels.find(function (panel) {
            return panel.getAttribute('data-compliance-panel') === key;
        });

        if (!requested) return false;

        panels.forEach(function (panel) {
            const active = panel === requested;
            panel.hidden = !active;
            panel.classList.toggle('is-active', active);
        });

        return true;
    }

    function setActiveNav(buttons, activeButton) {
        buttons.forEach(function (button) {
            const active = button === activeButton;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    ready(function () {
        const root = document.querySelector('[data-compliance-menu-root]');
        if (!root) return;

        const buttons = Array.from(root.querySelectorAll('[data-compliance-nav]'));

        buttons.forEach(function (button) {
            button.setAttribute('aria-pressed', button.classList.contains('is-active') ? 'true' : 'false');

            button.addEventListener('click', function (event) {
                event.preventDefault();

                const target = this.getAttribute('data-compliance-target') || 'inicio';

                setActiveNav(buttons, this);
                showPanel(root, target);

                const url = new URL(window.location.href);
                url.searchParams.set('panel', target);
                window.history.replaceState({}, '', url.toString());
            });
        });

        const requestedPanel = new URLSearchParams(window.location.search).get('panel');

        if (requestedPanel && showPanel(root, requestedPanel)) {
            const targetButton = buttons.find(function (button) {
                return button.getAttribute('data-compliance-target') === requestedPanel;
            });

            if (targetButton) {
                setActiveNav(buttons, targetButton);
            }
        }
    });
})();