/**
 * Apeiron Kit - Kartu Rekening
 * One-tap copy, the wallet stack, slide dots and the entrance animation.
 */
(function () {
    'use strict';

    if (window.__apeironKartuRekeningLoaded) return;
    window.__apeironKartuRekeningLoaded = true;

    var ROOT = '[data-apeiron-kartu-rekening]';
    var P = '.apeiron-kartu-rekening__';
    var hookRegistered = false;
    var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    var revealObserver = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            revealObserver.unobserve(entry.target);
            enter(entry.target.closest(ROOT));
        });
    }, { rootMargin: '0px 0px -12% 0px' }) : null;

    // Slide: the dots are only needed while the row overflows. Stack: the opened list needs the card height.
    var resizeObserver = 'ResizeObserver' in window ? new ResizeObserver(function (entries) {
        entries.forEach(function (entry) {
            var root = entry.target.closest(ROOT);
            var state = root && root.__apeironKartuRekening;
            if (!state) return;
            if (state.layout === 'stack') measure(state);
            else syncDots(state);
        });
    }) : null;

    function qa(root, selector) {
        return Array.prototype.slice.call(root.querySelectorAll(selector));
    }

    function enter(root) {
        var state = root && root.__apeironKartuRekening;
        if (!state) return;
        root.classList.remove('is-waiting');
        root.classList.add('is-entering');
        // Drop the class afterwards: a finished "both" animation would keep overriding the stack's transforms.
        window.setTimeout(function () {
            root.classList.remove('is-entering');
        }, 1700 + state.cards.length * 110);
    }

    // One sweep now and then instead of an endless animation, so nothing is drawn in between or off screen.
    function shine(state) {
        var root = state.root;
        if (!root.isConnected) {
            window.clearInterval(state.shineTimer);
            return;
        }
        if (document.hidden || root.classList.contains('is-waiting') || root.classList.contains('is-entering')) return;
        root.classList.add('is-shining');
        window.setTimeout(function () { root.classList.remove('is-shining'); }, 1500 + state.cards.length * 110);
    }

    var shineObserver = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            var root = entry.target.closest(ROOT);
            var state = root && root.__apeironKartuRekening;
            if (!state) return;
            window.clearInterval(state.shineTimer);
            if (entry.isIntersecting) state.shineTimer = window.setInterval(function () { shine(state); }, 5000);
        });
    }) : null;

    /* ---------- Stack ---------- */

    function measure(state) {
        state.list.style.setProperty('--kr-height', state.cards[0].offsetHeight + 'px');
    }

    // The open card sits in front; the others follow in order and peek out below it, or line up below when expanded.
    function open(state, index) {
        var total = state.cards.length;
        var previous = state.index;
        state.index = (index + total) % total;
        state.cards.forEach(function (card, i) {
            var place = (i - state.index + total) % total;
            var shown = place === 0 || state.expanded;
            card.classList.toggle('is-open', shown);
            card.classList.toggle('is-leaving', i === previous && !shown);
            card.style.setProperty('--kr-order', String(place));
            card.style.setProperty('--kr-place', String(Math.min(place, 3)));
            card.style.zIndex = String(total - place);
            card.style.opacity = place > 3 && !shown ? '0' : '';
            card.inert = !shown;
        });
        state.dots.forEach(function (dot, i) {
            if (i === state.index) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
        window.clearTimeout(state.timer);
        state.timer = window.setTimeout(function () {
            state.cards.forEach(function (card) { card.classList.remove('is-leaving'); });
        }, 620);
    }

    function bindStack(state) {
        var startX = null;
        var startY = 0;
        var swipedAt = 0;

        function go(index) {
            if (index === state.index) return;
            state.root.classList.remove('is-entering');
            open(state, index);
        }

        function expand(expanded) {
            state.root.classList.remove('is-entering');
            state.expanded = expanded;
            state.root.classList.toggle('is-expanded', expanded);
            state.toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            state.toggle.textContent = state.toggle.getAttribute(expanded ? 'data-close' : 'data-open');
            open(state, state.index);
            // Folding a long list would otherwise leave the visitor far below it.
            if (!expanded && state.list.getBoundingClientRect().top < 0) {
                state.root.scrollIntoView({ block: 'start', behavior: reduceMotion ? 'auto' : 'smooth' });
            }
        }

        // Which card behind was tapped: 1 is right behind the front card.
        function placeAt(y) {
            var behind = Math.min(state.cards.length - 1, 3);
            var front = state.cards[state.index].getBoundingClientRect().bottom;
            var peek = (state.cards[(state.index + behind) % state.cards.length].getBoundingClientRect().bottom - front) / behind;
            return Math.max(1, Math.min(behind, Math.ceil((y - front) / peek) || 1));
        }

        state.root.classList.add('is-stacked');
        state.list.style.setProperty('--kr-behind', String(Math.min(state.cards.length - 1, 3)));
        state.list.style.setProperty('--kr-last', String(state.cards.length - 1));
        if (state.toggle) {
            state.toggle.hidden = false;
            state.toggle.addEventListener('click', function () { expand(!state.expanded); });
        } else {
            state.dotsBox.hidden = false;
        }
        state.dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () { go(i); });
        });

        // Cards behind are inert, so a tap on them lands on the list itself.
        state.list.addEventListener('click', function (event) {
            if (Date.now() - swipedAt < 400) {
                event.preventDefault();
                event.stopPropagation();
                return;
            }
            // The number stays selectable and the button keeps copying.
            if (state.expanded || event.target.closest(P + 'copy, ' + P + 'number, ' + P + 'qr')) return;
            if (state.toggle) expand(true);
            else go((state.index + (event.target === state.list ? placeAt(event.clientY) : 1)) % state.cards.length);
        }, true);

        state.list.addEventListener('pointerdown', function (event) {
            startX = event.pointerType === 'mouse' || !event.isPrimary || state.expanded ? null : event.clientX;
            startY = event.clientY;
        });
        state.list.addEventListener('pointercancel', function () { startX = null; });
        state.list.addEventListener('pointerup', function (event) {
            if (startX === null) return;
            var moveX = event.clientX - startX;
            startX = null;
            if (Math.abs(moveX) < 36 || Math.abs(moveX) < Math.abs(event.clientY - startY) * 1.2) return;
            swipedAt = Date.now();
            go((state.index + (moveX < 0 ? 1 : -1) + state.cards.length) % state.cards.length);
        });
        open(state, 0);
    }

    /* ---------- Slide ---------- */

    function syncDots(state) {
        var list = state.list;
        var max = list.scrollWidth - list.clientWidth;
        var middle = list.scrollLeft + list.clientWidth / 2;
        var current = 0;
        var best = Infinity;
        state.dotsBox.hidden = max < 2;
        state.cards.forEach(function (card, i) {
            var distance = Math.abs(card.offsetLeft - list.offsetLeft + card.offsetWidth / 2 - middle);
            if (distance < best - 1) {
                best = distance;
                current = i;
            }
        });
        if (list.scrollLeft < 4) current = 0;
        else if (list.scrollLeft > max - 4) current = state.cards.length - 1;
        state.dots.forEach(function (dot, i) {
            if (i === current) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
    }

    function bindSlide(state) {
        var queued = false;
        state.list.addEventListener('scroll', function () {
            if (queued) return;
            queued = true;
            window.requestAnimationFrame(function () {
                queued = false;
                syncDots(state);
            });
        }, { passive: true });
        state.dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                var card = state.cards[i];
                state.list.scrollTo({
                    left: card.offsetLeft - state.list.offsetLeft - (state.list.clientWidth - card.offsetWidth) / 2,
                    behavior: reduceMotion ? 'auto' : 'smooth'
                });
            });
        });
        syncDots(state);
    }

    /* ---------- Copy ---------- */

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

    function copied(state, button, ok) {
        var label = button.querySelector(P + 'copy-text');
        window.clearTimeout(button.__timer);
        state.status.classList.toggle('is-visible', !ok);
        state.status.textContent = state.root.getAttribute(ok ? 'data-label-copied' : 'data-label-failed') || '';
        if (ok) {
            if (!button.classList.contains('is-done')) button.__label = label.textContent;
            button.classList.add('is-done');
            label.textContent = state.root.getAttribute('data-label-copied') || button.__label;
        }
        button.__timer = window.setTimeout(function () {
            state.status.textContent = '';
            state.status.classList.remove('is-visible');
            if (!button.classList.contains('is-done')) return;
            button.classList.remove('is-done');
            label.textContent = button.__label;
        }, ok ? 1800 : 4000);
    }

    function copy(state, button) {
        var text = button.getAttribute('data-copy') || '';
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () {
                copied(state, button, true);
            }, function () {
                copied(state, button, legacyCopy(text));
            });
        } else {
            copied(state, button, legacyCopy(text));
        }
    }

    /* ---------- QRIS ---------- */

    function openQr(state, button) {
        var sheet = state.sheet;
        var url = button.getAttribute('data-qr');
        if (!sheet || !sheet.showModal) {
            window.open(url, '_blank', 'noopener');
            return;
        }
        sheet.querySelector(P + 'sheet-qr').src = url;
        sheet.querySelector(P + 'sheet-name').textContent = button.getAttribute('data-owner') || '';
        sheet.__qr = button;
        openSheet(sheet);
    }

    function saved(state, button) {
        var label = button.querySelector(P + 'copy-text');
        if (button.__label === undefined) button.__label = label.textContent;
        label.textContent = state.root.getAttribute('data-label-saved') || button.__label;
        window.clearTimeout(button.__timer);
        button.__timer = window.setTimeout(function () { label.textContent = button.__label; }, 1800);
    }

    // Most guests pay on the phone that shows the invitation, so they need the picture itself.
    function saveQr(state, button, source) {
        var url = source.getAttribute('data-qr');
        var name = 'qris-' + (source.getAttribute('data-owner') || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        var ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        if (button.disabled) return;
        button.disabled = true;
        window.fetch(url).then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.blob();
        }).then(function (blob) {
            var type = (blob.type.split('/')[1] || 'png').split('+')[0].replace('jpeg', 'jpg');
            var file = name.replace(/-$/, '') + '.' + type;
            // Downloads on iOS end up in Files; its share sheet can put the picture in Photos.
            if (ios && navigator.canShare && window.File) {
                var shared = { files: [new File([blob], file, { type: blob.type })] };
                if (navigator.canShare(shared)) return navigator.share(shared);
            }
            var link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = file;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(function () { URL.revokeObjectURL(link.href); }, 10000);
            saved(state, button);
        }).catch(function (error) {
            // Closing the share sheet is a choice. Anything else: show the picture, it can be held to save it.
            if (!error || error.name !== 'AbortError') window.open(url, '_blank', 'noopener');
        }).then(function () { button.disabled = false; });
    }

    function openSheet(sheet) {
        window.clearTimeout(sheet.__timer);
        sheet.classList.remove('is-closing');
        if (!sheet.open) sheet.showModal();
    }

    // The class plays the way out; the sheet itself closes when that is over (the longest one takes 240 ms).
    function closeSheet(sheet) {
        if (!sheet.open || sheet.classList.contains('is-closing')) return;
        if (!reduceMotion) sheet.classList.add('is-closing');
        sheet.__timer = window.setTimeout(function () {
            sheet.close();
            sheet.classList.remove('is-closing');
        }, reduceMotion ? 0 : 230);
    }

    function bindSheetClose(sheet) {
        // Escape and the back gesture on Android.
        sheet.addEventListener('cancel', function (event) {
            event.preventDefault();
            closeSheet(sheet);
        });
        sheet.addEventListener('click', function (event) {
            // The sheet has padding of its own, so only the backdrop lands outside its box.
            var box = sheet.getBoundingClientRect();
            var outside = event.target === sheet && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom);
            if (outside || event.target.closest(P + 'close')) closeSheet(sheet);
        });
    }

    function bindQr(state) {
        qa(state.list, P + 'card--qr').forEach(function (card) {
            var qr = card.querySelector('[data-qr]');
            if (!qr) return;
            card.addEventListener('click', function (event) {
                if (event.target.closest('button')) preselect(state, card);
            });
            qr.addEventListener('click', function () { openQr(state, qr); });
            card.querySelector(P + 'view').addEventListener('click', function () { openQr(state, qr); });
            card.querySelector(P + 'save').addEventListener('click', function () { saveQr(state, this, qr); });
        });
        if (!state.sheet) return;
        bindSheetClose(state.sheet);
        state.sheet.querySelector(P + 'sheet-save').addEventListener('click', function () { saveQr(state, this, state.sheet.__qr); });
    }

    /* ---------- Transfer confirmation ---------- */

    function guestName() {
        try { return (new URLSearchParams(window.location.search).get('to') || '').trim().slice(0, 80); } catch (e) { return ''; }
    }

    // A line whose answer was left empty is dropped, so the message never shows a bare label.
    function buildMessage(template, values) {
        return template.split(/\r?\n/).filter(function (line) {
            return !Object.keys(values).some(function (key) { return !values[key] && line.indexOf('[' + key + ']') !== -1; });
        }).join('\n').replace(/\[(nama|rekening|nominal|ucapan)\]/g, function (token, key) { return values[key]; }).trim();
    }

    function bindConfirm(state) {
        var box = state.root.querySelector('[data-confirm]');
        var sheet = state.root.querySelector(P + 'sheet--confirm');
        if (!box || !sheet) return;
        if (!sheet.showModal) {
            box.remove();
            sheet.remove();
            return;
        }

        var config = JSON.parse(box.getAttribute('data-confirm'));
        var form = sheet.querySelector('form');
        var fields = form.elements;
        var accounts = sheet.querySelector(P + 'accounts');

        sheet.setAttribute('aria-label', config.title);
        sheet.querySelector(P + 'sheet-name').textContent = config.title;
        qa(sheet, '[data-text]').forEach(function (node) {
            node.textContent = config.texts[node.getAttribute('data-text')];
            if (!node.textContent) node.remove();
        });
        ['nominal', 'ucapan'].forEach(function (name) {
            if (!config[name]) fields[name].closest(P + 'field').remove();
        });
        state.accounts = config.accounts.map(function (account, i) {
            var label = document.createElement('label');
            var radio = document.createElement('input');
            label.className = 'apeiron-kartu-rekening__account';
            radio.type = 'radio';
            radio.name = 'rekening';
            radio.value = [account[0], account[1]].filter(Boolean).join(' a.n. ');
            radio.checked = i === 0;
            label.appendChild(radio);
            if (account[2]) {
                var logo = document.createElement('img');
                logo.src = account[2];
                logo.alt = account[0];
                logo.loading = 'lazy';
                label.appendChild(logo);
            } else if (account[0]) {
                label.appendChild(document.createElement('b')).textContent = account[0];
            }
            if (account[1]) label.appendChild(document.createElement('span')).textContent = account[1];
            accounts.appendChild(label);
            return radio;
        });
        fields.nama.value = guestName();

        if (fields.nominal) {
            fields.nominal.addEventListener('input', function () {
                var digits = this.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 12);
                this.value = digits ? 'Rp ' + digits.replace(/\B(?=(\d{3})+$)/g, '.') : '';
            });
        }

        box.querySelector(P + 'confirm-button').addEventListener('click', function () { openSheet(sheet); });
        bindSheetClose(sheet);
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            fields.nama.value = fields.nama.value.trim();
            if (!form.reportValidity() || !config.phone) return;
            var chosen = state.accounts.filter(function (radio) { return radio.checked; })[0];
            var link = document.createElement('a');
            link.href = 'https://wa.me/' + config.phone + '?text=' + encodeURIComponent(buildMessage(config.message, {
                nama: fields.nama.value,
                rekening: chosen ? chosen.value : '',
                nominal: fields.nominal ? fields.nominal.value : '',
                ucapan: fields.ucapan ? fields.ucapan.value.trim() : ''
            }));
            link.target = '_blank';
            link.rel = 'noopener';
            document.body.appendChild(link);
            link.click();
            link.remove();
            closeSheet(sheet);
        });
    }

    // The account a guest just used is the one they are about to confirm.
    function preselect(state, element) {
        var radio = state.accounts && state.accounts[state.cards.indexOf(element.closest(P + 'card'))];
        if (radio) radio.checked = true;
    }

    /* ---------- Setup ---------- */

    function init(root) {
        if (!root || root.__apeironKartuRekening) return;
        var list = root.querySelector(P + 'cards');
        if (!list) return;

        var state = {
            root: root,
            list: list,
            layout: root.getAttribute('data-apeiron-kartu-rekening'),
            cards: qa(list, P + 'card'),
            dots: qa(root, P + 'dot'),
            dotsBox: root.querySelector(P + 'dots'),
            status: root.querySelector(P + 'status'),
            toggle: root.querySelector(P + 'toggle'),
            sheet: root.querySelector(P + 'sheet:not(' + P + 'sheet--confirm)'),
            expanded: false,
            index: 0
        };
        root.__apeironKartuRekening = state;

        qa(root, P + 'copy[data-copy]').forEach(function (button) {
            button.addEventListener('click', function () {
                preselect(state, button);
                copy(state, button);
            });
        });
        bindQr(state);
        bindConfirm(state);

        if (state.cards.length > 1 && state.layout !== 'list') {
            if (state.layout === 'stack') {
                bindStack(state);
                if (resizeObserver) resizeObserver.observe(state.cards[0]);
                else measure(state);
            } else {
                bindSlide(state);
                if (resizeObserver) resizeObserver.observe(list);
            }
        }

        if (root.getAttribute('data-shine') === 'yes' && shineObserver && !reduceMotion) shineObserver.observe(list);

        if (root.getAttribute('data-reveal') === 'yes' && revealObserver && !reduceMotion) {
            root.classList.add('is-waiting');
            revealObserver.observe(list);
        }
    }

    function initScope(scope) {
        var node = scope && scope[0] ? scope[0] : scope;
        if (!node || !node.querySelectorAll) return;
        if (node.matches && node.matches(ROOT)) init(node);
        qa(node, ROOT).forEach(init);
    }

    function registerElementorHook() {
        if (hookRegistered || !window.elementorFrontend || !window.elementorFrontend.hooks) return;
        hookRegistered = true;
        window.elementorFrontend.hooks.addAction('frontend/element_ready/apeiron-kartu-rekening.default', initScope);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initScope(document); }, { once: true });
    } else {
        initScope(document);
    }
    window.addEventListener('elementor/frontend/init', registerElementorHook);
    registerElementorHook();
}());
