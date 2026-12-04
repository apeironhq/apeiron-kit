// Paralaks 2.5D engine: one GSAP timeline per widget, scrubbed by a pinned ScrollTrigger.
// gsap.matchMedia() owns every tween/trigger/split so reduced-motion changes and Elementor re-renders revert cleanly.
// One shared native motion query avoids accumulating query listeners on editor rebuilds.
(function () {
    'use strict';

    var SELECTOR = Object.freeze({
        root: '[data-apeiron-depthscape]',
        widget: '.elementor-widget-apeiron-depthscape',
        stage: '.apeiron-depthscape__stage',
        camera: '.apeiron-depthscape__camera',
        screen: '.apeiron-depthscape__screen',
        inner: '.apeiron-depthscape__inner',
        idle: '.apeiron-depthscape__idle',
        split: '[data-ds-split]',
        hint: '.apeiron-depthscape__hint',
    });
    var BOOT_TIMEOUT = 2500;
    var WARM_TIME = 1500;
    var OPENING_DURATION = 3;
    var SNAP_INTENT = 0.1;
    var MEDIA = Object.freeze({
        reduce: '(prefers-reduced-motion: reduce)',
        motion: '(prefers-reduced-motion: no-preference)',
    });
    var states = new WeakMap();
    var liveRoots = [];
    var pluginsRegistered = false;
    var refreshListenerAdded = false;
    var resizeTimer = null;
    var resizeWidth = 0;
    var widthObserver = null;
    var motionQuery = null;
    var motionWatchBound = false;
    var detachObserver = null;

    function getGsap() {
        return window.gsap || null;
    }

    function hasScrollTrigger() {
        return typeof window.ScrollTrigger !== 'undefined';
    }

    function hasSplitText() {
        return typeof window.SplitText !== 'undefined';
    }

    function registerPlugins(gsap) {
        if (pluginsRegistered) {
            return;
        }

        var plugins = [];
        if (hasScrollTrigger()) {
            plugins.push(window.ScrollTrigger);
        }
        if (hasSplitText()) {
            plugins.push(window.SplitText);
        }
        if (plugins.length) {
            gsap.registerPlugin.apply(gsap, plugins);
        }

        pluginsRegistered = true;
    }

    function isEditMode() {
        return !!(window.elementorFrontend
            && typeof window.elementorFrontend.isEditMode === 'function'
            && window.elementorFrontend.isEditMode());
    }

    function toNumber(value, fallback) {
        var number = parseFloat(value);
        return Number.isFinite(number) ? number : fallback;
    }

    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }

    function parseConfig(root) {
        try {
            var config = JSON.parse(root.getAttribute('data-apeiron-depthscape') || '');
            return config && typeof config === 'object' ? config : null;
        } catch (error) {
            return null;
        }
    }

    // Layer state: x/y are % of the stage so motion scales with the screen, opacity uses autoAlpha.
    function layerVars(props, size, useBlur, liveSize) {
        var vars = {};

        if (Object.prototype.hasOwnProperty.call(props, 'x')) {
            var x = toNumber(props.x, 0) / 100;
            vars.x = liveSize ? function () { return x * size.width; } : x * size.width;
        }
        if (Object.prototype.hasOwnProperty.call(props, 'y')) {
            var y = toNumber(props.y, 0) / 100;
            vars.y = liveSize ? function () { return y * size.height; } : y * size.height;
        }
        if (Object.prototype.hasOwnProperty.call(props, 'scale')) {
            vars.scale = toNumber(props.scale, 1);
        }
        if (Object.prototype.hasOwnProperty.call(props, 'rotate')) {
            vars.rotation = toNumber(props.rotate, 0);
        }
        if (Object.prototype.hasOwnProperty.call(props, 'opacity')) {
            vars.autoAlpha = clamp(toNumber(props.opacity, 1), 0, 1);
        }
        if (useBlur && Object.prototype.hasOwnProperty.call(props, 'blur')) {
            vars.filter = 'blur(' + Math.max(toNumber(props.blur, 0), 0) + 'px)';
        }

        return vars;
    }

    // Reduced motion keeps fades only: no travel, zoom, or spin.
    function calmProps(props) {
        var calm = {};
        if (Object.prototype.hasOwnProperty.call(props, 'opacity')) {
            calm.opacity = props.opacity;
        }
        return calm;
    }

    function cameraState(camera) {
        return {
            x: toNumber(camera && camera.x, 0),
            y: toNumber(camera && camera.y, 0),
            z: toNumber(camera && camera.z, 0),
            rx: toNumber(camera && camera.rx, 0),
            ry: toNumber(camera && camera.ry, 0),
            rz: toNumber(camera && camera.rz, 0),
        };
    }

    // Perspective is projected here and applied as plain 2D scale/translate. Browsers rasterise 2D
    // scale at display resolution, whereas a CSS perspective camera magnifies a low-res bitmap.
    // layer: { depth, ax, ay } where ax/ay is the anchor offset from the stage centre at camera rest.
    // Returns null when the layer has passed behind the camera.
    function projectLayer(layer, camera, size, perspective, compensate) {
        var depth = toNumber(layer.depth, 0);
        var rest = perspective / Math.max(perspective - depth, 1);
        var distance = perspective - (depth + camera.z);
        if (distance < 1) {
            return null;
        }

        var magnify = perspective / distance;
        var turnY = camera.ry * Math.PI / 180;
        var turnX = camera.rx * Math.PI / 180;
        // Panning moves the world opposite to where the viewer looks; turning orbits the subject plane
        // (depth 0), so each plane shifts in proportion to its depth.
        var worldX = (compensate ? layer.ax / rest : layer.ax) - camera.x / 100 * size.width + depth * Math.sin(turnY);
        var worldY = (compensate ? layer.ay / rest : layer.ay) - camera.y / 100 * size.height - depth * Math.sin(turnX);
        var screenX = worldX * magnify;
        var screenY = worldY * magnify;

        if (camera.rz) {
            var roll = camera.rz * Math.PI / 180;
            var rolledX = screenX * Math.cos(roll) - screenY * Math.sin(roll);
            screenY = screenX * Math.sin(roll) + screenY * Math.cos(roll);
            screenX = rolledX;
        }

        return {
            x: screenX - layer.ax,
            y: screenY - layer.ay,
            scale: compensate ? magnify / rest : magnify,
            rotation: camera.rz,
        };
    }

    function mergeCamera(current, next) {
        var merged = {};
        var key;

        for (key in current) {
            if (Object.prototype.hasOwnProperty.call(current, key)) {
                merged[key] = current[key];
            }
        }
        for (key in next) {
            if (Object.prototype.hasOwnProperty.call(next, key)) {
                merged[key] = next[key];
            }
        }

        return merged;
    }

    // Idle loops oscillate symmetrically around the rest pose so they never drift away over time.
    function idleRange(idle) {
        var amount = Math.max(toNumber(idle && idle.amount, 10), 0);
        var half = amount / 2;

        switch (idle && idle.type) {
            case 'float':
                return { from: { y: half }, to: { y: -half } };
            case 'sway':
                return { from: { rotation: -half }, to: { rotation: half } };
            case 'breathe':
                return { from: { scale: 1 }, to: { scale: 1 + amount / 100 } };
            case 'drift':
                return { from: { x: -half }, to: { x: half } };
            default:
                return null;
        }
    }

    // Explicit end values keep filter/percent interpolation exact when the timeline is scrubbed backwards.
    function revealVars(style, reduce) {
        if (reduce || style === 'fade') {
            return { from: { autoAlpha: 0, y: reduce ? 0 : 14 }, to: { autoAlpha: 1, y: 0 } };
        }
        if (style === 'blur') {
            return {
                from: { autoAlpha: 0, y: 8, filter: 'blur(10px)' },
                to: { autoAlpha: 1, y: 0, filter: 'blur(0px)' },
            };
        }

        return { from: { autoAlpha: 0, yPercent: 115 }, to: { autoAlpha: 1, yPercent: 0 } };
    }

    // Snap with intent: a short push (beyond SNAP_INTENT of a scene) commits to the next scene in that
    // direction, a smaller nudge settles back. Resting exactly on a scene never moves, so snaps cannot chain.
    function pickSnap(points, value, direction) {
        var lower = points[0];
        var upper = points[points.length - 1];

        for (var i = 0; i < points.length; i++) {
            if (Math.abs(points[i] - value) < 0.0005) {
                return points[i];
            }
            if (points[i] <= value) {
                lower = points[i];
            }
            if (points[i] >= value) {
                upper = points[i];
                break;
            }
        }

        var span = upper - lower;
        if (span <= 0) {
            return lower;
        }

        var travelled = (value - lower) / span;
        if (direction < 0) {
            return travelled < 1 - SNAP_INTENT ? lower : upper;
        }

        return travelled > SNAP_INTENT ? upper : lower;
    }

    function sceneDuration(scene) {
        return Math.max(toNumber(scene && scene.length, 100), 1) / 100;
    }

    function collectFlags(config) {
        var flags = { blur: {}, reveal: {} };

        (config.keyframes || []).forEach(function (keyframe) {
            var props = keyframe.props || {};
            if (Object.prototype.hasOwnProperty.call(props, 'blur')) {
                flags.blur[keyframe.layer] = true;
            }
            if (keyframe.reveal) {
                flags.reveal[keyframe.layer] = true;
            }
        });

        return flags;
    }

    function splitLayer(layer, type, style, reduce) {
        var targets = layer.querySelectorAll(SELECTOR.split);
        if (layer.classList.contains('is-type-container')) {
            if (isEditMode() && layer.classList.contains('is-editing-content')) {
                return null;
            }
            targets = Array.from(layer.querySelectorAll('.apeiron-depthscape__content .elementor-heading-title, .apeiron-depthscape__content .elementor-widget-text-editor p')).filter(function (target) {
                return target.closest('[data-ds-layer]') === layer;
            });
        }
        if (!targets.length || !hasSplitText() || type === 'none') {
            return null;
        }

        var options = {
            type: type === 'chars' ? 'words,chars' : type,
            linesClass: 'ds-split-line',
            wordsClass: 'ds-split-word',
            charsClass: 'ds-split-char',
        };
        if (style === 'rise' && !reduce) {
            options.mask = type;
        }

        var split = window.SplitText.create(targets, options);

        return split[type] && split[type].length ? split[type] : null;
    }

    function measure(stage) {
        return {
            width: stage.clientWidth || window.innerWidth,
            height: stage.clientHeight || window.innerHeight,
        };
    }

    function idleTransform(vars) {
        return 'translate(' + toNumber(vars.x, 0).toFixed(2) + 'px,' + toNumber(vars.y, 0).toFixed(2) + 'px) rotate('
            + toNumber(vars.rotation, 0).toFixed(3) + 'deg) scale(' + toNumber(vars.scale, 1).toFixed(4) + ')';
    }

    // Camera breath keeps script running every frame, and then Chrome also re-evaluates each running CSS or Web
    // Animation on the main thread: 18 particles alone added 2.7 ms to every frame on a phone. A running animation
    // also ties the layer to the compositor's own rescaling, so a mist layer that zooms re-rasterised over and over.
    // Loops then join the scripted frame instead; a page without breath keeps them on the compositor, at no cost.
    function drivesLoops(ctx) {
        return !isEditMode() && !ctx.reduce && toNumber(ctx.config.breath, 0) > 0;
    }

    function idleVars(vars) {
        return { x: toNumber(vars.x, 0), y: toNumber(vars.y, 0), rotation: toNumber(vars.rotation, 0), scale: toNumber(vars.scale, 1) };
    }

    // Idle loops use the Web Animations API with concrete transforms, so the compositor runs them:
    // a resting page costs no JavaScript and no style recalculation per frame.
    function startIdleLoop(ctx, el, range, halfCycle) {
        if (drivesLoops(ctx)) {
            el.classList.add('is-driven');
            ctx.idleTweens.push(ctx.gsap.fromTo(el, idleVars(range.from), Object.assign(idleVars(range.to), {
                duration: halfCycle,
                ease: 'sine.inOut',
                repeat: -1,
                yoyo: true,
                paused: true,
                force3D: false,
            })).progress(Math.random()));
            return null;
        }

        if (typeof el.animate !== 'function') {
            return;
        }

        var duration = halfCycle * 1000;
        var animation = el.animate(
            [{ transform: idleTransform(range.from) }, { transform: idleTransform(range.to) }],
            {
                duration: duration,
                // Negative delay desynchronises loops so several flowers never sway in lockstep.
                delay: -Math.random() * duration * 2,
                direction: 'alternate',
                iterations: Infinity,
                easing: 'ease-in-out',
            }
        );
        ctx.idleLoops.push(animation);
        return animation;
    }

    function stopIdleLoops(ctx) {
        ctx.idleLoops.forEach(function (animation) {
            animation.cancel();
        });
        ctx.idleLoops = [];
    }

    // Ambient videos follow layer fades, camera visibility and viewport intersection.
    function syncVideos(ctx, retry) {
        ctx.videos.forEach(function (record) {
            if (record.disposed) { return; }
            var visible = ctx.active && !ctx.reduce && ctx.root.isConnected && record.inView
                && document.visibilityState !== 'hidden' && record.layer.style.visibility !== 'hidden'
                && record.inner.style.visibility !== 'hidden' && toNumber(record.inner.style.opacity, 1) > 0.01;
            if (!visible) {
                record.wanted = false;
                if (!record.el.paused || record.pending) { record.el.pause(); }
                return;
            }
            if (record.wanted && !(retry && record.blocked)) { return; }
            record.wanted = true;
            if (record.pending || !record.el.paused || (record.blocked && !retry)) { return; }

            var failed = function (error) {
                record.pending = false;
                record.blocked = !!error && error.name === 'NotAllowedError';
                if (!record.disposed && error && !record.blocked && error.name !== 'AbortError') {
                    console.warn('ApeironKit Paralaks 2.5D: video could not be played.', error);
                }
            };
            record.pending = true;
            try {
                var playback = record.el.play();
                if (playback && typeof playback.then === 'function') {
                    playback.then(function () {
                        record.pending = false;
                        record.blocked = false;
                    }, failed);
                } else {
                    record.pending = false;
                    record.blocked = false;
                }
            } catch (error) {
                failed(error);
            }
        });
    }

    function setupVideos(ctx) {
        if (!ctx.videos.length) { return function () {}; }
        var update = function () { syncVideos(ctx); };
        var retry = function () { syncVideos(ctx, true); };
        var observer = typeof window.IntersectionObserver === 'function' ? new window.IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var record = ctx.videos.find(function (item) { return item.el === entry.target; });
                if (record) { record.inView = entry.isIntersecting; }
            });
            update();
        }) : null;
        if (observer) {
            ctx.videos.forEach(function (record) { observer.observe(record.el); });
        }
        document.addEventListener('visibilitychange', update);
        document.addEventListener('apeiron:cover:opening', retry);
        ctx.root.addEventListener('pointerup', retry);
        update();

        return function () {
            if (observer) { observer.disconnect(); }
            document.removeEventListener('visibilitychange', update);
            document.removeEventListener('apeiron:cover:opening', retry);
            ctx.root.removeEventListener('pointerup', retry);
            ctx.videos.forEach(function (record) {
                record.disposed = true;
                record.wanted = false;
                record.el.pause();
            });
        };
    }

    function setActive(ctx, active) {
        ctx.active = active;
        ctx.root.classList.toggle('is-idle-paused', !active);
        ctx.idleLoops.forEach(function (animation) {
            if (active) {
                animation.play();
            } else {
                animation.pause();
            }
        });
        ctx.idleTweens.forEach(function (tween) {
            if (active) {
                tween.play();
            } else {
                tween.pause();
            }
        });
        if (ctx.videos.length) { syncVideos(ctx); }
    }

    // Anchor = the point the editor positions (left/top); full-cover layers anchor at their centre.
    function measureWorld(ctx) {
        ctx.world.forEach(function (item) {
            var el = item.el;
            var cover = el.classList.contains('is-fit-cover');
            item.ax = el.offsetLeft + (cover ? el.offsetWidth / 2 : 0) - ctx.size.width / 2;
            item.ay = el.offsetTop + (cover ? el.offsetHeight / 2 : 0) - ctx.size.height / 2;
        });
    }

    // Chrome draws a GPU layer that holds only an image straight from its file ("directly composited image"). When the
    // file has fewer pixels than the layer shows, a rounding check on that path fails whenever the camera rescales the
    // layer, so phones re-rasterised the whole image every frame (the glide stutter). Such images get a no-op clip in
    // CSS that keeps them on the normal path, rasterised once; sharper files keep the direct path, crisper when zoomed.
    function markUpscaledImages(ctx) {
        var ratio = window.devicePixelRatio || 1;
        Array.prototype.forEach.call(ctx.root.querySelectorAll('.apeiron-depthscape__img'), function (img) {
            if (!img.complete || !img.naturalWidth) {
                img.addEventListener('load', function () { markUpscaledImages(ctx); }, { once: true });
                return;
            }
            var width = sourceWidth(img);
            var scaleX = img.offsetWidth * ratio / width;
            var scaleY = img.offsetHeight * ratio / (width * img.naturalHeight / img.naturalWidth);
            var cover = window.getComputedStyle(img).objectFit === 'cover';
            img.classList.toggle('is-upscaled', (cover ? Math.max(scaleX, scaleY) : Math.min(scaleX, scaleY)) > 1);
        });
    }

    // Pixel width of the file the browser picked from srcset (naturalWidth is divided by the srcset density).
    function sourceWidth(img) {
        var width = img.naturalWidth;
        (img.getAttribute('srcset') || '').split(',').forEach(function (candidate) {
            var parts = candidate.trim().split(/\s+/);
            var descriptor = parts[1] || '';
            var url = '';
            try {
                url = new window.URL(parts[0], img.baseURI).href;
            } catch (error) {
                return;
            }
            if (url !== img.currentSrc) {
                return;
            }
            if (/^\d+w$/.test(descriptor)) {
                width = parseInt(descriptor, 10);
            } else if (/^[\d.]+x$/.test(descriptor)) {
                width = img.naturalWidth * parseFloat(descriptor);
            }
        });
        return width;
    }

    // How strongly a plane reacts to scroll wind: far planes barely move, near foreground bends most.
    function windFactor(depth) {
        return clamp(0.35 + (toNumber(depth, 0) + 700) / 1100, 0.15, 1.4);
    }

    // Damped spring toward the target; overshoot is what makes foliage feel springy after a flick.
    function springStep(spring, target, delta) {
        var step = Math.min(Math.max(delta, 0), 4);
        spring.velocity += (target - spring.value) * 0.09 * step;
        spring.velocity *= Math.pow(0.84, step);
        spring.value += spring.velocity * step;

        if (Math.abs(spring.value) < 0.0005 && Math.abs(spring.velocity) < 0.0005 && target === 0) {
            spring.value = 0;
            spring.velocity = 0;
        }

        return spring.value;
    }

    function renderWorld(ctx) {
        // A compositor glide (see setupGlide) owns the layers until it hands them back.
        if (ctx.glideHold) {
            return;
        }
        var view = ctx.view;
        var breath = ctx.breath;
        var camera = {
            x: view.x + breath.x,
            y: view.y + breath.y,
            z: view.z + breath.z,
            rx: view.rx + ctx.tilt.rx,
            ry: view.ry + ctx.tilt.ry,
            rz: view.rz + breath.rz,
        };
        var gust = ctx.wind.value;
        // A layer whose content the timeline has faded out (autoAlpha leaves visibility: hidden) draws nothing, so its
        // transform is not rewritten: on phones every rewritten layer costs style recalc and a compositor commit each
        // glide frame, and most layers of a scene are hidden. Warming draws hidden layers, so they keep their place then.
        var warming = ctx.sampling || (!!ctx.root && ctx.root.classList.contains('is-warming'));
        var hiddenMask = '';
        ctx.world.forEach(function (item) {
            item.faded = !warming && !!item.inner && item.inner.style.visibility === 'hidden';
            hiddenMask += item.faded ? '1' : '0';
        });
        // Nothing moved since the last frame: skip projection and DOM writes entirely.
        var signature = [camera.x, camera.y, camera.z, camera.rx, camera.ry, camera.rz, gust].map(function (value) {
            return value.toFixed(4);
        }).join('|') + '|' + hiddenMask;
        if (signature === ctx.lastSignature) {
            return;
        }
        ctx.lastSignature = signature;

        ctx.world.forEach(function (item) {
            if (item.faded) {
                return;
            }
            var projected = projectLayer(item, camera, ctx.size, ctx.perspective, ctx.compensate);
            var bend = item.wind ? gust * ctx.windStrength * windFactor(item.depth) : 0;
            var drift = item.gust ? gust * 46 * windFactor(item.depth) : 0;
            // A particle's own float (see drivesLoops), scaled with its depth like the nested loop it replaces.
            var loop = item.loop;
            var now = loop ? ctx.gsap.ticker.time : 0;
            var sway = loop && projected ? 0.5 - 0.5 * Math.cos(now * loop.pace + loop.phase) : 0;
            var floatX = loop && projected ? loop.x * sway * projected.scale : 0;
            var floatY = loop && projected ? loop.y * sway * projected.scale : 0;
            var spin = loop ? loop.rotation * sway : 0;
            // A 2D translate (not translate3d) like the reference demo: a 3D layer is rasterised once and then
            // only GPU-scaled, so a slow camera zoom made phones re-raster it in steps and the image shimmered.
            var transform = projected
                ? 'translate(' + (projected.x + drift + floatX).toFixed(2) + 'px,' + (projected.y + floatY).toFixed(2) + 'px) translate(var(--ds-tx),var(--ds-ty)) rotate(' + (projected.rotation + spin).toFixed(3) + 'deg) scale(' + projected.scale.toFixed(4) + ')' + (bend ? ' skewX(' + bend.toFixed(3) + 'deg)' : '')
                : item.transform;
            var visibility = projected ? '' : 'hidden';

            if (transform !== item.transform) {
                item.el.style.transform = transform;
                item.transform = transform;
            }
            if (visibility !== item.visibility) {
                item.el.style.visibility = visibility;
                item.visibility = visibility;
            }
            if (loop && loop.blink) {
                var glow = (0.625 - 0.375 * Math.cos(now * loop.blink + loop.shine)).toFixed(2);
                if (glow !== item.glow) {
                    item.el.style.opacity = glow;
                    item.glow = glow;
                }
            }
        });
    }

    function prepareLayers(ctx, reduce) {
        var gsap = ctx.gsap;
        var config = ctx.config;
        var flags = collectFlags(config);
        var layers = Array.prototype.slice.call(ctx.camera.children)
            .concat(ctx.screen ? Array.prototype.slice.call(ctx.screen.children) : []);

        layers.forEach(function (layer) {
            var index = parseInt(layer.getAttribute('data-ds-index'), 10);
            var layerConfig = (config.layers || [])[index];
            var inner = layer.querySelector(SELECTOR.inner);
            if (!layerConfig || !inner) {
                return;
            }

            var key = layerConfig.key;
            var start = layerConfig.start || {};
            var record = {
                inner: inner,
                config: layerConfig,
                useBlur: toNumber(start.blur, 0) > 0 || !!flags.blur[key],
                units: null,
            };

            gsap.set(inner, layerVars(reduce ? calmProps(start) : start, ctx.size, record.useBlur && !reduce));

            var video = layerConfig.type === 'video' ? layer.querySelector('.apeiron-depthscape__video') : null;
            if (video) {
                video.muted = true;
                ctx.videos.push({
                    el: video, layer: layer, inner: inner, pending: false, blocked: false,
                    wanted: false, disposed: false, inView: typeof window.IntersectionObserver !== 'function',
                });
            }

            if (flags.reveal[key]) {
                if (isEditMode()) {
                    record.splitContext = gsap.context(function () {
                        record.units = splitLayer(layer, layerConfig.split, layerConfig.reveal, reduce);
                    }, layer);
                } else {
                    record.units = splitLayer(layer, layerConfig.split, layerConfig.reveal, reduce);
                }
            }

            if (layerConfig.type === 'container' && flags.reveal[key] && layerConfig.split !== 'none' && hasSplitText()) {
                var content = layer.querySelector('[data-ds-content-id]');
                if (content) { ctx.state.revealContents.add(content.getAttribute('data-ds-content-id')); }
            }

            var range = !reduce && config.idle ? idleRange(layerConfig.idle) : null;
            var idle = layer.querySelector(SELECTOR.idle);
            if (range && idle) {
                record.idleLoop = startIdleLoop(ctx, idle, range, Math.max(toNumber(layerConfig.idle.speed, 6), 0.5) / 2);
            }

            if (!ctx.layersByKey[key]) {
                ctx.layersByKey[key] = [];
            }
            ctx.layersByKey[key].push(record);

            if (layer.parentNode === ctx.camera) {
                ctx.world.push({ el: layer, inner: inner, depth: toNumber(layerConfig.z, 0), wind: !!layerConfig.wind && !reduce, gust: false, ax: 0, ay: 0, transform: '', visibility: '' });
            }
        });

        measureWorld(ctx);
    }

    function buildTimeline(ctx, reduce, existingTimeline) {
        var gsap = ctx.gsap;
        var config = ctx.config;
        var scenes = config.scenes || [];
        var keyframes = config.keyframes || [];
        // force3D: false keeps layer transforms 2D like the projected world layers. GSAP's default switches a
        // layer to translate3d while a tween runs and back to 2D when it ends; on phones each switch repaints the
        // layer, which showed as a flicker every time a scene finished gliding.
        var timeline = existingTimeline || gsap.timeline({ paused: true, defaults: { ease: 'none', force3D: false } });
        if (existingTimeline) { timeline.clear(); }
        var camera = mergeCamera({}, config.camera || {});
        var time = 0;
        var liveSize = isEditMode();

        timeline.addLabel('s0', 0);

        scenes.forEach(function (scene, index) {
            var duration = sceneDuration(scene);
            var target = mergeCamera(camera, scene.camera || {});

            if (!reduce) {
                timeline.to(ctx.view, Object.assign(cameraState(target), {
                    duration: duration,
                    ease: scene.ease || 'power2.inOut',
                }), time);
            }
            camera = target;

            keyframes.forEach(function (keyframe) {
                var records = ctx.layersByKey[keyframe.layer];
                if (keyframe.scene !== index + 1 || !records) {
                    return;
                }

                var position = time + duration * toNumber(keyframe.at, 0);
                var length = Math.max(duration * toNumber(keyframe.duration, 1), 0.001);
                var props = reduce ? calmProps(keyframe.props || {}) : (keyframe.props || {});

                records.forEach(function (record) {
                    var vars = layerVars(props, ctx.size, record.useBlur && !reduce, liveSize);
                    if (Object.keys(vars).length) {
                        timeline.to(record.inner, Object.assign(vars, {
                            duration: length,
                            ease: keyframe.ease || 'power2.inOut',
                        }), position);
                    }

                    if (keyframe.reveal && record.units) {
                        var each = length * 0.55;
                        var reveal = revealVars(record.config.reveal, reduce);
                        timeline.fromTo(record.units, reveal.from, Object.assign(reveal.to, {
                            duration: each,
                            ease: reduce ? 'none' : 'power3.out',
                            stagger: { amount: Math.max(length - each, 0) },
                        }), position);
                    }
                });
            });

            time += duration;
            timeline.addLabel('s' + (index + 1), time);
        });

        if (ctx.hint && scenes.length) {
            if (config.hintMode === 'after_first' && scenes.length > 1) {
                // Like an invitation's "swipe up": hidden on the cover, shown from scene 1 until the last scene.
                var first = sceneDuration(scenes[0]);
                var last = sceneDuration(scenes[scenes.length - 1]);
                gsap.set(ctx.hint, { autoAlpha: 0 });
                timeline.to(ctx.hint, { autoAlpha: 1, duration: first * 0.3 }, first * 0.65);
                timeline.to(ctx.hint, { autoAlpha: 0, duration: last * 0.3 }, time - last);
            } else {
                timeline.to(ctx.hint, {
                    autoAlpha: 0,
                    y: -12,
                    duration: Math.min(sceneDuration(scenes[0]) * 0.25, 0.3),
                }, 0);
            }
        }

        // Keep the timeline exactly as long as the scroll distance so labels line up with snaps.
        if (timeline.duration() < time) {
            timeline.set({}, {}, time);
        }

        return { timeline: timeline, total: time };
    }

    function setupScroll(ctx, built, reduce, editorProgress) {
        var config = ctx.config;
        var ScrollTrigger = window.ScrollTrigger;
        var editorScene = isEditMode() ? toNumber(config.editorScene, -1) : -1;
        var triggers = [];
        var releaseRoot = null;

        if (editorScene >= 0 || !hasScrollTrigger() || built.total <= 0) {
            var label = 's' + Math.min(Math.max(editorScene, 0), (config.scenes || []).length);
            built.timeline.seek(Object.prototype.hasOwnProperty.call(built.timeline.labels, label) ? label : 0);
            setActive(ctx, true);
            return function () { ctx.state.scroll = null; };
        }

        var snapPoints = Object.keys(built.timeline.labels).map(function (name) {
            return built.timeline.labels[name] / built.total;
        }).sort(function (a, b) {
            return a - b;
        });

        var scroller = config.lockBar && !isEditMode() ? lockPageScroll(ctx.root) : window;
        // Only a locked page passes scroller/pinType: ScrollTrigger reads the mere presence of "pinType", and an
        // undefined value would switch window pins from fixed to transform pinning (the stage then lags and lifts).
        var onScroller = function (vars) {
            if (scroller !== window) {
                vars.scroller = scroller;
                if (vars.pin) { vars.pinType = 'fixed'; }
            }
            return vars;
        };
        // Swipes on a fixed element chain to the (locked) document, not to the scroll box, so the pinned stage
        // lets touches through to the scroller beneath it; links and buttons stay clickable (see CSS).
        var stopSwipeRelay = null;
        if (scroller !== window) {
            ctx.root.classList.add('is-scroll-locked');
            stopSwipeRelay = relayStageSwipes(ctx, scroller);
        }

        var distance = function () {
            var height = window.innerHeight;
            if (!isEditMode() && ScrollTrigger.isTouch === 1) {
                // Browser chrome changes height while scrolling; only a width change resets the mobile reference.
                var frame = document.documentElement;
                var width = frame && frame.clientWidth || window.innerWidth;
                height = frame && frame.clientHeight || height;
                var viewport = ctx.state.scrollViewport;
                if (!viewport || viewport.width !== width) {
                    viewport = ctx.state.scrollViewport = { width: width, height: height };
                }
                height = viewport.height;
            }
            return Math.round(built.total * height);
        };
        var stayFixed = !!config.stayFixed;

        if (stayFixed) {
            // Backdrop mode: the stage stays fixed until the end of the page while the content after the
            // widget scrolls over it. The scene scroll distance is reserved with padding instead of a pin spacer.
            var sizeRoot = function () {
                ctx.root.style.paddingBottom = distance() + 'px';
            };
            sizeRoot();
            ctx.root.classList.add('is-stay-fixed');
            ScrollTrigger.addEventListener('refreshInit', sizeRoot);
            // The pin ends at the page's height at the last refresh, so content that loads later (comments, lazy
            // pictures) left the backdrop scrolling away over the last page. A height change re-measures the end.
            var pageHeight = function () {
                return scroller === window ? document.documentElement.scrollHeight : scroller.scrollHeight;
            };
            var lastHeight = pageHeight();
            var heightTimer = null;
            var heightObserver = window.ResizeObserver ? new window.ResizeObserver(function () {
                var height = pageHeight();
                if (Math.abs(height - lastHeight) < 1) {
                    return;
                }
                lastHeight = height;
                clearTimeout(heightTimer);
                heightTimer = setTimeout(function () { ScrollTrigger.refresh(); }, 250);
            }) : null;
            if (heightObserver) {
                Array.prototype.forEach.call((scroller === window ? document.body : scroller).children, function (child) {
                    heightObserver.observe(child);
                });
            }
            releaseRoot = function () {
                clearTimeout(heightTimer);
                if (heightObserver) { heightObserver.disconnect(); }
                ScrollTrigger.removeEventListener('refreshInit', sizeRoot);
                ctx.root.style.paddingBottom = '';
                ctx.root.classList.remove('is-backdrop', 'is-stay-fixed');
            };

            triggers.push(ScrollTrigger.create(onScroller({
                trigger: ctx.root,
                start: 'top top',
                end: 'max',
                pin: ctx.stage,
                pinSpacing: false,
                anticipatePin: 1,
            })));
        }

        var glide = config.motion === 'glide' && !reduce;
        var trigger = ScrollTrigger.create(onScroller({
            trigger: ctx.root,
            start: 'top top',
            end: function () {
                return '+=' + distance();
            },
            pin: stayFixed ? false : ctx.stage,
            pinSpacing: !stayFixed,
            anticipatePin: stayFixed ? 0 : 1,
            // Once the last scene is done the stage drops behind the following content.
            onLeave: function () {
                ctx.root.classList.toggle('is-backdrop', stayFixed);
            },
            onEnterBack: function () {
                ctx.root.classList.remove('is-backdrop');
                // A refresh in backdrop mode can copy its negative stacking into the pin spacer.
                var spacer = ctx.stage.parentNode;
                if (stayFixed && spacer && spacer.classList.contains('pin-spacer') && spacer.style.zIndex === '-1') {
                    spacer.style.zIndex = '';
                }
            },
            // Glide drives the timeline itself (see setupGlide); scrub mode hands it to ScrollTrigger.
            scrub: glide ? false : (reduce || toNumber(config.scrub, 0) <= 0 ? true : toNumber(config.scrub, 1)),
            animation: glide ? null : built.timeline,
            // ScrollTrigger hands snapTo a velocity-projected value; a fast flick would then skip whole
            // scenes. Snapping from the real progress keeps the story one scene per gesture.
            snap: config.snap && !glide ? {
                snapTo: function (value, self) {
                    if (ctx.state.opening) { return self.progress; }
                    return pickSnap(snapPoints, self.progress, self.direction);
                },
                duration: { min: 0.35, max: 1.1 },
                delay: 0.1,
                ease: config.snapEase || 'power2.inOut',
            } : false,
        }));

        ctx.state.scroll = { trigger: trigger, points: snapPoints, glide: glide, scroller: scroller };
        triggers.push(trigger);
        var stopGlide = glide ? setupGlide(ctx, built, trigger, snapPoints, distance, triggers, editorProgress) : null;

        // Idle loops and tilt only run while the stage is on screen (to the end of the page as a backdrop).
        triggers.push(ScrollTrigger.create(onScroller({
            trigger: ctx.root,
            start: 'top bottom',
            end: stayFixed ? 'max' : 'bottom top',
            onToggle: function (self) {
                setActive(ctx, self.isActive);
            },
        })));
        return function () {
            if (stopGlide) { stopGlide(); }
            if (releaseRoot) { releaseRoot(); }
            triggers.forEach(function (item) { item.kill(true, true); });
            if (scroller !== window) {
                if (stopSwipeRelay) { stopSwipeRelay(); }
                ctx.root.classList.remove('is-scroll-locked');
                unlockPageScroll(scroller);
            }
            ctx.state.scroll = null;
        };
    }

    // "Kunci Bilah Browser": mobile Chrome/Safari only collapse their address bar when the document itself
    // scrolls. Like an app shell, the page's Elementor document becomes a fixed, full-screen scroll box, so the
    // bar stays and the viewport height never changes. <body> cannot be used: ScrollTrigger treats it as the window.
    function lockPageScroll(root) {
        var scroller = root;
        var parent = root.parentElement && root.parentElement.closest('[data-elementor-type]');
        while (parent) {
            scroller = parent;
            parent = parent.parentElement && parent.parentElement.closest('[data-elementor-type]');
        }
        if (scroller === root) {
            return window;
        }

        var count = Number(scroller.getAttribute('data-ds-scroll-lock') || 0);
        if (count === 0) {
            var top = window.scrollY;
            document.documentElement.classList.add('apeiron-depthscape-lock');
            scroller.classList.add('apeiron-depthscape-scroller');
            scroller.scrollTop = top;
        }
        scroller.setAttribute('data-ds-scroll-lock', String(count + 1));
        return scroller;
    }

    function unlockPageScroll(scroller) {
        var count = Number(scroller.getAttribute('data-ds-scroll-lock') || 0) - 1;
        if (count > 0) {
            scroller.setAttribute('data-ds-scroll-lock', String(count));
            return;
        }
        var top = scroller.scrollTop;
        scroller.removeAttribute('data-ds-scroll-lock');
        scroller.classList.remove('apeiron-depthscape-scroller');
        document.documentElement.classList.remove('apeiron-depthscape-lock');
        window.scrollTo(0, top);
    }

    // On a locked page a swipe that starts on a link, button or sideways card row in the pinned stage still chains
    // to the locked document, so it moved nothing: going back and forth over such scenes felt stuck. Everything else
    // in the stage ignores touches (CSS), so any touch target in it is one of those. Vertical swipes are passed to
    // the scroll box as one scene forward or back. Taps, sideways swipes (carousels) and swipes inside an element
    // that scrolls by itself stay native.
    function relayStageSwipes(ctx, scroller) {
        var stage = ctx.stage;
        var start = null;
        var last = null;

        var canScrollY = function (el) {
            for (; el && el !== stage; el = el.parentElement) {
                var overflow = window.getComputedStyle(el).overflowY;
                if ((overflow === 'auto' || overflow === 'scroll') && el.scrollHeight > el.clientHeight + 1) {
                    return true;
                }
            }
            return false;
        };
        var onStart = function (event) {
            var target = event.target && event.target.nodeType === 1 ? event.target : null;
            var touch = event.touches.length === 1 ? event.touches[0] : null;
            start = touch && target && stage.contains(target) && !canScrollY(target)
                ? { x: touch.clientX, y: touch.clientY, top: scroller.scrollTop }
                : null;
            last = start;
        };
        var onMove = function (event) {
            if (start && event.touches.length === 1) {
                last = { x: event.touches[0].clientX, y: event.touches[0].clientY };
            }
        };
        var onEnd = function () {
            var scroll = ctx.state.scroll;
            var from = start;
            start = null;
            if (!from || !scroll || Math.abs(scroller.scrollTop - from.top) > 2) {
                return;
            }
            var dx = last.x - from.x;
            var dy = last.y - from.y;
            if (Math.abs(dy) < 24 || Math.abs(dy) < Math.abs(dx)) {
                return;
            }
            var trigger = scroll.trigger;
            var next = null;
            scroll.points.forEach(function (point) {
                if (dy < 0 && next === null && point > trigger.progress + 0.001) { next = point; }
                if (dy > 0 && point < trigger.progress - 0.001) { next = point; }
            });
            var target = next !== null
                ? trigger.start + (trigger.end - trigger.start) * next
                : (dy < 0 ? trigger.start + ctx.root.offsetHeight : null);
            if (target !== null) {
                scrollToPosition(scroller, Math.round(target), 'smooth');
            }
        };

        stage.addEventListener('touchstart', onStart, { passive: true });
        stage.addEventListener('touchmove', onMove, { passive: true });
        stage.addEventListener('touchend', onEnd, { passive: true });
        stage.addEventListener('touchcancel', onEnd, { passive: true });
        return function () {
            stage.removeEventListener('touchstart', onStart);
            stage.removeEventListener('touchmove', onMove);
            stage.removeEventListener('touchend', onEnd);
            stage.removeEventListener('touchcancel', onEnd);
        };
    }

    function scrollPosition(scroller) {
        return scroller && scroller !== window ? scroller.scrollTop : window.scrollY;
    }

    function scrollToPosition(scroller, top, behavior) {
        (scroller && scroller !== window ? scroller : window).scrollTo({ top: top, behavior: behavior });
    }

    // "Meluncur" mode. The page snaps natively to exactly one scene per swipe (CSS scroll snap with
    // snap-stop), while the picture follows the scroll position with exponential smoothing: quick at
    // first, then a long, slow settle. The factor is the share of the gap covered per 1/60 s. It used to apply
    // once per screen frame like the reference demo, but phones switch between 60 and 120 Hz (and drop frames)
    // mid-glide, so the speed jumped with every change of frame rhythm and the motion juddered.
    function setupGlide(ctx, built, trigger, snapPoints, distance, triggers, editorProgress) {
        var gsap = ctx.gsap;
        var ScrollTrigger = window.ScrollTrigger;
        var factor = clamp(toNumber(ctx.config.glide, 0.015), 0.003, 0.1);
        var current = typeof editorProgress === 'number' ? editorProgress : trigger.progress;
        var html = document.documentElement;
        var markers = [];

        built.timeline.progress(current, true);

        // Elapsed time in 60 Hz frames: exactly 1 per frame on a 60 Hz screen, so the tuned speed is kept there.
        // It is read from the frame's own timestamp (aligned to the screen refresh); the ticker's delta is taken
        // when the callback runs and wobbles by a few ms, which made the step size, and the motion, wobble too.
        // A step follows the screen's usual frame length, not the last frame's: catching up after one late frame
        // doubled the next step, and that jump showed more than the late frame did. Three long frames in a row
        // mean the screen itself slowed down, so the usual length follows.
        var usualFrame = 1000 / 60;
        var longFrames = 0;
        var lastFrame = 0;
        var tick = function (time, deltaTime) {
            var frameTime = document.timeline && typeof document.timeline.currentTime === 'number' ? document.timeline.currentTime : 0;
            var elapsed = frameTime && lastFrame ? frameTime - lastFrame : deltaTime;
            lastFrame = frameTime;
            if (elapsed > usualFrame * 1.5 && ++longFrames < 3) {
                elapsed = usualFrame;
            } else if (elapsed > 0) {
                longFrames = 0;
                usualFrame += (elapsed - usualFrame) * 0.2;
            }
            if (run) {
                advanceRun(frameTime);
                return;
            }
            var steps = clamp(usualFrame / (1000 / 60), 0.25, 4);
            var target = trigger.progress;
            var gap = target - current;
            if (Math.abs(gap) < 0.00005) {
                if (current !== target) {
                    current = target;
                    built.timeline.progress(current, true);
                }
                return;
            }
            current = target - gap * Math.pow(1 - factor, steps);
            built.timeline.progress(current, true);
        };
        gsap.ticker.add(tick);

        // Native snap points: one per scene label plus the widget's end, where the next content starts.
        // They live directly in the scroll box (or <body>), not inside the widget: an ancestor container with
        // overflow: hidden is a scroll container too and would capture them, so snapping silently stopped.
        // Positions come from the trigger's own start/end, then are corrected by the host's measured origin.
        // The editor keeps free scrolling so the page stays easy to edit.
        var scroller = trigger.scroller;
        var host = scroller === window ? document.body : scroller;
        var placeMarkers = function () {
            if (!markers.length) { return; }
            var start = trigger.start;
            var span = trigger.end - trigger.start;
            var wanted = markers.map(function (marker, index) {
                return index < snapPoints.length ? start + snapPoints[index] * span : start + ctx.root.offsetHeight;
            });
            markers.forEach(function (marker, index) { marker.style.top = Math.round(wanted[index]) + 'px'; });
            var viewportTop = scroller === window ? 0 : scroller.getBoundingClientRect().top;
            var actual = markers[0].getBoundingClientRect().top - viewportTop + scrollPosition(scroller);
            var shift = Math.round(actual - wanted[0]);
            if (shift !== 0) {
                markers.forEach(function (marker, index) { marker.style.top = Math.round(wanted[index] - shift) + 'px'; });
            }
        };
        if (!isEditMode()) {
            snapPoints.concat([null]).forEach(function () {
                var marker = document.createElement('span');
                marker.className = 'apeiron-depthscape__snap';
                marker.setAttribute('aria-hidden', 'true');
                host.appendChild(marker);
                markers.push(marker);
            });
            placeMarkers();
            ScrollTrigger.addEventListener('refresh', placeMarkers);

            // Snapping is switched on only while the story is on screen; it ends just before the next
            // content so swipes after the last scene scroll the page freely again.
            // The start sits 2px early so the first scene (scroll exactly at the widget top) already snaps.
            triggers.push(ScrollTrigger.create({
                trigger: ctx.root,
                scroller: trigger.scroller,
                start: 'top top+=2',
                end: 'bottom top+=2',
                onToggle: function (self) {
                    html.classList.toggle('apeiron-depthscape-snap', self.isActive);
                },
            }));
        }

        // Compositor glide. A script-driven frame that is not ready in time holds the picture for a frame, and on
        // phones that showed as small hitches. Once the scene a swipe lands on is known, the glide toward it runs as
        // Web Animations on the compositor instead, so a busy main thread no longer holds the picture.
        // The values come from the timeline itself, sampled ahead per scene (a grid, built while the page rests);
        // keyframe times follow the same exponential settle, so the motion matches the scripted glide. The last
        // sliver of the settle (under 1/GRID of a scene, sub-pixel motion) returns to the scripted glide.
        // Gyro/pointer tilt stays live through the CSS translate property; visibility flips are written per frame.
        // Pages whose layers also change every frame for other reasons (camera breath, wind, videos) keep the
        // scripted glide only.
        var GRID = 48;
        var FRAME = 1000 / 60;
        var run = null;
        var grids = {};
        var targets = null;
        var touching = false;
        var pending = null;
        var gridTimer = null;
        var snapHost = scroller === window ? document : scroller;
        var canComposite = !isEditMode() && markers.length > 0 && !ctx.videos.length
            && toNumber(ctx.config.breath, 0) <= 0 && ctx.windStrength <= 0
            && typeof html.animate === 'function' && !!document.timeline
            && !!(window.CSS && window.CSS.supports && window.CSS.supports('translate', '1px 1px'));
        var FALLBACK = { transform: 'none', opacity: '1', filter: 'none' };

        var collectTargets = function () {
            var seen = new Set();
            var list = [];
            ctx.world.forEach(function (item) {
                if (seen.has(item.el)) { return; }
                seen.add(item.el);
                var computed = window.getComputedStyle(item.el);
                list.push({
                    el: item.el, item: item, world: true,
                    tx: computed.getPropertyValue('--ds-tx').trim(), ty: computed.getPropertyValue('--ds-ty').trim(),
                });
            });
            built.timeline.getChildren(true, true, false).forEach(function (tween) {
                tween.targets().forEach(function (el) {
                    if (el && el.nodeType === 1 && !seen.has(el)) {
                        seen.add(el);
                        list.push({ el: el, world: false });
                    }
                });
            });
            return list;
        };

        // Renders the timeline at p without tilt (tilt is added on top during a run) and reads every target's styles.
        var sampleAt = function (p) {
            built.timeline.progress(p, true);
            ctx.lastSignature = '';
            renderWorld(ctx);
            return {
                p: p,
                view: { z: ctx.view.z, rx: ctx.view.rx, ry: ctx.view.ry, rz: ctx.view.rz },
                values: targets.map(function (target) {
                    var style = target.el.style;
                    var transform = style.transform;
                    if (target.world && target.tx) {
                        transform = transform.replace('var(--ds-tx)', target.tx).replace('var(--ds-ty)', target.ty);
                    }
                    return { transform: transform, opacity: style.opacity, filter: style.filter, visibility: style.visibility };
                }),
            };
        };
        // Also safe during a run: the compositor keeps drawing the animated layers, and the restore below puts back the
        // inline styles at the current point, underneath the animations.
        var sampling = function (fn) {
            var tilt = { rx: ctx.tilt.rx, ry: ctx.tilt.ry };
            var hold = ctx.glideHold;
            ctx.glideHold = false;
            ctx.sampling = true;
            ctx.tilt.rx = 0;
            ctx.tilt.ry = 0;
            var result = fn();
            ctx.sampling = false;
            ctx.tilt.rx = tilt.rx;
            ctx.tilt.ry = tilt.ry;
            built.timeline.progress(current, true);
            ctx.lastSignature = '';
            renderWorld(ctx);
            ctx.glideHold = hold;
            if (run) {
                run.flips.forEach(function (flip) { flip.shown = null; });
            }
            return result;
        };

        var buildGrid = function (segment) {
            var from = snapPoints[segment];
            var to = snapPoints[segment + 1];
            targets = targets || collectTargets();
            grids[segment] = sampling(function () {
                var points = [];
                for (var j = 0; j <= GRID; j++) { points.push(sampleAt(from + (to - from) * j / GRID)); }
                return points;
            });
        };

        // One scene per idle moment, nearest scenes first, starting while the guest is still on the cover, so even
        // the first swipes after opening it glide on the compositor. Sampling renders and restores within one task,
        // so it shows nothing, also while layers are warming or a compositor glide runs; during a scripted glide it
        // costs one frame per scene.
        var scheduleGrids = function (delay) {
            if (!canComposite || gridTimer) { return; }
            gridTimer = setTimeout(function () {
                gridTimer = null;
                var missing = [];
                for (var k = 0; k < snapPoints.length - 1; k++) { if (!grids[k]) { missing.push(k); } }
                if (!missing.length) { return; }
                if (touching || !ctx.active) {
                    scheduleGrids(400);
                    return;
                }
                var here = current;
                missing.sort(function (a, b) {
                    return Math.abs((snapPoints[a] + snapPoints[a + 1]) / 2 - here) - Math.abs((snapPoints[b] + snapPoints[b + 1]) / 2 - here);
                });
                var go = function () {
                    buildGrid(missing[0]);
                    scheduleGrids(60);
                };
                if (typeof window.requestIdleCallback === 'function') {
                    window.requestIdleCallback(go, { timeout: 500 });
                } else {
                    go();
                }
            }, typeof delay === 'number' ? delay : 300);
        };

        // Gyro/pointer tilt shifts each world plane in proportion to its depth (see projectLayer); during a run that
        // shift is written to the translate property, which the compositor adds to the animated transform.
        var tiltShift = function (item, view) {
            if (!ctx.tilt.rx && !ctx.tilt.ry) { return ''; }
            var depth = toNumber(item.depth, 0);
            var distance = ctx.perspective - (depth + view.z);
            if (distance < 1) { return ''; }
            var magnify = ctx.perspective / distance;
            var toRad = Math.PI / 180;
            var dx = depth * (Math.sin((view.ry + ctx.tilt.ry) * toRad) - Math.sin(view.ry * toRad)) * magnify;
            var dy = -depth * (Math.sin((view.rx + ctx.tilt.rx) * toRad) - Math.sin(view.rx * toRad)) * magnify;
            if (view.rz) {
                var roll = view.rz * toRad;
                var rolled = dx * Math.cos(roll) - dy * Math.sin(roll);
                dy = dx * Math.sin(roll) + dy * Math.cos(roll);
                dx = rolled;
            }
            return dx.toFixed(2) + 'px ' + dy.toFixed(2) + 'px';
        };

        var stopRun = function (finished) {
            if (!run) { return; }
            var active = run;
            run = null;
            current = finished ? active.end : progressAt(active, document.timeline.currentTime);
            active.animations.forEach(function (animation) { animation.cancel(); });
            active.shifted.forEach(function (target) { target.el.style.translate = ''; });
            ctx.glideHold = false;
            built.timeline.progress(current, true);
            ctx.lastSignature = '';
            renderWorld(ctx);
        };

        var progressAt = function (active, now) {
            var elapsed = (now - active.start) / FRAME;
            if (!(elapsed > 0)) { return active.from; }
            if (now - active.start >= active.duration) { return active.end; }
            var index = Math.floor(elapsed);
            var path = active.path;
            if (index >= path.length - 1) { return path[path.length - 1]; }
            return path[index] + (path[index + 1] - path[index]) * (elapsed - index);
        };

        // The picture's path after the finger lifts, one entry per 60 Hz frame. The scroll keeps easing into the snap
        // point for a moment, and the picture chases it with the same per-frame factor as the scripted glide, so its
        // speed carries on from the drag. Aiming at the final scene at once made the speed jump to over twice its value
        // in one frame, which read as a jolt although no frame was dropped. The scroll's ease starts at its own
        // present speed; a scroll that has settled (or moves away) leaves the plain settle toward the target.
        var simulatePath = function (from, target, plain) {
            var left = plain ? 0 : target - trigger.progress;
            var speed = trigger.getVelocity() / Math.max(trigger.end - trigger.start, 1) / 1000 * FRAME;
            var ease = Math.abs(speed) > 1e-7 && speed * left > 0 ? clamp(left / speed, 2.5, 24) : 0;
            var path = [from];
            var picture = from;
            var direction = target > from ? 1 : -1;
            for (var n = 1; n <= 1200 && Math.abs(target - picture) > 1e-6; n++) {
                var scroll = ease ? target - left * Math.exp(-n / ease) : target;
                var next = scroll - (scroll - picture) * (1 - factor);
                if ((next - picture) * direction < -1e-9) {
                    return ease ? null : path;
                }
                picture = next;
                path.push(picture);
            }
            return path;
        };

        var startRun = function (target) {
            if (!canComposite || touching || !ctx.active || ctx.root.classList.contains('is-warming')) { return; }
            stopRun(false);
            // A resize can remeasure the layers after ScrollTrigger's refresh: such grids are stale, build them again.
            if (layout() !== gridLayout) { onRefresh(); return; }
            var from = current;
            var gap = target - from;
            var low = Math.min(from, target);
            var high = Math.max(from, target);
            var points = [];
            for (var k = 0; k < snapPoints.length - 1; k++) {
                if (snapPoints[k + 1] <= low || snapPoints[k] >= high) { continue; }
                if (!grids[k]) { scheduleGrids(); return; }
                grids[k].forEach(function (point) {
                    if (point.p > low + 1e-7 && point.p < high - 1e-7 && !points.some(function (other) { return Math.abs(other.p - point.p) < 1e-7; })) {
                        points.push(point);
                    }
                });
            }
            if (points.length < 2) { return; }
            points.sort(function (a, b) { return gap > 0 ? a.p - b.p : b.p - a.p; });
            points.unshift(sampling(function () { return sampleAt(from); }));

            var path = simulatePath(from, target) || simulatePath(from, target, true);
            var times = [0];
            var step = 1;
            for (var j = 1; j < points.length; j++) {
                while (step < path.length && (path[step] - points[j].p) * (gap > 0 ? 1 : -1) < 0) { step++; }
                if (step >= path.length) { break; }
                var before = path[step - 1];
                times.push((step - 1 + (points[j].p - before) / ((path[step] - before) || 1)) * FRAME);
            }
            points = points.slice(0, times.length);
            if (points.length < 3) { return; }
            var duration = times[times.length - 1];
            var animations = [];
            var flips = [];
            var shifted = [];
            targets.forEach(function (targetInfo, index) {
                var frames = points.map(function (point, j) { return { offset: times[j] / duration }; });
                var used = false;
                ['transform', 'opacity', 'filter'].forEach(function (prop) {
                    var values = points.map(function (point) { return point.values[index][prop] || FALLBACK[prop]; });
                    var varies = values.some(function (value) { return value !== values[0]; });
                    if (varies || (targetInfo.world && prop === 'transform')) {
                        values.forEach(function (value, j) { frames[j][prop] = value; });
                        used = true;
                    }
                });
                if (used) {
                    animations.push(targetInfo.el.animate(frames, { duration: duration, fill: 'forwards', easing: 'linear' }));
                }
                var visibility = points.map(function (point) { return point.values[index].visibility; });
                if (visibility.some(function (value) { return value !== visibility[0]; })) {
                    flips.push({ el: targetInfo.el, values: visibility, shown: targetInfo.el.style.visibility });
                }
                if (targetInfo.world) { shifted.push(targetInfo); }
            });
            // Chrome hands touch events to the page at the start of a frame, before this frame's tick. Counting from the
            // frame that showed the starting point lets this frame already take its step; counting from now held the
            // picture still for one frame right as the finger lifted.
            var now = document.timeline.currentTime;
            var start = lastFrame && lastFrame <= now && now - lastFrame < usualFrame * 2 ? lastFrame : now;
            animations.forEach(function (animation) { animation.startTime = start; });
            run = {
                from: from, target: target, end: points[points.length - 1].p, start: start, path: path,
                duration: duration, times: times, points: points, animations: animations, flips: flips,
                shifted: shifted, index: 0,
            };
            ctx.glideHold = true;
            advanceRun(now);
        };

        var advanceRun = function (now) {
            var active = run;
            var elapsed = now - active.start;
            if (elapsed >= active.duration) {
                stopRun(true);
                scheduleGrids();
                return;
            }
            current = progressAt(active, now);
            var times = active.times;
            while (active.index < times.length - 2 && times[active.index + 1] <= elapsed) { active.index++; }
            var j = active.index;
            var share = clamp((elapsed - times[j]) / Math.max(times[j + 1] - times[j], 1e-6), 0, 1);
            var a = active.points[j].view;
            var b = active.points[j + 1].view;
            var view = {
                z: a.z + (b.z - a.z) * share, rx: a.rx + (b.rx - a.rx) * share,
                ry: a.ry + (b.ry - a.ry) * share, rz: a.rz + (b.rz - a.rz) * share,
            };
            active.shifted.forEach(function (target) {
                var shift = tiltShift(target.item, view);
                if (target.el.style.translate !== shift) { target.el.style.translate = shift; }
            });
            // A layer counts as shown between two samples when either side shows it, like discrete CSS interpolation.
            active.flips.forEach(function (flip) {
                var before = flip.values[j];
                var after = flip.values[j + 1];
                var value = after !== 'hidden' ? after : before;
                if (flip.shown !== value) {
                    flip.el.style.visibility = value;
                    flip.shown = value;
                }
            });
        };

        var snapProgress = function (marker) {
            var index = markers.indexOf(marker);
            if (index < 0) { return null; }
            return index < snapPoints.length ? snapPoints[index] : 1;
        };
        var onTouchStart = function () {
            touching = true;
            pending = null;
            stopRun(false);
        };
        // The browser announces the scene it snaps to (scrollsnapchanging) only after the finger lifts, about 70 ms
        // later on phones. Guessing the nearest scene before that aimed the picture back at the scene it was leaving,
        // and it turned around as soon as the real target came: a visible jolt, worst on backward swipes. Until the
        // announcement (or scrollend) the scripted glide simply keeps following the scroll.
        var onTouchEnd = function (event) {
            touching = !!(event.touches && event.touches.length);
            if (!touching && pending !== null) { startRun(pending); }
        };
        var onSnapChanging = function (event) {
            var target = snapProgress(event.snapTargetBlock);
            if (target === null) { return; }
            pending = target;
            if (!touching && (!run || Math.abs(run.target - target) > 1e-7)) { startRun(target); }
        };
        var onScrollEnd = function () {
            if (touching) { return; }
            var target = trigger.progress;
            if (run && Math.abs(run.target - target) < 0.0005) { return; }
            if (Math.abs(target - current) > 0.002) { startRun(target); }
        };
        // Grids hold values in timeline progress, so they stay valid while the stage size and the layer anchors stay
        // the same (page load also refreshes ScrollTrigger, which would otherwise throw away grids built on the cover).
        var layout = function () {
            return ctx.size.width + 'x' + ctx.size.height + ':' + ctx.world.map(function (item) { return item.ax + ',' + item.ay; }).join(';');
        };
        var gridLayout = layout();
        var onRefresh = function () {
            var now = layout();
            if (now === gridLayout) { return; }
            gridLayout = now;
            stopRun(false);
            grids = {};
            targets = null;
            scheduleGrids(600);
        };
        if (canComposite) {
            window.addEventListener('touchstart', onTouchStart, { passive: true, capture: true });
            window.addEventListener('touchend', onTouchEnd, { passive: true, capture: true });
            window.addEventListener('touchcancel', onTouchEnd, { passive: true, capture: true });
            snapHost.addEventListener('scrollsnapchanging', onSnapChanging);
            snapHost.addEventListener('scrollend', onScrollEnd);
            ScrollTrigger.addEventListener('refresh', onRefresh);
            scheduleGrids(300);
        }

        return function () {
            if (canComposite) {
                stopRun(false);
                clearTimeout(gridTimer);
                window.removeEventListener('touchstart', onTouchStart, { capture: true });
                window.removeEventListener('touchend', onTouchEnd, { capture: true });
                window.removeEventListener('touchcancel', onTouchEnd, { capture: true });
                snapHost.removeEventListener('scrollsnapchanging', onSnapChanging);
                snapHost.removeEventListener('scrollend', onScrollEnd);
                ScrollTrigger.removeEventListener('refresh', onRefresh);
            }
            gsap.ticker.remove(tick);
            ScrollTrigger.removeEventListener('refresh', placeMarkers);
            html.classList.remove('apeiron-depthscape-snap');
            markers.forEach(function (marker) {
                if (marker.parentNode) { marker.parentNode.removeChild(marker); }
            });
        };
    }

    function setupTilt(ctx, reduce) {
        var gsap = ctx.gsap;
        var config = ctx.config;
        var strength = toNumber(config.tilt, 0);
        var listeners = [];

        if (reduce || strength <= 0 || (!config.pointer && !config.gyro)) {
            return function () {};
        }

        var turnTo = gsap.quickTo(ctx.tilt, 'ry', { duration: 1.2, ease: 'power3.out' });
        var tiltTo = gsap.quickTo(ctx.tilt, 'rx', { duration: 1.2, ease: 'power3.out' });

        function listen(target, type, handler, options) {
            target.addEventListener(type, handler, options || false);
            listeners.push(function () {
                target.removeEventListener(type, handler, options || false);
            });
        }

        function aim(horizontal, vertical) {
            if (!ctx.active) {
                return;
            }
            turnTo(clamp(horizontal, -1, 1) * strength);
            tiltTo(clamp(vertical, -1, 1) * -strength);
        }

        if (config.pointer && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            listen(window, 'pointermove', function (event) {
                if (event.pointerType && event.pointerType !== 'mouse') {
                    return;
                }
                var rect = ctx.stage.getBoundingClientRect();
                aim(
                    ((event.clientX - rect.left) / Math.max(rect.width, 1)) * 2 - 1,
                    ((event.clientY - rect.top) / Math.max(rect.height, 1)) * 2 - 1
                );
            }, { passive: true });
            listen(ctx.stage, 'pointerleave', function () {
                turnTo(0);
                tiltTo(0);
            });
        }

        if (config.gyro && typeof window.DeviceOrientationEvent !== 'undefined') {
            var startGyro = function () {
                listen(window, 'deviceorientation', function (event) {
                    if (event.gamma === null || event.beta === null) {
                        return;
                    }
                    aim(event.gamma / 25, (event.beta - 45) / 25);
                }, { passive: true });
            };

            if (typeof window.DeviceOrientationEvent.requestPermission === 'function') {
                // iOS only grants sensor access inside a user gesture: the Cover opening or a tap on the stage.
                var asked = false;
                var askPermission = function () {
                    if (asked) {
                        return;
                    }
                    asked = true;
                    window.DeviceOrientationEvent.requestPermission().then(function (permission) {
                        if (permission === 'granted') {
                            startGyro();
                        }
                    }, function () {
                        asked = false;
                    });
                };
                listen(document, 'apeiron:cover:opening', askPermission);
                listen(ctx.stage, 'pointerup', askPermission);
            } else {
                startGyro();
            }
        }

        return function () {
            turnTo.tween.kill();
            tiltTo.tween.kill();
            listeners.forEach(function (remove) {
                remove();
            });
        };
    }

    function randomBetween(min, max) {
        return min + Math.random() * (max - min);
    }

    // Pollen/petals spread through depth: as world layers they inherit the camera's parallax for free,
    // which is what makes a slow dolly read as real 3D space.
    function createParticles(ctx, reduce, extraCount) {
        var options = ctx.config.particles || {};
        var count = reduce ? 0 : Math.round(clamp(toNumber(options.count, 0), 0, 60));
        if (!reduce && typeof extraCount === 'number') { count = extraCount; }
        var created = [];

        for (var i = 0; i < count; i++) {
            var depth = randomBetween(-1400, 320);
            var near = depth > 150;
            var size = toNumber(options.size, 6) * randomBetween(0.55, 1.35) * (near ? 1.7 : 1);
            var el = document.createElement('div');
            var inner = document.createElement('div');
            var dot = document.createElement('div');

            el.className = 'apeiron-depthscape__layer apeiron-depthscape__particle is-style-' + (options.style || 'pollen');
            el.setAttribute('aria-hidden', 'true');
            el.style.setProperty('--ds-left', randomBetween(-8, 108).toFixed(2) + '%');
            el.style.setProperty('--ds-top', randomBetween(4, 96).toFixed(2) + '%');
            el.style.setProperty('--ds-size', size.toFixed(1) + 'px');
            el.style.setProperty('--ds-particle', options.color || '#fff3b0');
            inner.className = 'apeiron-depthscape__inner';
            dot.className = 'apeiron-depthscape__particle-dot';
            inner.appendChild(dot);
            el.appendChild(inner);

            // Keep DOM order = depth order so nearer motes paint over farther layers.
            var index = ctx.world.length;
            for (var j = 0; j < ctx.world.length; j++) {
                if (ctx.world[j].depth > depth) {
                    index = j;
                    break;
                }
            }
            ctx.camera.insertBefore(el, index < ctx.world.length ? ctx.world[index].el : null);
            var item = { el: el, depth: depth, wind: false, gust: true, ax: 0, ay: 0, transform: '', visibility: '' };
            ctx.world.splice(index, 0, item);
            created.push(el);

            el._apeironParticleRatio = size / toNumber(options.size, 6);
            el._apeironParticleStyle = options.style || 'pollen';
            var drift = {
                x: randomBetween(-34, 34),
                y: -randomBetween(30, 110),
                rotation: options.style === 'petal' ? randomBetween(-160, 160) : 0,
            };
            var halfCycle = randomBetween(5, 11);
            var twinkle = randomBetween(1.4, 3.2);
            if (drivesLoops(ctx)) {
                el.classList.add('is-driven');
                item.glow = '';
                item.loop = Object.assign(drift, {
                    pace: Math.PI / halfCycle,
                    phase: Math.random() * Math.PI * 2,
                    blink: options.style === 'petal' ? 0 : Math.PI / twinkle,
                    shine: Math.random() * Math.PI * 2,
                });
            } else {
                el._apeironParticleLoop = startIdleLoop(ctx, inner, { from: { x: 0, y: 0, rotation: 0 }, to: drift }, halfCycle);
                dot.style.setProperty('--ds-twinkle', twinkle.toFixed(2) + 's');
            }
        }

        return created;
    }

    // Handheld camera: three slow, unrelated sine loops so the drift never visibly repeats.
    function setupBreath(ctx, reduce) {
        var amount = reduce ? 0 : clamp(toNumber(ctx.config.breath, 0), 0, 10);
        if (amount <= 0) {
            return;
        }

        // Pan and roll only: changing z would rescale every image each frame and force re-rasterising.
        var loops = [
            { x: amount * 0.25, duration: 4.7 },
            { y: amount * 0.2, duration: 5.9 },
            { rz: amount * 0.08, duration: 7.3 },
        ];
        loops.forEach(function (loop) {
            var key = Object.keys(loop).filter(function (name) { return name !== 'duration'; })[0];
            var from = {};
            from[key] = -loop[key];
            ctx.idleTweens.push(ctx.gsap.fromTo(ctx.breath, from, Object.assign({}, loop, {
                ease: 'sine.inOut',
                repeat: -1,
                yoyo: true,
                paused: true,
            })).progress(Math.random()));
        });
    }

    function setup(state, reduce) {
        var root = state.root;
        var stage = root.querySelector(SELECTOR.stage);
        var camera = stage ? stage.querySelector(SELECTOR.camera) : null;
        if (!stage || !camera) {
            return function () {};
        }

        var gsap = getGsap();
        state.revealContents = new Set();
        state.editingContentId = root.apeironEditingContentId || '';
        var ctx = {
            gsap: gsap,
            state: state,
            root: root,
            config: state.config,
            stage: stage,
            camera: camera,
            screen: stage.querySelector(SELECTOR.screen),
            hint: stage.querySelector(SELECTOR.hint) && !stage.querySelector(SELECTOR.hint).hidden ? stage.querySelector(SELECTOR.hint) : null,
            size: measure(stage),
            view: cameraState(state.config.camera),
            tilt: { rx: 0, ry: 0 },
            breath: { x: 0, y: 0, z: 0, rz: 0 },
            wind: { value: 0, velocity: 0 },
            windStrength: reduce ? 0 : clamp(toNumber(state.config.wind, 0), 0, 20),
            perspective: Math.max(toNumber(state.config.perspective, 1000), 200),
            compensate: state.config.compensate !== false,
            world: [],
            lastSignature: '',
            idleLoops: [],
            cleanups: [],
            layersByKey: {},
            idleTweens: [],
            videos: [],
            reduce: reduce,
            active: false,
        };

        state.size = ctx.size;
        state.scroll = null;
        prepareLayers(ctx, reduce);
        var particles = createParticles(ctx, reduce);
        measureWorld(ctx);
        markUpscaledImages(ctx);
        setupBreath(ctx, reduce);
        renderWorld(ctx);
        var built = buildTimeline(ctx, reduce);
        var stopScroll = setupScroll(ctx, built, reduce);
        var liveTimelineContext = null;
        var stopVideos = setupVideos(ctx);

        var lineResizeTimer = null;
        if (isEditMode()) {
            state.editorPreview = {
                timeline: built.timeline,
                render: function () {
                    ctx.perspective = Math.max(toNumber(ctx.config.perspective, 1000), 200);
                    ctx.compensate = ctx.config.compensate !== false;
                    ctx.windStrength = reduce ? 0 : clamp(toNumber(ctx.config.wind, 0), 0, 20);
                    var reordered = false;
                    ctx.world = ctx.world.filter(function (item) {
                        if (!ctx.config.layers[parseInt(item.el.getAttribute('data-ds-index'), 10)] || item.el.parentNode === ctx.camera) { return true; }
                        item.el.style.transform = '';
                        item.el.style.visibility = '';
                        reordered = true;
                        return false;
                    });
                    Array.from(ctx.camera.children).forEach(function (el) {
                        var layer = ctx.config.layers[parseInt(el.getAttribute('data-ds-index'), 10)];
                        if (layer && !ctx.world.some(function (item) { return item.el === el; })) { ctx.world.push({ el: el, depth: layer.z, wind: layer.wind && !reduce, gust: false, ax: 0, ay: 0, transform: '', visibility: '' }); reordered = true; }
                    });
                    if (reordered) { var order = Array.from(ctx.camera.children); ctx.world.sort(function (a, b) { return order.indexOf(a.el) - order.indexOf(b.el); }); }
                    ctx.world.forEach(function (item) {
                        var layer = ctx.config.layers[parseInt(item.el.getAttribute('data-ds-index'), 10)];
                        if (layer) { item.depth = layer.z; item.wind = layer.wind && !reduce; }
                    });
                    var flags = collectFlags(ctx.config);
                    Object.keys(ctx.layersByKey).forEach(function (key) {
                        ctx.layersByKey[key].forEach(function (record) {
                            record.useBlur = record.useBlur || !!flags.blur[key] || toNumber(record.config.start && record.config.start.blur, 0) > 0;
                        });
                    });
                    measureWorld(ctx);
                    ctx.lastSignature = '';
                    renderWorld(ctx);
                },
                idle: function () {
                    Object.keys(ctx.layersByKey).forEach(function (key) {
                        ctx.layersByKey[key].forEach(function (record) {
                            var range = !reduce && ctx.config.idle ? idleRange(record.config.idle) : null;
                            var animation = record.idleLoop;
                            if (!range) {
                                if (animation) { animation.cancel(); ctx.idleLoops = ctx.idleLoops.filter(function (item) { return item !== animation; }); record.idleLoop = null; }
                                return;
                            }
                            if (animation && animation.effect) {
                                var timing = animation.effect.getTiming();
                                var time = animation.currentTime;
                                var duration = Math.max(toNumber(record.config.idle.speed, 6), 0.5) * 500;
                                animation.effect.setKeyframes([{ transform: idleTransform(range.from) }, { transform: idleTransform(range.to) }]);
                                animation.effect.updateTiming({ duration: duration });
                                if (time !== null) { animation.currentTime = (time - timing.delay) / timing.duration * duration + timing.delay; }
                            } else {
                                var idle = record.inner.querySelector(SELECTOR.idle);
                                if (idle) {
                                    record.idleLoop = startIdleLoop(ctx, idle, range, Math.max(toNumber(record.config.idle.speed, 6), 0.5) / 2);
                                    if (record.idleLoop && !ctx.active) { record.idleLoop.pause(); }
                                }
                            }
                        });
                    });
                },
                particles: function () {
                    var wanted = reduce ? 0 : ctx.config.particles.count;
                    particles.splice(wanted).forEach(function (el) {
                        var animation = el._apeironParticleLoop;
                        if (animation) { animation.cancel(); ctx.idleLoops = ctx.idleLoops.filter(function (item) { return item !== animation; }); }
                        ctx.world = ctx.world.filter(function (item) { return item.el !== el; });
                        el.remove();
                    });
                    if (wanted > particles.length) { particles.push.apply(particles, createParticles(ctx, reduce, wanted - particles.length)); }
                    particles.forEach(function (el) {
                        var options = ctx.config.particles;
                        el.style.setProperty('--ds-size', (el._apeironParticleRatio * options.size).toFixed(1) + 'px');
                        el.style.setProperty('--ds-particle', options.color);
                        if (el._apeironParticleStyle !== options.style) {
                            el.classList.remove('is-style-pollen', 'is-style-petal', 'is-style-bokeh');
                            el.classList.add('is-style-' + options.style);
                            el._apeironParticleStyle = options.style;
                            var animation = el._apeironParticleLoop;
                            if (animation && animation.effect) {
                                var frames = animation.effect.getKeyframes();
                                frames.forEach(function (frame, index) { frame.transform = frame.transform.replace(/rotate\([^)]*\)/, 'rotate(' + (index && options.style === 'petal' ? randomBetween(-160, 160) : 0) + 'deg)'); });
                                animation.effect.setKeyframes(frames);
                            }
                        }
                        if (el._apeironParticleLoop && !ctx.active) { el._apeironParticleLoop.pause(); }
                    });
                    state.editorPreview.render();
                },
                motion: function (keys) {
                    if (keys.some(function (key) { return ['pointer_tilt', 'gyro_tilt', 'tilt_strength'].indexOf(key) >= 0; })) {
                        stopTilt();
                        Object.assign(ctx.tilt, { rx: 0, ry: 0 });
                        stopTilt = setupTilt(ctx, reduce);
                    }
                    if (keys.indexOf('camera_breath') >= 0) {
                        var phases = ctx.idleTweens.map(function (tween) { return tween.totalTime(); });
                        ctx.idleTweens.forEach(function (tween) { tween.kill(); });
                        ctx.idleTweens = [];
                        Object.assign(ctx.breath, { x: 0, y: 0, z: 0, rz: 0 });
                        setupBreath(ctx, reduce);
                        ctx.idleTweens.forEach(function (tween, index) { if (phases[index] !== undefined) { tween.totalTime(phases[index]); } if (ctx.active) { tween.play(); } });
                    }
                    state.editorPreview.render();
                },
                scrub: function () {
                    if (state.scroll && !state.scroll.glide) {
                        var value = reduce || toNumber(ctx.config.scrub, 0) <= 0 ? true : ctx.config.scrub;
                        state.scroll.trigger.vars.scrub = value;
                        state.scroll.trigger.scrubDuration(value);
                    }
                },
                content: function (layer, updateContent) {
                    var records = (ctx.layersByKey[layer.getAttribute('data-ds-layer')] || []).filter(function (record) {
                        return record.inner.parentNode === layer;
                    });
                    records.forEach(function (record) { if (record.splitContext) { record.splitContext.revert(); } });
                    updateContent();
                    records.forEach(function (record) {
                        if (record.splitContext) {
                            record.splitContext.add(function () {
                                record.units = splitLayer(layer, record.config.split, record.config.reveal, reduce);
                            });
                        }
                    });
                    return records.some(function (record) { return !!record.splitContext; });
                },
                timelineUpdate: function (preserve, keepScroll, scrollOnly) {
                    var progress = built.timeline.progress();
                    var active = state.scroll && state.scroll.trigger.isActive;
                    var existingTimeline = keepScroll ? built.timeline : null;
                    if (!keepScroll) { stopScroll(); }
                    var hint = stage.querySelector(SELECTOR.hint);
                    ctx.hint = hint && !hint.hidden ? hint : null;
                    if (ctx.hint) { gsap.set(ctx.hint, { autoAlpha: ctx.config.hintMode === 'after_first' ? 0 : 1, y: 0 }); }
                    if (scrollOnly) {
                        built.timeline.progress(0, true);
                        Object.assign(ctx.view, cameraState(ctx.config.camera));
                        Object.keys(ctx.layersByKey).forEach(function (key) {
                            ctx.layersByKey[key].forEach(function (record) {
                                gsap.set(record.inner, layerVars(reduce ? calmProps(record.config.start) : record.config.start, ctx.size, record.useBlur && !reduce));
                            });
                        });
                        built.timeline.invalidate();
                        stopScroll = setupScroll(ctx, built, reduce, preserve ? progress : undefined);
                    } else {
                        // The replacement timeline resets poses itself; keep split-text styles until then.
                        if (liveTimelineContext) { liveTimelineContext.kill(false); }
                        else if (keepScroll) { built.timeline.getChildren().forEach(function (tween) { tween.kill(); }); }
                        else { built.timeline.kill(); }
                        liveTimelineContext = gsap.context(function () {
                            Object.assign(ctx.view, cameraState(ctx.config.camera));
                            Object.keys(ctx.layersByKey).forEach(function (key) {
                                ctx.layersByKey[key].forEach(function (record) {
                                    gsap.set(record.inner, layerVars(reduce ? calmProps(record.config.start) : record.config.start, ctx.size, record.useBlur && !reduce));
                                });
                            });
                            built = buildTimeline(ctx, reduce, existingTimeline);
                            if (!keepScroll) { stopScroll = setupScroll(ctx, built, reduce, preserve ? progress : undefined); }
                        }, root);
                    }
                    state.editorPreview.timeline = built.timeline;
                    if (!keepScroll && hasScrollTrigger()) { window.ScrollTrigger.sort(); window.ScrollTrigger.refresh(); }
                    if (ctx.config.editorScene >= 0) {
                        built.timeline.seek('s' + Math.min(ctx.config.editorScene, (ctx.config.scenes || []).length), true);
                    } else if (preserve) {
                        if (active && state.scroll && !state.scroll.glide) { var trigger = state.scroll.trigger; trigger.scroll(trigger.start + (trigger.end - trigger.start) * progress); }
                        built.timeline.progress(progress, true);
                    }
                    state.editorPreview.render();
                },
            };
            var needsLineReflow = Object.keys(ctx.layersByKey).some(function (key) {
                return ctx.layersByKey[key].some(function (record) {
                    return record.units && record.config.split === 'lines';
                });
            });

            state.resize = function (size, reflowLines, resetPoses) {
                if (resetPoses || size.width !== ctx.size.width || size.height !== ctx.size.height) {
                    var progress = built.timeline.progress();
                    built.timeline.progress(0, true);
                    ctx.size.width = size.width;
                    ctx.size.height = size.height;
                    Object.assign(ctx.view, cameraState(ctx.config.camera));
                    Object.keys(ctx.layersByKey).forEach(function (key) {
                        ctx.layersByKey[key].forEach(function (record) {
                            var start = record.config.start || {};
                            gsap.set(record.inner, layerVars(reduce ? calmProps(start) : start, ctx.size, record.useBlur && !reduce));
                        });
                    });
                    built.timeline.invalidate().progress(progress, true);
                }
                measureWorld(ctx);
                markUpscaledImages(ctx);
                ctx.lastSignature = '';
                renderWorld(ctx);

                // Line masks need new wrapping, but only after the resize gesture settles.
                if (needsLineReflow && reflowLines !== false) {
                    clearTimeout(lineResizeTimer);
                    lineResizeTimer = setTimeout(function () {
                        if (root.isConnected) {
                            rebuild(root);
                        }
                    }, 120);
                }
            };
        }

        var stopTilt = setupTilt(ctx, reduce);
        var stopNextLinks = setupNextLinks(ctx);
        var tick = function () {
            if (!ctx.active) {
                return;
            }
            // Scroll speed becomes "wind": scrolling down pushes foliage one way, then it springs back.
            var trigger = state.scroll && state.scroll.trigger;
            var target = ctx.windStrength > 0 && trigger && trigger.isActive ? clamp(-trigger.getVelocity() / 2200, -1, 1) : 0;
            springStep(ctx.wind, target, gsap.ticker.deltaRatio(60));
            renderWorld(ctx);
            if (ctx.videos.length) { syncVideos(ctx); }
        };
        gsap.ticker.add(tick);
        renderWorld(ctx);

        return function () {
            gsap.ticker.remove(tick);
            clearTimeout(lineResizeTimer);
            if (state.opening) { state.opening.stop(); }
            stopScroll();
            if (liveTimelineContext) { liveTimelineContext.revert(); }
            ctx.idleTweens.forEach(function (tween) { tween.kill(); });
            state.editorPreview = null;
            state.resize = null;
            state.scroll = null;
            stopTilt();
            stopNextLinks();
            stopVideos();
            stopIdleLoops(ctx);
            ctx.cleanups.forEach(function (cleanup) {
                cleanup();
            });
            // Projection writes inline styles directly, outside GSAP's revert bookkeeping.
            ctx.world.forEach(function (item) {
                item.el.style.transform = '';
                item.el.style.visibility = '';
            });
            particles.forEach(function (el) {
                if (el.parentNode) {
                    el.parentNode.removeChild(el);
                }
            });
        };
    }

    function playOpening(state, target) {
        var scroller = state.scroll.scroller;
        var position = { y: scrollPosition(scroller) };
        var scrollRoot = scroller && scroller !== window ? scroller : (document.scrollingElement || document.documentElement);
        var previousBehavior = scrollRoot.style.scrollBehavior;
        var tween = null;
        var opening = { stop: stop };

        function cleanup() {
            ['wheel', 'touchstart', 'pointerdown', 'keydown'].forEach(function (type) {
                window.removeEventListener(type, stop);
            });
            if (scrollRoot.style.scrollBehavior === 'auto') {
                scrollRoot.style.scrollBehavior = previousBehavior;
            }
            if (state.opening === opening) { state.opening = null; }
        }

        function stop(event) {
            if (event && event.type === 'keydown') {
                var editing = event.target && (event.target.isContentEditable || (event.target.closest && event.target.closest('input, textarea, select')));
                if (editing || ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'PageUp', 'PageDown', 'Home', 'End', ' ', 'Spacebar', 'Escape'].indexOf(event.key) === -1) {
                    return;
                }
            }
            if (tween) { tween.kill(); }
            cleanup();
        }

        state.opening = opening;
        scrollRoot.style.scrollBehavior = 'auto';
        var snapTween = state.scroll.trigger.getTween(true);
        if (snapTween) { snapTween.kill(); }
        ['wheel', 'touchstart', 'pointerdown', 'keydown'].forEach(function (type) {
            window.addEventListener(type, stop, { passive: true });
        });
        tween = getGsap().to(position, {
            y: Math.round(target),
            duration: OPENING_DURATION,
            ease: 'power2.inOut',
            onUpdate: function () {
                scrollToPosition(scroller, position.y, 'auto');
            },
            onComplete: cleanup,
            onInterrupt: cleanup,
        });
    }

    // Opening uses a fixed, slow glide; later next-scene links retain native smooth scrolling.
    function glideToNextScene(state) {
        var scroll = state.scroll;
        if (!scroll) {
            return false;
        }

        var trigger = scroll.trigger;
        var next = null;
        for (var i = 0; i < scroll.points.length; i++) {
            if (scroll.points[i] > trigger.progress + 0.001) {
                next = scroll.points[i];
                break;
            }
        }
        if (next === null) {
            return false;
        }

        var target = trigger.start + (trigger.end - trigger.start) * next;
        var reduce = window.matchMedia && window.matchMedia(MEDIA.reduce).matches;
        if (state.opening) { state.opening.stop(); }
        // In glide mode the picture already eases on its own, so the page only needs to land on the scene.
        if (!reduce && next === scroll.points[1] && !scroll.glide) {
            playOpening(state, target);
        } else {
            scrollToPosition(scroll.scroller, Math.round(target), reduce ? 'auto' : 'smooth');
        }

        return true;
    }

    // Mirrors an "Open invitation" button: once the Cover opens, glide through the first scene.
    function playFirstScene(state) {
        var scroll = state.scroll;
        if (!state.config.coverPlay || !scroll) {
            return;
        }

        var trigger = scroll.trigger;
        var nearTop = trigger.start - scrollPosition(scroll.scroller) < window.innerHeight * 0.6;
        if (trigger.progress <= 0.02 && nearTop) {
            glideToNextScene(state);
        }
    }

    // Pressing "#ds-next" on the cover acts like opening the Sampul widget: other widgets (Tombol Audio,
    // gyro permission) listen for these events and need the click's user activation, so dispatch synchronously.
    function announceCoverOpening(ctx) {
        var scroll = ctx.state.scroll;
        if (ctx.coverAnnounced || !scroll || scroll.trigger.progress > 0.02 || typeof window.CustomEvent !== 'function') {
            return;
        }
        ctx.coverAnnounced = true;
        if (ctx.finishCoverPass) { ctx.finishCoverPass(false, true); }

        var openedEventName = 'apeiron:depthscape:opened';
        document.dispatchEvent(new window.CustomEvent('apeiron:cover:opening', {
            detail: { cover: ctx.root, id: ctx.root.id || '', openedEventName: openedEventName },
        }));
        setTimeout(function () {
            document.dispatchEvent(new window.CustomEvent(openedEventName, { detail: { cover: ctx.root, id: ctx.root.id || '' } }));
        }, 900);
    }

    // Any link to "#ds-next" inside the stage (e.g. an "Open invitation" button layer) advances one scene.
    function setupNextLinks(ctx) {
        var onClick = function (event) {
            var link = event.target && event.target.closest ? event.target.closest('a[href="#ds-next"]') : null;
            if (!link || !ctx.root.contains(link)) {
                return;
            }
            event.preventDefault();
            announceCoverOpening(ctx);
            glideToNextScene(ctx.state);
        };

        ctx.root.addEventListener('click', onClick);
        var stopCoverPass = setupCoverPass(ctx);

        return function () {
            ctx.root.removeEventListener('click', onClick);
            stopCoverPass();
        };
    }

    // A first scene with an "#ds-next" button acts as the invitation cover. Guests who scroll past it instead of
    // pressing the button get "apeiron:cover:passed", so widgets waiting for the cover (Tombol Audio's "show after
    // the invitation opens") do not wait forever. "is-cover-passed" lets widgets that start later read the state.
    function setupCoverPass(ctx) {
        var scroll = ctx.state.scroll;
        if (isEditMode() || !scroll || ctx.root.classList.contains('is-cover-passed')
            || !ctx.root.querySelector('a[href="#ds-next"]')) {
            return function () {};
        }

        // The cover's own "#ds-next" buttons are the ones on screen while the cover is shown. Like the reference
        // design, they are hidden once the cover has been opened, so scrolling back up shows the names only.
        var coverLinks = null;
        var findCoverLinks = function () {
            return Array.prototype.filter.call(ctx.root.querySelectorAll('a[href="#ds-next"]'), function (link) {
                var rect = link.getBoundingClientRect();
                if (!rect.width || !rect.height || rect.bottom <= 0 || rect.top >= window.innerHeight
                    || rect.right <= 0 || rect.left >= window.innerWidth) {
                    return false;
                }
                for (var node = link; node && node !== ctx.root; node = node.parentElement) {
                    var style = window.getComputedStyle(node);
                    if (style.display === 'none' || style.visibility === 'hidden' || parseFloat(style.opacity) < 0.05) {
                        return false;
                    }
                }
                return true;
            });
        };

        // Read the scroll position itself: this capture listener runs before ScrollTrigger updates its progress,
        // so the stage still shows the cover when the cover buttons are looked up on the first scroll.
        var onScroll = function () {
            var current = ctx.state.scroll;
            var trigger = current && current.trigger;
            if (!coverLinks) { coverLinks = findCoverLinks(); }
            if (trigger && scrollPosition(current.scroller) > trigger.start + (trigger.end - trigger.start) * 0.02) {
                finish(true, true);
            }
        };
        var finish = function (announce, hideLinks) {
            document.removeEventListener('scroll', onScroll, true);
            ctx.finishCoverPass = null;
            if (ctx.root.classList.contains('is-cover-passed')) {
                return;
            }
            ctx.root.classList.add('is-cover-passed');
            if (hideLinks) {
                (coverLinks || findCoverLinks()).forEach(function (link) {
                    var widget = link.closest('.elementor-widget');
                    (widget && ctx.root.contains(widget) ? widget : link).classList.add('is-ds-cover-done');
                });
            }
            if (announce && typeof window.CustomEvent === 'function') {
                document.dispatchEvent(new window.CustomEvent('apeiron:cover:passed', {
                    detail: { cover: ctx.root, id: ctx.root.id || '' },
                }));
            }
        };

        // Opened already, or the page was loaded past the cover: there is nothing left to wait for.
        if (ctx.coverAnnounced || scroll.trigger.progress > 0.02
            || scroll.trigger.start - scrollPosition(scroll.scroller) >= window.innerHeight * 0.6) {
            finish(true, false);
            return function () {};
        }

        document.addEventListener('scroll', onScroll, { capture: true, passive: true });
        ctx.finishCoverPass = finish;

        return function () {
            document.removeEventListener('scroll', onScroll, true);
            ctx.finishCoverPass = null;
        };
    }

    function refreshMotionPreference() {
        liveRoots.slice().forEach(function (root) {
            if (root.isConnected) { rebuild(root); } else { destroy(root); }
        });
    }

    function watchLifecycle() {
        if (!motionQuery && window.matchMedia) { motionQuery = window.matchMedia(MEDIA.reduce); }
        if (motionQuery && !motionWatchBound) {
            if (typeof motionQuery.addEventListener === 'function') {
                motionQuery.addEventListener('change', refreshMotionPreference);
                motionWatchBound = true;
            } else if (typeof motionQuery.addListener === 'function') {
                motionQuery.addListener(refreshMotionPreference);
                motionWatchBound = true;
            }
        }
        if (!detachObserver && window.MutationObserver && document.body) {
            detachObserver = new window.MutationObserver(function (records) {
                if (records.some(function (record) { return record.removedNodes.length > 0; })) { sweepDetached(); }
            });
            detachObserver.observe(document.body, { childList: true, subtree: true });
        }
    }

    function stopLifecycleWatchers() {
        if (liveRoots.length) { return; }
        if (motionWatchBound) {
            if (typeof motionQuery.removeEventListener === 'function') {
                motionQuery.removeEventListener('change', refreshMotionPreference);
            } else {
                motionQuery.removeListener(refreshMotionPreference);
            }
            motionWatchBound = false;
        }
        if (detachObserver) { detachObserver.disconnect(); detachObserver = null; }
        if (refreshListenerAdded && hasScrollTrigger()) {
            window.ScrollTrigger.removeEventListener('refresh', scheduleSizeCheck);
            if (widthObserver) {
                widthObserver.disconnect();
                widthObserver = null;
            } else if (typeof window.removeEventListener === 'function') {
                window.removeEventListener('resize', onWidthResize);
            }
            refreshListenerAdded = false;
        }
        clearTimeout(resizeTimer);
        resizeTimer = null;
    }

    function build(state) {
        var gsap = getGsap();

        state.mm = gsap.matchMedia();
        state.mm.add({ all: true }, function () {
            return setup(state, !!(motionQuery && motionQuery.matches));
        }, state.root);

        state.root.classList.remove('is-booting');
        state.root.classList.add('is-ready');

        if (hasScrollTrigger()) {
            window.ScrollTrigger.sort();
            window.ScrollTrigger.refresh();
        }

        warmLayers(state.root);
    }

    // Phones decode a picture only when it is about to be drawn, and the frame waits for it, so every object stuttered
    // the moment it first came into view. Layers that are hidden or off stage are drawn once, practically transparent,
    // while the guest is still on the cover. Classes, not inline styles, so GSAP's own values stay untouched.
    function warmLayers(root) {
        var stage = root.querySelector(SELECTOR.stage);
        if (isEditMode() || !stage || root.classList.contains('is-warming')) {
            return;
        }

        var bounds = stage.getBoundingClientRect();
        var warmed = Array.prototype.filter.call(root.querySelectorAll('.apeiron-depthscape__layer.is-type-image, .apeiron-depthscape__layer.is-type-container'), function (layer) {
            var inner = layer.querySelector(SELECTOR.inner);
            if (!inner) {
                return false;
            }
            var style = window.getComputedStyle(inner);
            var box = inner.getBoundingClientRect();
            return style.visibility === 'hidden' || Number(style.opacity) < 0.02
                || box.top >= bounds.bottom || box.bottom <= bounds.top || box.left >= bounds.right || box.right <= bounds.left;
        });
        if (!warmed.length) {
            return;
        }

        var events = ['pointerdown', 'touchstart', 'wheel', 'keydown'];
        var timer = null;
        var finish = function () {
            clearTimeout(timer);
            events.forEach(function (type) { document.removeEventListener(type, finish, true); });
            root.classList.remove('is-warming');
            warmed.forEach(function (layer) { layer.classList.remove('is-warming-layer'); });
        };
        warmed.forEach(function (layer) { layer.classList.add('is-warming-layer'); });
        root.classList.add('is-warming');
        // The first touch ends it at once: the invitation must react immediately.
        events.forEach(function (type) { document.addEventListener(type, finish, { capture: true, passive: true }); });
        timer = setTimeout(finish, WARM_TIME);
    }

    function destroy(root) {
        var state = states.get(root);
        if (state && state.mm) {
            state.mm.revert();
        }

        states.delete(root);
        liveRoots = liveRoots.filter(function (item) {
            return item !== root;
        });
        root.classList.remove('is-ready');
        stopLifecycleWatchers();
    }

    function rebuild(root, updateContent) {
        var state = states.get(root);
        if (!state || !state.mm) {
            return;
        }

        state.mm.revert();
        if (updateContent) { updateContent(); }
        build(state);
    }

    function contentModeNeedsRebuild(state, nextId) {
        return !!(state.revealContents && (state.revealContents.has(state.editingContentId) || state.revealContents.has(nextId)));
    }

    // Motion is measured in % of the stage, so a real size change (rotation, desktop resize) needs fresh pixels.
    function checkSizes(force) {
        liveRoots.slice().forEach(function (root) {
            var state = states.get(root);
            var stage = root.querySelector(SELECTOR.stage);
            if (!state || !state.size || !stage) {
                return;
            }

            var size = measure(stage);
            if ((force === true && state.resize) || Math.abs(size.width - state.size.width) > 2 || Math.abs(size.height - state.size.height) > state.size.height * 0.2) {
                if (state.resize) {
                    state.resize(size);
                } else {
                    rebuild(root);
                }
            }
        });
    }

    function scheduleSizeCheck() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(checkSizes, 120);
    }

    // A pinned stage keeps ScrollTrigger's px position until its debounced refresh, so a width change (the editor
    // panel hidden or shown, a rotated phone) showed the stage off-centre for a moment before it jumped into place.
    // A width change refreshes at once, before that frame is painted (ResizeObserver runs after layout, a resize
    // event can arrive a frame late); height-only changes (mobile browser bars) are left alone.
    function viewportWidth() {
        return (document.documentElement && document.documentElement.clientWidth) || window.innerWidth || 0;
    }

    function onWidthResize() {
        var width = viewportWidth();
        if (Math.abs(width - resizeWidth) < 1) {
            return;
        }
        resizeWidth = width;
        if (liveRoots.length && hasScrollTrigger()) {
            window.ScrollTrigger.refresh();
            checkSizes();
        }
    }

    // In the Elementor editor, style controls (stage width/height…) update CSS without re-rendering the
    // widget, but a pinned stage carries inline px sizes from ScrollTrigger. Re-measure after such edits.
    var editorWatchBound = false;
    var editorRefreshTimer = null;

    function editorImageUpdate(layer, attributes) {
        if (!attributes || !layer || !layer.classList.contains('is-type-image')) { return false; }
        var idle = layer.querySelector(SELECTOR.idle);
        if (!idle) { return false; }
        if (attributes.src) {
            try {
                if (['http:', 'https:'].indexOf(new window.URL(attributes.src, layer.ownerDocument.baseURI).protocol) < 0) { return false; }
            } catch (error) { return false; }
        }
        return function () {
            var image = idle.querySelector('.apeiron-depthscape__img');
            var empty = idle.querySelector('.apeiron-depthscape__empty');
            if (!attributes.src) {
                if (image) { image.remove(); }
                if (!empty) { empty = layer.ownerDocument.createElement('div'); empty.className = 'apeiron-depthscape__empty'; idle.appendChild(empty); }
                empty.textContent = layer.getAttribute('data-ds-layer');
                return;
            }
            if (empty) { empty.remove(); }
            if (!image) { image = layer.ownerDocument.createElement('img'); image.className = 'apeiron-depthscape__img'; idle.appendChild(image); }
            ['width', 'height', 'alt', 'loading', 'decoding', 'draggable', 'sizes', 'srcset', 'src'].forEach(function (name) {
                if (Object.prototype.hasOwnProperty.call(attributes, name)) { image.setAttribute(name, attributes[name]); }
                else { image.removeAttribute(name); }
            });
        };
    }

    function editorTextUpdate(layer, values, settings) {
        var parts = { eyebrow: 'eyebrow', title: 'title', subtitle: 'subtitle', button_text: 'button' };
        var keys = Object.keys(values).filter(function (key) { return Object.prototype.hasOwnProperty.call(parts, key); });
        if (!keys.length) { return null; }
        if (!layer || !layer.classList.contains('is-type-text')) { return false; }
        var link = settings && settings.get('button_link');
        var dynamic = settings && settings.get('__dynamic__');
        if (dynamic && dynamic.toJSON) { dynamic = dynamic.toJSON(); }
        if (keys.indexOf('button_text') >= 0 && !layer.querySelector('.apeiron-depthscape__button')
            && ((link && link.url) || (dynamic && dynamic.button_link))) { return false; }
        return function () {
            var doc = layer.ownerDocument;
            var text = layer.querySelector('.apeiron-depthscape__text');
            var idle = layer.querySelector(SELECTOR.idle);
            var order = ['eyebrow', 'title', 'subtitle', 'body', 'button'];
            keys.forEach(function (key) {
                var value = typeof values[key] === 'string' || typeof values[key] === 'number' ? String(values[key]).trim() : '';
                var name = parts[key];
                var node = text && text.querySelector('.apeiron-depthscape__' + name);
                if (!value) { if (node) { node.remove(); } return; }
                if (!text) {
                    text = doc.createElement('div');
                    text.className = 'apeiron-depthscape__text';
                    idle.appendChild(text);
                }
                if (!node) {
                    node = doc.createElement(name === 'button' ? 'a' : 'span');
                    node.className = 'apeiron-depthscape__' + name;
                    if (name === 'button') { node.setAttribute('role', 'button'); }
                    else { node.setAttribute('data-ds-split', ''); }
                    var next = Array.from(text.children).find(function (child) {
                        return order.indexOf(child.className.replace('apeiron-depthscape__', '')) > order.indexOf(name);
                    });
                    text.insertBefore(node, next || null);
                }
                node.textContent = '';
                (name === 'title' ? value.split(/\r\n|\r|\n/) : [value]).forEach(function (line, index) {
                    if (index) { node.appendChild(doc.createElement('br')); }
                    node.appendChild(doc.createTextNode(line));
                });
            });
            var empty = idle.querySelector('.apeiron-depthscape__empty');
            if (text && text.children.length) { if (empty) { empty.remove(); } }
            else {
                if (text) { text.remove(); }
                if (!empty) { empty = doc.createElement('div'); empty.className = 'apeiron-depthscape__empty'; idle.appendChild(empty); }
                empty.textContent = layer.getAttribute('data-ds-layer');
            }
        };
    }

    function updateEditorPreview(root, update) {
        var state = states.get(root);
        if (!state || !state.editorPreview || !update || !update.values) { return false; }
        var config = state.config;
        var target = config;
        var pattern = /^(perspective|depth_compensation|editor_preview|motion_style|glide_smoothing|lock_browser_bar|smoothness|snap|snap_ease|stay_fixed|cover_autoplay|idle_enabled|wind_strength|camera_breath|pointer_tilt|gyro_tilt|tilt_strength|particle_(count|style|color|size)|show_hint|hint_(mode|text)|cam_start_(x|y|z|rx|ry|rz))$/;
        if (update.scope === 'layer' || update.scope === 'scene') {
            if (!Number.isInteger(update.index) || update.index < 0) { return false; }
            target = (update.scope === 'layer' ? config.layers : config.scenes)[update.index];
            pattern = update.scope === 'layer' ? /^(image|depth|anchor|layer_key|layer_space|fit|video_loop|eyebrow|title|subtitle|button_text|idle_(type|amount|speed)|layer_wind|reveal_(split|style)|start_(x|y|scale|rotate|opacity|blur))$/ : /^(scene_(label|length|ease)|cam_(x|y|z|rx|ry|rz))$/;
        } else if (update.scope === 'keyframe' || update.scope === 'scenes') {
            if (!Array.isArray(update.rows)) { return false; }
            pattern = /^kf_(layer|scene|at|duration|ease|x|y|scale|rotate|opacity|blur|reveal)$/;
        } else if (update.scope !== 'root' && update.scope !== 'layer-remove') { return false; }
        // Structural edits (rows added, removed or moved) carry rows or an index instead of changed values.
        var removedLayer = null;
        if (update.scope === 'layer-remove') {
            var removedConfig = Number.isInteger(update.index) && config.layers ? config.layers[update.index] : null;
            removedLayer = removedConfig ? root.querySelector('[data-ds-index="' + update.index + '"]') : null;
            if (!removedLayer || removedLayer.getAttribute('data-ds-layer') !== removedConfig.key) { return false; }
        }
        var keys = Object.keys(update.values);
        var structural = update.scope === 'scenes' || update.scope === 'layer-remove' || update.scope === 'keyframe';
        if (!target || (!keys.length && !structural) || !keys.every(function (key) { return pattern.test(key); })) { return false; }
        var layer = update.scope === 'layer' ? root.querySelector('[data-ds-index="' + update.index + '"]') : null;
        if (update.scope === 'layer' && !layer) { return false; }
        if (keys.indexOf('anchor') >= 0 && ['center', 'top', 'bottom'].indexOf(update.values.anchor) < 0) { return false; }
        var hint = root.querySelector(SELECTOR.hint);
        if ((keys.indexOf('show_hint') >= 0 || keys.indexOf('hint_text') >= 0) && !hint) { return false; }
        var updateText = editorTextUpdate(layer, update.values, update.settings);
        if (updateText === false) { return false; }
        var updateImage = keys.indexOf('image') >= 0 ? editorImageUpdate(layer, update.image) : null;
        if (updateImage === false) { return false; }

        var startLimits = { x: [0, -500, 500], y: [0, -500, 500], scale: [1, 0, 20], rotate: [0, -720, 720], opacity: [1, 0, 1], blur: [0, 0, 40] };
        var cameraLimits = { x: [0, -200, 200], y: [0, -200, 200], z: [0, -3000, 2000], rx: [0, -60, 60], ry: [0, -60, 60], rz: [0, -180, 180] };
        var numeric = { smoothness: ['scrub', 1, 0, 3], glide_smoothing: ['glide', 0.015, 0.003, 0.1], wind_strength: ['wind', 7, 0, 20], camera_breath: ['breath', 0, 0, 10], tilt_strength: ['tilt', 4, 0, 20] };
        var switches = { snap: 'snap', stay_fixed: 'stayFixed', cover_autoplay: 'coverPlay', idle_enabled: 'idle', pointer_tilt: 'pointer', gyro_tilt: 'gyro', lock_browser_bar: 'lockBar' };
        var rebuildTimeline = false;
        var scrollChanged = false;
        var fullRebuild = false;
        var idleChanged = false;
        var particlesChanged = false;
        var motionChanged = false;
        var scrubChanged = false;
        var resize = false;
        function rawNumber(value) {
            if (value && typeof value === 'object') { value = value.size; }
            var parsed = typeof value === 'number' || (typeof value === 'string' && value.trim() !== '') ? Number(value) : NaN;
            return Number.isFinite(parsed) ? parsed : null;
        }
        function number(value, limits) {
            var parsed = rawNumber(value);
            return Math.round(clamp(parsed === null ? limits[0] : parsed, limits[1], limits[2]) * 10000) / 10000;
        }
        function option(value, allowed, fallback) { return allowed.indexOf(value) >= 0 ? value : fallback; }
        function ease(value, fallback) { return option(value, ['none', 'sine.inOut', 'power1.inOut', 'power2.inOut', 'power3.inOut', 'power4.inOut', 'expo.inOut', 'circ.inOut', 'sine.out', 'power2.out', 'power3.out', 'expo.out', 'power2.in', 'back.out(1.4)', 'back.inOut(1.2)'], fallback); }
        function layerKey(value, index) {
            var key = typeof value === 'string' || typeof value === 'number' ? String(value).trim().replace(/ /g, '-').toLowerCase().replace(/[^a-z0-9_-]/g, '') : '';
            return key || 'layer-' + (index + 1);
        }
        if (update.scope === 'keyframe') {
            // Rebuild the filtered array: empty keyframe rows do not have a runtime index.
            var revealed = Object.keys(collectFlags(config).reveal).sort().join('|');
            config.keyframes = update.rows.map(function (row, index) {
                var props = {};
                Object.keys(startLimits).forEach(function (prop) {
                    if (rawNumber(row['kf_' + prop]) !== null) { props[prop] = number(row['kf_' + prop], startLimits[prop]); }
                });
                var reveal = row.kf_reveal === 'yes';
                if (!Object.keys(props).length && !reveal) { return null; }
                var at = number(row.kf_at, [0, 0, 100]) / 100;
                var duration = Math.min(number(row.kf_duration, [100, 1, 100]) / 100, 1 - at);
                return { layer: layerKey(row.kf_layer, index), scene: Math.trunc(number(row.kf_scene, [1, 1, 99])), at: at, duration: duration > 0 ? duration : 0.01, ease: ease(row.kf_ease, 'none'), props: props, reveal: reveal };
            }).filter(Boolean);
            fullRebuild = revealed !== Object.keys(collectFlags(config).reveal).sort().join('|');
            rebuildTimeline = true;
            keys = [];
        }
        if (update.scope === 'scenes') {
            // Same rules as SceneConfigBuilder::build_scenes(): a camera value is only set when the field has one.
            config.scenes = update.rows.map(function (row) {
                var camera = {};
                Object.keys(cameraLimits).forEach(function (prop) {
                    if (rawNumber(row['cam_' + prop]) !== null) { camera[prop] = number(row['cam_' + prop], cameraLimits[prop]); }
                });
                return { length: number(row.scene_length, [100, 10, 600]), ease: ease(row.scene_ease, 'power2.inOut'), camera: camera };
            });
            rebuildTimeline = true;
            scrollChanged = true;
            keys = [];
        }
        if (removedLayer) {
            removedLayer.parentNode.removeChild(removedLayer);
            config.layers.splice(update.index, 1);
            Array.prototype.forEach.call(root.querySelectorAll('.apeiron-depthscape__layer[data-ds-index]'), function (el) {
                var position = Number(el.getAttribute('data-ds-index'));
                if (position > update.index) { el.setAttribute('data-ds-index', String(position - 1)); }
            });
            fullRebuild = true;
            keys = [];
        }
        keys.forEach(function (key) {
            if (key === 'image') { return; }
            var value = update.values[key];
            if (/^(eyebrow|title|subtitle|button_text)$/.test(key)) {
                resize = true;
            } else if (key === 'hint_text') {
                var label = hint.querySelector('.apeiron-depthscape__hint-text');
                var text = typeof value === 'string' || typeof value === 'number' ? String(value) : '';
                if (text && !label) { label = root.ownerDocument.createElement('span'); label.className = 'apeiron-depthscape__hint-text'; hint.appendChild(label); }
                if (label) { if (text) { label.textContent = text; } else { label.remove(); } }
            } else if (key === 'depth') {
                target.z = target.space === 'screen' ? 0 : number(value, [0, -3000, 900]);
            } else if (key === 'anchor') {
                layer.classList.remove('is-anchor-center', 'is-anchor-top', 'is-anchor-bottom');
                layer.classList.add('is-anchor-' + value);
                resize = true;
            } else if (key === 'layer_key') {
                target.key = layerKey(value, update.index);
                layer.setAttribute('data-ds-layer', target.key);
                fullRebuild = true;
            } else if (key === 'layer_space') {
                var space = option(value, ['auto', 'world', 'screen'], 'auto');
                target.space = space === 'auto' ? (['text', 'shape', 'container'].indexOf(target.type) >= 0 ? 'screen' : 'world') : space;
                layer.classList.remove('is-space-world', 'is-space-screen');
                layer.classList.add('is-space-' + target.space);
                var parent = root.querySelector(target.space === 'screen' ? SELECTOR.screen : SELECTOR.camera);
                var next = Array.from(parent.children).find(function (child) { return Number(child.getAttribute('data-ds-index')) > update.index; });
                parent.insertBefore(layer, next || null);
            } else if (key === 'fit') {
                var fit = ['image', 'video', 'shape'].indexOf(target.type) >= 0 ? option(value, ['free', 'cover'], 'free') : 'free';
                layer.classList.remove('is-fit-free', 'is-fit-cover');
                layer.classList.add('is-fit-' + fit);
                resize = true;
            } else if (key === 'video_loop') {
                var video = layer.querySelector('video');
                if (video) { video.loop = value === 'yes'; }
            } else if (update.scope === 'layer' && key.indexOf('idle_') === 0) {
                var idle = key.slice(5);
                target.idle[idle] = idle === 'type' ? option(value, ['none', 'float', 'sway', 'breathe', 'drift'], 'none') : number(value, idle === 'speed' ? [6, 0.5, 60] : [10, 0, 200]);
                idleChanged = true;
            } else if (key === 'layer_wind') {
                target.wind = value === 'yes';
            } else if (key === 'reveal_split' || key === 'reveal_style') {
                target[key === 'reveal_split' ? 'split' : 'reveal'] = key === 'reveal_split' ? (['text', 'container'].indexOf(target.type) >= 0 ? option(value, ['none', 'lines', 'words', 'chars'], 'words') : 'none') : option(value, ['rise', 'fade', 'blur'], 'rise');
                fullRebuild = true;
            } else if (key.indexOf('start_') === 0) {
                var prop = key.slice(6);
                target.start[prop] = number(value, startLimits[prop]);
                resize = true;
            } else if (key === 'perspective') {
                config.perspective = number(value, [1000, 200, 4000]);
            } else if (key === 'depth_compensation') {
                config.compensate = value === 'yes';
            } else if (key === 'motion_style') {
                config.motion = option(value, ['scrub', 'glide'], 'scrub');
                scrollChanged = true;
            } else if (key === 'editor_preview') {
                config.editorScene = rawNumber(value) === null ? -1 : Math.trunc(number(value, [0, 0, 99]));
                scrollChanged = true;
            } else if (key === 'scene_label') {
                // The label is editor-only; the timeline uses stable numbered labels.
            } else if (key === 'scene_length' || key === 'scene_ease') {
                target[key === 'scene_length' ? 'length' : 'ease'] = key === 'scene_length' ? number(value, [100, 10, 600]) : ease(value, 'power2.inOut');
                rebuildTimeline = true;
                scrollChanged = scrollChanged || key === 'scene_length';
            } else if (Object.prototype.hasOwnProperty.call(numeric, key)) {
                var definition = numeric[key];
                config[definition[0]] = number(value, definition.slice(1));
                scrubChanged = scrubChanged || key === 'smoothness';
                scrollChanged = scrollChanged || key === 'glide_smoothing';
                motionChanged = motionChanged || key === 'camera_breath' || key === 'tilt_strength';
            } else if (Object.prototype.hasOwnProperty.call(switches, key)) {
                config[switches[key]] = value === 'yes';
                idleChanged = idleChanged || key === 'idle_enabled';
                motionChanged = motionChanged || key === 'pointer_tilt' || key === 'gyro_tilt';
                scrollChanged = scrollChanged || key === 'snap' || key === 'stay_fixed';
            } else if (key === 'snap_ease') {
                config.snapEase = ease(value, 'power2.inOut');
                scrollChanged = true;
            } else if (key.indexOf('particle_') === 0) {
                var part = key.slice(9);
                if (part === 'count') { config.particles.count = Math.trunc(number(value, [0, 0, 60])); }
                else if (part === 'size') { config.particles.size = number(value, [6, 2, 40]); }
                else if (part === 'style') { config.particles.style = option(value, ['pollen', 'petal', 'bokeh'], 'pollen'); }
                else { config.particles.color = typeof value === 'string' && (/^#[0-9a-fA-F]{3,8}$/.test(value) || /^(rgb|hsl)a?\(\s*[0-9.,%\s/]+\)$/.test(value)) ? value : '#fff3b0'; }
                particlesChanged = true;
            } else if (key === 'show_hint' || key === 'hint_mode') {
                if (key === 'show_hint') { hint.hidden = value !== 'yes'; hint.style.display = value === 'yes' ? '' : 'none'; }
                else { config.hintMode = option(value, ['after_first', 'start'], 'after_first'); }
                rebuildTimeline = true;
            } else {
                var name = key.slice(update.scope === 'root' ? 10 : 4);
                if (update.scope === 'scene' && rawNumber(value) === null) {
                    delete target.camera[name];
                } else {
                    target.camera[name] = number(value, cameraLimits[name]);
                }
                rebuildTimeline = true;
            }
        });
        if (update.scope === 'layer' && keys.indexOf('layer_space') >= 0) { target.z = target.space === 'screen' ? 0 : number(update.values.depth, [0, -3000, 900]); }
        if (updateImage) { updateImage(); }
        root.setAttribute('data-apeiron-depthscape', JSON.stringify(config));
        if (fullRebuild) {
            var progress = state.editorPreview.timeline.progress();
            var activeScroll = state.scroll && state.scroll.trigger.isActive;
            rebuild(root, updateText);
            if (config.editorScene < 0 && keys.indexOf('editor_preview') < 0 && state.editorPreview) {
                if (activeScroll && state.scroll) {
                    var trigger = state.scroll.trigger;
                    trigger.scroll(trigger.start + (trigger.end - trigger.start) * progress);
                }
                state.editorPreview.timeline.progress(progress, true);
                state.editorPreview.render();
            }
        } else {
            var keepScroll = !scrollChanged;
            if (updateText) {
                var resplit = state.editorPreview.content(layer, updateText);
                rebuildTimeline = resplit || rebuildTimeline;
            }
            state.editorPreview.render();
            if (idleChanged) { state.editorPreview.idle(); }
            if (particlesChanged) { state.editorPreview.particles(); }
            if (motionChanged) { state.editorPreview.motion(keys); }
            if (scrubChanged) { state.editorPreview.scrub(); }
            if (rebuildTimeline) { state.editorPreview.timelineUpdate(keys.indexOf('editor_preview') < 0, keepScroll); }
            else if (scrollChanged) { state.editorPreview.timelineUpdate(keys.indexOf('editor_preview') < 0, false, true); }
            else if (resize) { state.resize(state.size, false, true); }
        }
        state.lastEditorChange = update.settings && !update.css ? { settings: update.settings, keys: Object.keys(update.settings.changedAttributes() || update.values) } : null;
        return true;
    }

    function isHandledEditorChange(container) {
        var element = container && container.view && container.view.el;
        var root = element && ((element.closest && element.closest(SELECTOR.root)) || (element.querySelector && element.querySelector(SELECTOR.root)));
        var state = root && states.get(root);
        var handled = state && state.lastEditorChange;
        var settings = container && container.settings;
        if (!handled || handled.settings !== settings || !settings.changedAttributes) { return false; }
        var keys = Object.keys(settings.changedAttributes() || {});
        return keys.length === handled.keys.length && keys.every(function (key) { return handled.keys.indexOf(key) >= 0; });
    }

    function isDepthscapeContainer(container) {
        var model = container && container.model;
        if (model && typeof model.get === 'function' && model.get('widgetType') === 'apeiron-depthscape') {
            return true;
        }

        // Ancestor containers resize the stage through CSS without re-rendering the widget.
        var element = container && container.view && container.view.el;
        return !!(element && typeof element.querySelector === 'function'
            && (element.querySelector(SELECTOR.root) || (element.closest && element.closest(SELECTOR.root))));
    }

    function scheduleEditorRefresh() {
        if (editorRefreshTimer !== null) {
            return;
        }
        editorRefreshTimer = requestAnimationFrame(function () {
            editorRefreshTimer = null;
            if (hasScrollTrigger()) {
                window.ScrollTrigger.refresh();
            }
            // CSS-only edits can move layer anchors or reflow text without resizing the stage.
            checkSizes(true);
        });
    }

    function watchEditorChanges() {
        if (editorWatchBound || !isEditMode() || !window.parent || window.parent === window) {
            return;
        }

        var parentWindow;
        try {
            parentWindow = window.parent;
            // Accessing a cross-origin parent throws; the editor is always same-origin.
            void parentWindow.document;
        } catch (error) {
            return;
        }
        editorWatchBound = true;

        if (parentWindow.$e && parentWindow.$e.commands && typeof parentWindow.$e.commands.on === 'function') {
            parentWindow.$e.commands.on('run:after', function (component, command, args) {
                if (command === 'document/elements/settings' && args && isDepthscapeContainer(args.container) && !isHandledEditorChange(args.container)) {
                    scheduleEditorRefresh();
                }
            });
        }

        var channel = parentWindow.elementor && parentWindow.elementor.channels && parentWindow.elementor.channels.editor;
        if (channel && typeof channel.on === 'function') {
            channel.on('change', function (controlView) {
                var container = controlView && (controlView.container || (controlView.options && controlView.options.container));
                if (isDepthscapeContainer(container) && !isHandledEditorChange(container)) {
                    scheduleEditorRefresh();
                }
            });
        }
    }

    function waitForAssets(root) {
        var tasks = [];

        if (document.fonts && document.fonts.ready) {
            tasks.push(document.fonts.ready);
        }

        Array.prototype.forEach.call(root.querySelectorAll('img'), function (img) {
            tasks.push(new Promise(function (resolve) {
                var decode = function () {
                    if (typeof img.decode !== 'function') {
                        resolve();
                        return;
                    }
                    // A failed decode only means the browser will paint it lazily; never block the scene on it.
                    img.decode().then(resolve, resolve);
                };

                if (img.complete) {
                    decode();
                    return;
                }
                img.addEventListener('load', decode, { once: true });
                img.addEventListener('error', resolve, { once: true });
            }));
        });

        return Promise.race([
            Promise.all(tasks),
            new Promise(function (resolve) {
                setTimeout(resolve, BOOT_TIMEOUT);
            }),
        ]);
    }

    function initializeRoot(root) {
        if (states.has(root)) {
            return;
        }

        var gsap = getGsap();
        var config = parseConfig(root);
        if (!gsap || !config) {
            root.classList.remove('is-booting');
            root.classList.add('is-static');
            return;
        }

        registerPlugins(gsap);

        if (hasScrollTrigger() && !refreshListenerAdded) {
            window.ScrollTrigger.addEventListener('refresh', scheduleSizeCheck);
            resizeWidth = viewportWidth();
            if (window.ResizeObserver && document.documentElement) {
                widthObserver = new window.ResizeObserver(onWidthResize);
                widthObserver.observe(document.documentElement);
            } else {
                window.addEventListener('resize', onWidthResize);
            }
            refreshListenerAdded = true;
        }

        var state = { root: root, config: config, mm: null, size: null };
        states.set(root, state);
        liveRoots.push(root);
        watchLifecycle();

        waitForAssets(root).then(function () {
            if (states.get(root) === state && root.isConnected) {
                build(state);
            }
        });
    }

    function sweepDetached() {
        liveRoots.slice().forEach(function (root) {
            if (!root.isConnected) {
                destroy(root);
            }
        });
    }

    function findRoots(scope) {
        var container = scope && scope.jquery ? scope[0] : scope;
        if (!container || !container.querySelectorAll) {
            return [];
        }

        var roots = Array.from(container.querySelectorAll(SELECTOR.root));
        if (container.matches && container.matches(SELECTOR.root)) {
            roots.unshift(container);
        }

        return roots;
    }

    function initializeScope(scope) {
        sweepDetached();
        findRoots(scope).forEach(initializeRoot);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initializeScope(document);
        }, { once: true });
    } else {
        initializeScope(document);
    }

    document.addEventListener('apeiron:content:loaded', function (event) {
        initializeScope(event.target || document);
    });

    document.addEventListener('apeiron:depthscape:preview-change', function (event) {
        if (isEditMode() && updateEditorPreview(event.target, event.detail)) { event.preventDefault(); }
    });

    document.addEventListener('apeiron:depthscape:content-mode', function (event) {
        var root = event.target;
        if (isEditMode() && root.matches && root.matches(SELECTOR.root)) {
            initializeScope(root);
            var state = states.get(root);
            if (!state) { return; }
            var nextId = root.apeironEditingContentId || '';
            var needsRebuild = contentModeNeedsRebuild(state, nextId);
            state.editingContentId = nextId;
            // CSS already stabilizes ordinary content; only SplitText needs its DOM reverted/rebuilt.
            if (needsRebuild) { rebuild(root); }
        }
    });

    // The Cover unlocks page scroll when it opens; pin positions must be re-measured afterwards.
    document.addEventListener('apeiron:cover:opened', function () {
        if (!hasScrollTrigger()) {
            return;
        }

        window.ScrollTrigger.refresh();
        liveRoots.forEach(function (root) {
            var state = states.get(root);
            if (state) {
                playFirstScene(state);
            }
        });
    });

    window.addEventListener('elementor/frontend/init', function () {
        if (typeof elementorFrontend === 'undefined' || !elementorFrontend.hooks) {
            return;
        }

        elementorFrontend.hooks.addAction(
            'frontend/element_ready/apeiron-depthscape.default',
            function (scope) {
                watchEditorChanges();
                initializeScope(scope);
            }
        );
    });

    if (window.ApeironDepthscapeTestMode) {
        window.ApeironDepthscapeTestApi = Object.freeze({
            calmProps: calmProps,
            cameraState: cameraState,
            collectFlags: collectFlags,
            idleRange: idleRange,
            idleTransform: idleTransform,
            layerVars: layerVars,
            mergeCamera: mergeCamera,
            pickSnap: pickSnap,
            projectLayer: projectLayer,
            springStep: springStep,
            windFactor: windFactor,
            revealVars: revealVars,
            sceneDuration: sceneDuration,
            syncVideos: syncVideos,
            setupVideos: setupVideos,
        });
    }
}());
