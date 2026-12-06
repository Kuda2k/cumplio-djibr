(function () {
    'use strict';

    const body = document.body;
    const collapseButton = document.querySelector('[data-saas-collapse]');
    const primaryLinks = Array.from(document.querySelectorAll('.saas-nav-item[data-saas-open-panel]'));
    const systemLinks = Array.from(document.querySelectorAll('.saas-system-link[data-saas-open-panel]'));
    const panelLinks = Array.from(document.querySelectorAll('[data-saas-open-panel]'));
    const views = Array.from(document.querySelectorAll('[data-saas-view]'));
    const systemCards = Array.from(document.querySelectorAll('.saas-system-card'));
    const portalHeader = document.querySelector('[data-saas-header]');
    const systemTitle = portalHeader ? portalHeader.querySelector('[data-saas-header-system-title]') : null;
    const systemSubtitle = portalHeader ? portalHeader.querySelector('[data-saas-header-system-subtitle]') : null;
    const systemVersion = portalHeader ? portalHeader.querySelector('[data-saas-header-system-version]') : null;
    const logoModal = document.querySelector('[data-saas-logo-modal]');
    const logoOpenButton = document.querySelector('[data-saas-logo-open]');
    const logoCloseButtons = Array.from(document.querySelectorAll('[data-saas-logo-close]'));
    const entityModals = Array.from(document.querySelectorAll('[data-saas-modal]'));
    const entityModalOpenButtons = Array.from(document.querySelectorAll('[data-saas-modal-open]'));
    const entityModalCloseButtons = Array.from(document.querySelectorAll('[data-saas-modal-close]'));
    const locationShareButtons = Array.from(document.querySelectorAll('[data-saas-share-location]'));
    const locationUseButton = document.querySelector('[data-saas-use-location]');
    const mapElement = document.querySelector('#saas-entity-map');
    const latitudeInput = document.querySelector('[data-saas-latitud]');
    const longitudeInput = document.querySelector('[data-saas-longitud]');
    const savedMapElement = document.querySelector('[data-saas-saved-map]');
    const locationPreviewMapElement = document.querySelector('[data-saas-location-preview-map]');
    const locationPrintButtons = Array.from(document.querySelectorAll('[data-saas-print-location]'));
    const notificationsToggle = document.querySelector('[data-saas-notifications-toggle]');
    const notificationsPopover = document.querySelector('[data-saas-notifications]');
    const departmentSelect = document.querySelector('[data-saas-departamento]');
    const provinceSelect = document.querySelector('[data-saas-provincia]');
    const districtSelect = document.querySelector('[data-saas-distrito]');
    const ubigeoCatalog = Array.isArray(window.portalSaasUbigeo) ? window.portalSaasUbigeo : [];
    const selectedUbigeo = window.portalSaasUbigeoSeleccionado || {};
    let entityMap = null;
    let entityMarker = null;
    let savedEntityMap = null;
    let locationPreviewMap = null;

    function syncMenuState() {
        if (!collapseButton) return;
        const isCollapsed = body.classList.contains('saas-collapsed');
        const text = collapseButton.querySelector('.saas-toggle-text');
        const label = isCollapsed ? 'Expandir menú' : 'Contraer menú';
        if (text) text.textContent = label;
        collapseButton.setAttribute('aria-pressed', isCollapsed ? 'false' : 'true');
        collapseButton.setAttribute('aria-label', label);
        collapseButton.setAttribute('title', label);
    }

    function normalizeSidebarUserLink() {
        const iconUrl = '/assets/entidad/icons/funcionario-responsable.png?v=20260702';

        Array.from(document.querySelectorAll('.saas-nav-item[href*="/entidad/usuarios"]')).forEach(function (link) {
            const label = 'Gestión de usuarios';
            const text = link.querySelector('span');
            const image = link.querySelector('img');

            link.setAttribute('data-saas-tooltip', label);
            link.setAttribute('aria-label', label);
            if (text) text.textContent = label;
            if (image && !String(image.getAttribute('src') || '').includes('funcionario-responsable.png?v=20260702')) {
                image.setAttribute('src', iconUrl);
            }
        });
    }

    function clearActiveSidebar() {
        primaryLinks.forEach(function (link) {
            link.classList.remove('is-current', 'is-active');
            link.removeAttribute('aria-current');
        });
        systemLinks.forEach(function (link) {
            link.classList.remove('is-current', 'is-system-active', 'is-active');
            link.removeAttribute('aria-current');
        });
    }

    function refreshEmbeddedSystems() {
        const activeSystemViews = Array.from(document.querySelectorAll('.saas-view--system.is-active'));

        activeSystemViews.forEach(function (view) {
            view.style.width = '100%';
            view.style.minWidth = '0';

            const iframe = view.querySelector('.saas-system-embed');
            if (!iframe) return;

            iframe.style.display = 'block';
            iframe.style.width = '100%';
            iframe.style.minWidth = '0';
            iframe.style.border = '0';

            try {
                iframe.dispatchEvent(new Event('resize'));
            } catch (error) {}
        });

        window.dispatchEvent(new Event('resize'));
    }

    function showPanel(panelName) {
        const nextPanel = panelName || 'inicio';

        body.classList.toggle('saas-panel-mis-sistemas', nextPanel === 'mis-sistemas');
        body.setAttribute('data-saas-active-panel', nextPanel);

        views.forEach(function (view) {
            const active = view.getAttribute('data-saas-view') === nextPanel;
            view.hidden = !active;
            view.classList.toggle('is-active', active);
        });

        if (nextPanel === 'entidad') {
            window.setTimeout(refreshLocationMaps, 80);
        }

        if (nextPanel === 'compliance') {
            window.setTimeout(refreshEmbeddedSystems, 60);
            window.setTimeout(refreshEmbeddedSystems, 220);
        }

    }

    function markPrimary(panelName) {
        clearActiveSidebar();
        primaryLinks.forEach(function (link) {
            const active = link.getAttribute('data-saas-open-panel') === panelName;
            if (active) {
                link.classList.add('is-current');
                link.setAttribute('aria-current', 'page');
            }
        });
    }

    function markSystem(link) {
        clearActiveSidebar();
        if (link) {
            link.classList.add('is-current');
            link.setAttribute('aria-current', 'page');
        }
    }

    function focusElement(selector) {
        if (!selector || selector.indexOf('#') !== 0) return;
        const target = document.querySelector(selector);
        if (!target) return;
        systemCards.forEach(card => card.classList.remove('saas-focus-pulse'));
        target.classList.add('saas-focus-pulse');
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        window.setTimeout(function () {
            target.classList.remove('saas-focus-pulse');
        }, 1400);
    }

    function setSystemHeaderVisibility(visible) {
        if (!portalHeader) return;

        const systemFields = Array.from(portalHeader.querySelectorAll('[data-saas-header-system-title], [data-saas-header-system-subtitle], [data-saas-header-system-version]'));
        const containers = [];

        systemFields.forEach(function (field) {
            const container = field.closest('[data-saas-system-header], .saas-header-system, .saas-system-header, .saas-header-system-context, .saas-system-context, .saas-context-system')
                || field.closest('section, article, div');

            if (container && container !== portalHeader && containers.indexOf(container) === -1) {
                containers.push(container);
            }
        });

        containers.forEach(function (container) {
            container.hidden = !visible;
            container.classList.toggle('is-hidden', !visible);
            container.style.display = visible ? '' : 'none';
        });
    }

    function setHeaderEntity() {
        if (!portalHeader) return;
        portalHeader.setAttribute('data-header-mode', 'entity');
        setSystemHeaderVisibility(false);
    }

    function setHeaderSystem(link) {
        if (!portalHeader || !link) return;
        if (systemTitle) systemTitle.textContent = link.getAttribute('data-saas-header-title') || 'Sistema';
        if (systemSubtitle) systemSubtitle.textContent = link.getAttribute('data-saas-header-subtitle') || 'Sistema habilitado para la entidad.';
        if (systemVersion) systemVersion.textContent = link.getAttribute('data-saas-header-version') || '1.0.0';
        portalHeader.setAttribute('data-header-mode', 'system');
        setSystemHeaderVisibility(true);
    }

    function syncHeaderFromLink(link) {
        if (link && link.getAttribute('data-saas-header-mode') === 'system') {
            setHeaderSystem(link);
            return;
        }

        setHeaderEntity();
    }

    function openPanelFromLink(link) {
        let panel = link.getAttribute('data-saas-open-panel') || 'inicio';
        if (panel === 'sistemas') panel = 'mis-sistemas';
        const focus = link.getAttribute('data-saas-focus');
        const isSystemMenuLink = link.classList.contains('saas-system-link');

        syncHeaderFromLink(link);
        showPanel(panel);

        if (isSystemMenuLink) {
            markSystem(link);
        } else {
            markPrimary(panel);
        }

        const nextHash = panel === 'mis-sistemas' ? '#mis-sistemas' : '#panel-' + panel;
        if (window.location.hash !== nextHash) {
            window.history.replaceState(null, '', nextHash);
        }

        if (focus) {
            window.setTimeout(function () { focusElement(focus); }, 80);
        } else {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    function setLogoModalOpen(open) {
        if (!logoModal) return;
        logoModal.hidden = !open;
        document.body.classList.toggle('saas-modal-open', open);
        if (open) {
            const fileInput = logoModal.querySelector('input[type="file"]');
            if (fileInput) fileInput.focus();
        }
    }

    function currentCoordinates() {
        const latitudeRaw = latitudeInput ? latitudeInput.value.trim() : '';
        const longitudeRaw = longitudeInput ? longitudeInput.value.trim() : '';
        const latitude = Number(latitudeRaw);
        const longitude = Number(longitudeRaw);

        return latitudeRaw !== '' && longitudeRaw !== '' && Number.isFinite(latitude) && Number.isFinite(longitude)
            ? [latitude, longitude]
            : null;
    }

    function setCoordinates(latitude, longitude, center) {
        if (!latitudeInput || !longitudeInput) return;
        latitudeInput.value = Number(latitude).toFixed(7);
        longitudeInput.value = Number(longitude).toFixed(7);
        if (!entityMap || !window.L) return;
        if (!entityMarker) {
            entityMarker = window.L.marker([latitude, longitude], { draggable: true }).addTo(entityMap);
            entityMarker.on('dragend', function () {
                const point = entityMarker.getLatLng();
                setCoordinates(point.lat, point.lng, false);
            });
        } else {
            entityMarker.setLatLng([latitude, longitude]);
        }
        if (center) entityMap.setView([latitude, longitude], 17);
    }

    function ensureLocationMap() {
        if (!mapElement || entityMap || !window.L) return;
        const initial = currentCoordinates() || [-12.046374, -77.042793];
        entityMap = window.L.map(mapElement).setView(initial, currentCoordinates() ? 17 : 12);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(entityMap);
        entityMap.on('click', function (event) {
            setCoordinates(event.latlng.lat, event.latlng.lng, false);
        });
        if (currentCoordinates()) setCoordinates(initial[0], initial[1], false);
    }

    function ensureSavedLocationMap() {
        if (!savedMapElement || !window.L || savedMapElement.getAttribute('data-map-ready') === 'true') return;
        const latitude = Number(savedMapElement.getAttribute('data-latitud'));
        const longitude = Number(savedMapElement.getAttribute('data-longitud'));
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
        savedEntityMap = window.L.map(savedMapElement, { dragging: false, scrollWheelZoom: false }).setView([latitude, longitude], 16);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(savedEntityMap);
        window.L.marker([latitude, longitude]).addTo(savedEntityMap);
        savedMapElement.setAttribute('data-map-ready', 'true');
    }

    function ensureLocationPreviewMap() {
        if (!locationPreviewMapElement || !window.L || locationPreviewMap) return;
        const latitude = Number(locationPreviewMapElement.getAttribute('data-latitud'));
        const longitude = Number(locationPreviewMapElement.getAttribute('data-longitud'));
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;

        locationPreviewMap = window.L.map(locationPreviewMapElement).setView([latitude, longitude], 17);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(locationPreviewMap);
        window.L.marker([latitude, longitude]).addTo(locationPreviewMap);
    }

    function refreshLocationMaps() {
        if (entityMap) entityMap.invalidateSize();
        if (savedEntityMap) savedEntityMap.invalidateSize();
        if (locationPreviewMap) locationPreviewMap.invalidateSize();
    }

    function setEntityModalOpen(name, open) {
        const modal = entityModals.find(function (item) {
            return item.getAttribute('data-saas-modal') === name;
        });
        if (!modal) return;
        modal.hidden = !open;
        document.body.classList.toggle('saas-modal-open', open);
        if (open && name === 'ubicacion') {
            ensureLocationMap();
            window.setTimeout(function () {
                refreshLocationMaps();
            }, 120);
        }
        if (open && name === 'ubicacion-preview') {
            ensureLocationPreviewMap();
            window.setTimeout(function () {
                refreshLocationMaps();
            }, 120);
        }
    }

    function closeEntityModals() {
        entityModals.forEach(function (modal) {
            modal.hidden = true;
        });
        document.body.classList.remove('saas-modal-open');
    }

    function shareLocation() {
        const coordinates = currentCoordinates();
        if (!coordinates) return;
        const url = 'https://www.openstreetmap.org/?mlat=' + encodeURIComponent(coordinates[0]) +
            '&mlon=' + encodeURIComponent(coordinates[1]) + '#map=17/' + coordinates[0] + '/' + coordinates[1];
        if (navigator.share) {
            navigator.share({ title: 'Ubicación de la entidad', url: url }).catch(function () {});
            return;
        }
        navigator.clipboard.writeText(url).then(function () {
            window.alert('Enlace de ubicación copiado.');
        }).catch(function () {
            window.open(url, '_blank', 'noopener,noreferrer');
        });
    }

    function uniqueValues(items, key) {
        return Array.from(new Set(items.map(function (item) { return String(item[key] || ''); }).filter(Boolean)))
            .sort(function (a, b) { return a.localeCompare(b, 'es'); });
    }

    function fillSelect(select, items, selectedValue, placeholder) {
        if (!select) return;
        select.innerHTML = '';
        const empty = document.createElement('option');
        empty.value = '';
        empty.textContent = placeholder;
        select.appendChild(empty);
        items.forEach(function (item) {
            const option = document.createElement('option');
            option.value = String(item.value);
            option.textContent = item.label;
            option.selected = String(item.value) === String(selectedValue || '');
            select.appendChild(option);
        });
    }

    function syncDistricts(selectedId) {
        if (!provinceSelect || !districtSelect) return;
        const province = provinceSelect.value;
        const districts = ubigeoCatalog
            .filter(function (item) { return String(item.provincia || '') === province; })
            .map(function (item) { return { value: item.id, label: item.distrito }; });
        fillSelect(districtSelect, districts, selectedId, 'Seleccione distrito');
    }

    function syncProvinces(selectedProvince, selectedDistrict) {
        if (!departmentSelect || !provinceSelect) return;
        const department = departmentSelect.value;
        const provinces = uniqueValues(
            ubigeoCatalog.filter(function (item) { return String(item.departamento || '') === department; }),
            'provincia'
        ).map(function (item) { return { value: item, label: item }; });
        fillSelect(provinceSelect, provinces, selectedProvince, 'Seleccione provincia');
        syncDistricts(selectedDistrict);
    }

    function initUbigeoSelectors() {
        if (!departmentSelect || !provinceSelect || !districtSelect) return;
        const departments = uniqueValues(ubigeoCatalog, 'departamento')
            .map(function (item) { return { value: item, label: item }; });
        fillSelect(departmentSelect, departments, selectedUbigeo.departamento, 'Seleccione departamento');
        syncProvinces(selectedUbigeo.provincia, selectedUbigeo.id);
        departmentSelect.addEventListener('change', function () { syncProvinces('', ''); });
        provinceSelect.addEventListener('change', function () { syncDistricts(''); });
    }

    const menuStateKey = 'cumplio.portalSaas.menuState';
    const storedMenuState = window.localStorage ? window.localStorage.getItem(menuStateKey) : null;
    if (storedMenuState === 'collapsed') {
        body.classList.add('saas-collapsed');
    } else {
        body.classList.remove('saas-collapsed');
    }
    normalizeSidebarUserLink();
    syncMenuState();

    function panelFromHash(hash) {
        const raw = String(hash || '').trim();
        let value = raw.indexOf('#panel-') === 0
            ? raw.replace('#panel-', '').trim()
            : raw.replace('#', '').trim();

        if (value === 'sistemas') value = 'mis-sistemas';
        if (!value) value = window.portalSaasInitialPanel || 'inicio';

        const exists = views.some(function (view) {
            return view.getAttribute('data-saas-view') === value;
        });

        return exists ? value : 'inicio';
    }

    function findSystemLinkByPanel(panelName) {
        return systemLinks.find(function (link) {
            return link.getAttribute('data-saas-open-panel') === panelName;
        }) || null;
    }

    function applyInitialPanel() {
        if (!views.length) {
            if (portalHeader && portalHeader.getAttribute('data-header-mode') === 'system') {
                setSystemHeaderVisibility(true);
            }
            return;
        }

        const initialPanel = panelFromHash(window.location.hash);
        const initialSystemLink = findSystemLinkByPanel(initialPanel);

        showPanel(initialPanel);

        if (initialSystemLink) {
            syncHeaderFromLink(initialSystemLink);
            markSystem(initialSystemLink);
        } else {
            setHeaderEntity();
            markPrimary(initialPanel);
        }
    }

    applyInitialPanel();
    ensureSavedLocationMap();
    initUbigeoSelectors();

    window.addEventListener('hashchange', function () {
        applyInitialPanel();
    });

    window.addEventListener('resize', function () {
        window.setTimeout(refreshLocationMaps, 80);
    });

    if (window.ResizeObserver) {
        const locationMapResizeObserver = new ResizeObserver(function () {
            window.setTimeout(refreshLocationMaps, 40);
        });
        if (savedMapElement) locationMapResizeObserver.observe(savedMapElement);
        if (mapElement) locationMapResizeObserver.observe(mapElement);
        if (locationPreviewMapElement) locationMapResizeObserver.observe(locationPreviewMapElement);
    }

    if (collapseButton) {
        collapseButton.addEventListener('click', function (event) {
            event.preventDefault();
            body.classList.toggle('saas-collapsed');
            if (window.localStorage) {
                window.localStorage.setItem(menuStateKey, body.classList.contains('saas-collapsed') ? 'collapsed' : 'expanded');
            }
            syncMenuState();
        });
    }

    panelLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (!link.getAttribute('data-saas-open-panel')) return;
            event.preventDefault();
            openPanelFromLink(link);
        });
    });

    if (logoOpenButton) {
        logoOpenButton.addEventListener('click', function () {
            setLogoModalOpen(true);
        });
    }

    logoCloseButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            setLogoModalOpen(false);
        });
    });

    entityModalOpenButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            setEntityModalOpen(button.getAttribute('data-saas-modal-open'), true);
        });
    });

    entityModalCloseButtons.forEach(function (button) {
        button.addEventListener('click', closeEntityModals);
    });

    locationShareButtons.forEach(function (button) {
        button.addEventListener('click', shareLocation);
    });

    locationPrintButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            document.body.classList.add('saas-print-location-preview');
            window.print();
        });
    });

    window.addEventListener('afterprint', function () {
        document.body.classList.remove('saas-print-location-preview');
    });

    if (locationUseButton) {
        locationUseButton.addEventListener('click', function () {
            if (!navigator.geolocation) {
                window.alert('El navegador no permite obtener la ubicación actual.');
                return;
            }
            navigator.geolocation.getCurrentPosition(function (position) {
                setCoordinates(position.coords.latitude, position.coords.longitude, true);
            }, function () {
                window.alert('No fue posible obtener la ubicación actual.');
            });
        });
    }

    if (notificationsToggle && notificationsPopover) {
        notificationsToggle.addEventListener('click', function () {
            notificationsPopover.hidden = !notificationsPopover.hidden;
        });
        document.addEventListener('click', function (event) {
            if (!notificationsPopover.hidden && !notificationsPopover.contains(event.target) && !notificationsToggle.contains(event.target)) {
                notificationsPopover.hidden = true;
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setLogoModalOpen(false);
            closeEntityModals();
        }
    });
})();
