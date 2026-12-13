/**
 * Apeiron Kit - Detail Acara
 * Tabs with a sliding indicator and swipe, live status badges (H-n / today / live / done),
 * an add-to-calendar menu (Google link + generated .ics), a tap-to-load map, copy address and scroll reveal.
 */
(function () {
    'use strict';

    if (window.__apeironDetailAcaraLoaded) return;
    window.__apeironDetailAcaraLoaded = true;

    var ROOT = '[data-apeiron-detail-acara]';
    var SWIPE_DISTANCE = 45;
    var DAY = 86400000;
    var widgets = [];
    var hookRegistered = false;
    var statusTimer = null;

    var revealObserver = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-revealed');
            revealObserver.unobserve(entry.target);
        });
    }, { threshold: 0.18, rootMargin: '0px 0px -8% 0px' }) : null;

    /* ---------- Kartu Kalender: the day counts up from 0, each number dropping in ---------- */

    var COUNT_DURATION = 2400;
    var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    function countDay(ticket, wait) {
        var el = q(ticket, '.apeiron-detail-acara__day');
        var target = el ? parseInt(el.getAttribute('data-target') || el.textContent, 10) : NaN;
        if (!el || !(target > 0)) return;
        var delay = (parseInt(ticket.style.getPropertyValue('--da-index'), 10) || 0) * 80 + (wait || 0);
        var shown = 0;
        var begin = null;
        el.setAttribute('aria-label', String(target));
        el.textContent = '0';
        // One update per frame on an ease-out curve, so the count is smooth and slows down near the real day.
        // Two alternating classes restart the small drop without forcing a layout for every number.
        var step = function (now) {
            if (!el.isConnected) return;
            if (begin === null) begin = now + delay;
            var t = (now - begin) / COUNT_DURATION;
            if (t >= 0) {
                var n = t >= 1 ? target : Math.round((1 - Math.pow(1 - t, 3)) * target);
                if (n !== shown) {
                    var odd = n % 2 === 1;
                    shown = n;
                    el.textContent = String(n);
                    el.classList.remove(odd ? 'is-flip-b' : 'is-flip');
                    el.classList.add(odd ? 'is-flip' : 'is-flip-b');
                }
            }
            if (t < 1) window.requestAnimationFrame(step);
        };
        window.requestAnimationFrame(step);
    }

    var countObserver = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            countObserver.unobserve(entry.target);
            // Let the card finish fading in before the number starts to move.
            countDay(entry.target, entry.target.closest('[data-reveal="yes"]') ? 450 : 0);
        });
    }, { threshold: 0.3 }) : null;

    var resizeObserver = 'ResizeObserver' in window ? new ResizeObserver(function (entries) {
        entries.forEach(function (entry) {
            widgets.forEach(function (state) {
                if (state.tablist === entry.target) moveIndicator(state);
            });
        });
    }) : null;

    function toArray(list) {
        return Array.prototype.slice.call(list || []);
    }

    function q(root, selector) {
        return root.querySelector(selector);
    }

    function qa(root, selector) {
        return toArray(root.querySelectorAll(selector));
    }

    /* ---------- Tabs ---------- */

    function moveIndicator(state) {
        if (!state.indicator) return;
        var tab = state.tabs[state.index];
        if (!tab) return;
        state.indicator.style.width = tab.offsetWidth + 'px';
        state.indicator.style.transform = 'translateX(' + tab.offsetLeft + 'px)';
    }

    function select(state, index, focus) {
        var total = state.tickets.length;
        if (!state.tabs.length || total < 2) return;
        index = (index + total) % total;
        if (index === state.index) return;

        var forward = index > state.index;
        state.tickets[state.index].hidden = true;
        state.tickets[state.index].classList.remove('is-active', 'is-entering', 'from-prev');
        closeMenus(state.root);

        state.index = index;
        var ticket = state.tickets[index];
        ticket.hidden = false;
        ticket.classList.add('is-active', 'is-revealed');
        ticket.classList.toggle('from-prev', !forward);
        ticket.classList.remove('is-entering');
        void ticket.offsetWidth; // Restart the entrance animation.
        ticket.classList.add('is-entering');

        state.tabs.forEach(function (tab, i) {
            var active = i === index;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
        });
        state.dots.forEach(function (dot, i) {
            dot.classList.toggle('is-active', i === index);
        });

        if (focus) state.tabs[index].focus();
        if (state.tabs[index].scrollIntoView && state.tablist.scrollWidth > state.tablist.clientWidth) {
            state.tablist.scrollTo({ left: state.tabs[index].offsetLeft - 20, behavior: 'smooth' });
        }
        moveIndicator(state);
        updateStatus(state);
    }

    function bindTabs(state) {
        state.tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { select(state, i, false); });
            tab.addEventListener('keydown', function (event) {
                var key = event.key;
                if (key === 'ArrowRight' || key === 'ArrowDown') select(state, state.index + 1, true);
                else if (key === 'ArrowLeft' || key === 'ArrowUp') select(state, state.index - 1, true);
                else if (key === 'Home') select(state, 0, true);
                else if (key === 'End') select(state, state.tabs.length - 1, true);
                else return;
                event.preventDefault();
            });
        });

        // Swipe the card left/right to switch events; vertical scrolling is left alone.
        var area = q(state.root, '.apeiron-detail-acara__events');
        var start = null;
        area.addEventListener('pointerdown', function (event) {
            if (event.pointerType === 'mouse' || event.target.closest('a, button, iframe, .apeiron-detail-acara__menu')) return;
            start = { x: event.clientX, y: event.clientY };
        });
        area.addEventListener('pointerup', function (event) {
            if (!start) return;
            var dx = event.clientX - start.x;
            var dy = event.clientY - start.y;
            start = null;
            if (Math.abs(dx) < SWIPE_DISTANCE || Math.abs(dx) < Math.abs(dy) * 1.3) return;
            select(state, state.index + (dx < 0 ? 1 : -1), false);
        });
        area.addEventListener('pointercancel', function () { start = null; });

        if (resizeObserver) resizeObserver.observe(state.tablist);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { moveIndicator(state); });
        moveIndicator(state);
    }

    /* ---------- Status ---------- */

    function dayNumber(ms, offset) {
        return Math.floor((ms + offset * 60000) / DAY);
    }

    function statusFor(state, ticket, now) {
        var start = Number(ticket.getAttribute('data-start')) || 0;
        var end = Number(ticket.getAttribute('data-end')) || start;
        var labels = state.labels;
        if (!start) return null;
        if (now >= end) return { text: labels.done, kind: 'done' };
        if (now >= start) return { text: labels.live, kind: 'live' };
        var diff = dayNumber(start, state.offset) - dayNumber(now, state.offset);
        if (diff <= 0) return { text: labels.today, kind: 'soon' };
        if (diff === 1) return { text: labels.tomorrow, kind: 'soon' };
        return { text: labels.days.replace('%d', String(diff)), kind: 'upcoming' };
    }

    function updateStatus(state) {
        var now = Date.now();
        state.tickets.forEach(function (ticket) {
            var status = statusFor(state, ticket, now);
            if (!status) return;
            // The card itself carries the state too, so layouts such as Kartu Kalender can style it.
            ticket.classList.toggle('is-live', status.kind === 'live');
            ticket.classList.toggle('is-done', status.kind === 'done');
            var badge = q(ticket, '[data-status]');
            if (!badge) return;
            if (badge.textContent !== status.text) badge.textContent = status.text;
            badge.classList.toggle('is-live', status.kind === 'live');
            badge.classList.toggle('is-done', status.kind === 'done');
            badge.hidden = false;
        });
    }

    function startStatusTimer() {
        if (statusTimer) return;
        statusTimer = window.setInterval(function () {
            if (document.hidden) return;
            pruneWidgets();
            widgets.forEach(updateStatus);
        }, 30000);
    }

    /* ---------- Calendar ---------- */

    function closeMenus(scope, except) {
        qa(scope || document, '.apeiron-detail-acara__menu:not([hidden])').forEach(function (menu) {
            if (menu === except) return;
            menu.hidden = true;
            var button = menu.parentNode.querySelector('[data-action="calendar"]');
            if (button) button.setAttribute('aria-expanded', 'false');
        });
    }

    function icsText(value) {
        return String(value || '')
            .replace(/\\/g, '\\\\')
            .replace(/\r?\n/g, '\\n')
            .replace(/([,;])/g, '\\$1');
    }

    function buildIcs(ticket) {
        var stamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
        var summary = ticket.getAttribute('data-summary') || '';
        var lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//ApeironKit//Detail Acara//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:' + (ticket.getAttribute('data-start-utc') || stamp) + '-' + ticket.id + '@' + (location.hostname || 'apeiron'),
            'DTSTAMP:' + stamp,
            'DTSTART:' + ticket.getAttribute('data-start-utc'),
            'DTEND:' + ticket.getAttribute('data-end-utc'),
            'SUMMARY:' + icsText(summary),
            'LOCATION:' + icsText(ticket.getAttribute('data-location')),
            'DESCRIPTION:' + icsText(ticket.getAttribute('data-details')),
            'URL:' + location.href.split('#')[0],
            'BEGIN:VALARM',
            'TRIGGER:-P1D',
            'ACTION:DISPLAY',
            'DESCRIPTION:' + icsText(summary),
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR'
        ];
        return { text: lines.join('\r\n') + '\r\n', name: (summary || 'acara').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.ics' };
    }

    function downloadIcs(ticket) {
        var ics = buildIcs(ticket);
        var isIOS = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        // iOS opens a calendar data URL straight in the "Add to Calendar" sheet; elsewhere a file download works best.
        if (isIOS || typeof Blob === 'undefined' || !window.URL || !URL.createObjectURL) {
            window.location.href = 'data:text/calendar;charset=utf-8,' + encodeURIComponent(ics.text);
            return;
        }
        var url = URL.createObjectURL(new Blob([ics.text], { type: 'text/calendar;charset=utf-8' }));
        var link = document.createElement('a');
        link.href = url;
        link.download = ics.name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
    }

    /* ---------- Map ---------- */

    function toggleMap(state, button) {
        var ticket = button.closest('.apeiron-detail-acara__ticket');
        var map = ticket && q(ticket, '.apeiron-detail-acara__map');
        if (!map) return;
        var open = !map.classList.contains('is-open');
        if (open && !map.querySelector('iframe')) {
            var frame = document.createElement('iframe');
            frame.src = map.getAttribute('data-src');
            frame.title = map.getAttribute('data-title') || 'Peta lokasi';
            frame.loading = 'lazy';
            frame.referrerPolicy = 'no-referrer-when-downgrade';
            frame.setAttribute('allowfullscreen', '');
            q(map, '.apeiron-detail-acara__map-inner').appendChild(frame);
        }
        map.classList.toggle('is-open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        var label = q(button, '[data-map-label]');
        if (label) label.textContent = open ? state.labels.mapClose : state.labels.map;
    }

    /* ---------- Copy ---------- */

    function showToast(state, text) {
        var toast = state.toast;
        if (!toast) return;
        var styles = window.getComputedStyle(state.root);
        ['--da-toast-bg', '--da-toast-text'].forEach(function (name) {
            var value = styles.getPropertyValue(name).trim();
            if (value) toast.style.setProperty(name, value);
            else toast.style.removeProperty(name);
        });
        toast.textContent = text;
        void toast.offsetWidth;
        toast.classList.add('is-visible');
        window.clearTimeout(state.toastTimer);
        state.toastTimer = window.setTimeout(function () {
            toast.classList.remove('is-visible');
        }, 2200);
    }

    function legacyCopy(text) {
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.cssText = 'position:fixed;top:-1000px;opacity:0';
        document.body.appendChild(area);
        area.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        area.remove();
        return ok;
    }

    function copyAddress(state, button) {
        var text = button.getAttribute('data-copy') || '';
        var done = function () { showToast(state, state.labels.copied); };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done, function () { if (legacyCopy(text)) done(); });
        } else if (legacyCopy(text)) {
            done();
        }
    }

    /* ---------- Setup ---------- */

    function bindActions(state) {
        state.root.addEventListener('click', function (event) {
            var button = event.target.closest('[data-action]');
            if (!button || !state.root.contains(button)) return;
            var action = button.getAttribute('data-action');
            var ticket = button.closest('.apeiron-detail-acara__ticket');

            if (action === 'calendar') {
                var menu = button.parentNode.querySelector('.apeiron-detail-acara__menu');
                var open = menu.hidden;
                closeMenus(document, menu);
                menu.hidden = !open;
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    var first = menu.querySelector('[role="menuitem"]');
                    if (first && event.detail === 0) first.focus();
                }
            } else if (action === 'ics') {
                downloadIcs(ticket);
                closeMenus(state.root);
            } else if (action === 'map') {
                toggleMap(state, button);
            } else if (action === 'copy') {
                copyAddress(state, button);
            }
        });

        qa(state.root, '.apeiron-detail-acara__menu a').forEach(function (link) {
            link.addEventListener('click', function () { closeMenus(state.root); });
        });
    }

    // Elementor's editor re-renders a widget on every content change; forget the old copies
    // (and the toast each one moved to <body>) so a long editing session does not pile them up.
    function pruneWidgets() {
        widgets = widgets.filter(function (state) {
            if (state.root.isConnected) return true;
            if (resizeObserver && state.tablist) resizeObserver.unobserve(state.tablist);
            window.clearTimeout(state.toastTimer);
            if (state.toast && state.toast.parentNode) state.toast.parentNode.removeChild(state.toast);
            return false;
        });
    }

    function init(root) {
        if (!root || root.__apeironDetailAcara) return;
        pruneWidgets();

        var state = {
            root: root,
            index: 0,
            offset: Number(root.getAttribute('data-tz-offset')) || 420,
            tablist: q(root, '.apeiron-detail-acara__tabs'),
            indicator: q(root, '.apeiron-detail-acara__tab-indicator'),
            tabs: qa(root, '.apeiron-detail-acara__tab'),
            dots: qa(root, '.apeiron-detail-acara__dot'),
            tickets: qa(root, '.apeiron-detail-acara__ticket'),
            toast: q(root, '.apeiron-detail-acara__toast'),
            toastTimer: null,
            labels: {
                today: root.getAttribute('data-label-today') || 'Hari Ini',
                tomorrow: root.getAttribute('data-label-tomorrow') || 'Besok',
                days: root.getAttribute('data-label-days') || 'H-%d',
                live: root.getAttribute('data-label-live') || 'Sedang Berlangsung',
                done: root.getAttribute('data-label-done') || 'Telah Berlangsung',
                copied: root.getAttribute('data-label-copied') || 'Alamat disalin',
                map: root.getAttribute('data-label-map') || 'Lihat Peta',
                mapClose: root.getAttribute('data-label-map-close') || 'Tutup Peta'
            }
        };
        root.__apeironDetailAcara = state;
        widgets.push(state);

        // The toast is position:fixed; move it to <body> so transformed ancestors cannot trap it.
        if (state.toast && state.toast.parentNode !== document.body) document.body.appendChild(state.toast);

        if (state.tablist) bindTabs(state);
        bindActions(state);
        updateStatus(state);
        startStatusTimer();

        if (root.getAttribute('data-reveal') === 'yes' && revealObserver) {
            state.tickets.forEach(function (ticket) {
                if (ticket.hidden) ticket.classList.add('is-revealed');
                else revealObserver.observe(ticket);
            });
        } else {
            state.tickets.forEach(function (ticket) { ticket.classList.add('is-revealed'); });
        }
        if (root.getAttribute('data-layout') === 'banner' && root.getAttribute('data-count') !== 'no' && countObserver && !reduceMotion) {
            state.tickets.forEach(function (ticket) {
                // Start from 0 right away, so the real day never flashes before the count begins.
                var day = q(ticket, '.apeiron-detail-acara__day');
                var target = day ? parseInt(day.textContent, 10) : NaN;
                if (!(target > 0)) return;
                day.setAttribute('data-target', String(target));
                day.setAttribute('aria-label', String(target));
                day.textContent = '0';
                countObserver.observe(ticket);
            });
        }
        root.classList.add('is-ready');
    }

    function initScope(scope) {
        var node = scope && scope[0] ? scope[0] : scope;
        if (!node || !node.querySelectorAll) return;
        if (node.matches && node.matches(ROOT)) init(node);
        qa(node, ROOT).forEach(init);
    }

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.apeiron-detail-acara__calendar')) closeMenus(document);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        var open = document.querySelector('.apeiron-detail-acara__menu:not([hidden])');
        if (!open) return;
        closeMenus(document);
        var button = open.parentNode.querySelector('[data-action="calendar"]');
        if (button) button.focus();
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) widgets.forEach(updateStatus);
    });

    function registerElementorHook() {
        if (hookRegistered || !window.elementorFrontend || !window.elementorFrontend.hooks) return;
        hookRegistered = true;
        window.elementorFrontend.hooks.addAction('frontend/element_ready/apeiron-detail-acara.default', initScope);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initScope(document); }, { once: true });
    } else {
        initScope(document);
    }
    window.addEventListener('elementor/frontend/init', registerElementorHook);
    registerElementorHook();
}());
