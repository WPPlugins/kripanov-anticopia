/**
 * Multi-builder DOM watermark applicator.
 *
 * Compatible with: Gutenberg, Elementor (classic + Loop Grid / Theme Builder),
 * Divi Builder, Newspaper/tagDiv, and standard themes.
 *
 * Strategy: never wrap layout-critical thumbs (breaks absolute/bg images).
 * Append an absolutely positioned label on a resolved "host" container.
 *
 * @package KripanovAnticopia
 * @since   1.3.2
 * @since   1.4.0 Multi-builder selectors + Elementor/Divi hooks.
 */
(function () {
    'use strict';

    var opts = window.KripanovAnticopia || {};
    if (!opts.watermark || !opts.watermark.enabled) {
        return;
    }

    var wm = opts.watermark;
    var useOverlay = !!wm.overlay && !wm.burned;
    var useBurned = !!wm.burned;

    if (!useOverlay && !useBurned) {
        return;
    }

    // Do NOT use bare `header`/`footer` tags: Newspaper/Cloud often wrap the
    // single featured image inside <header class="td-post-title"> etc.
    var SKIP_HOST = [
        '.anticopia-wm-skip',
        '.td-header-wrap',
        '.td-footer-wrapper',
        '#td-mobile-nav',
        '.td-menu-background',
        '.elementor-location-header',
        '.elementor-location-footer',
        '.elementor-nav-menu',
        '.elementor-widget-nav-menu',
        '.et-l--header',
        '.et-l--footer',
        '#main-header',
        '#main-footer',
        '.site-header',
        '.site-footer',
        '.custom-logo-link',
        '.custom-logo',
        '.td-logo',
        '.wp-block-site-logo',
        '.avatar',
        '.emoji',
        '.wp-smiley',
        '.widget_media_image' // sidebars often logos; still allow post widgets below via featured selectors
    ].join(',');

    var HOST_SELECTOR = [
        // Newspaper / tagDiv / Cloud Library
        '.td-module-thumb',
        '.td-post-featured-image',
        '.tdb-featured-image-bg',
        '.tdb_single_featured_image',
        '.tdb_single_featured_image .tdb-block-inner',
        '.tdb_single_bg_featured_image',
        // Gutenberg
        '.wp-block-post-featured-image',
        '.wp-block-image',
        'figure.wp-block-image',
        '.wp-block-media-text__media',
        // Elementor
        '.elementor-widget-theme-post-featured-image .elementor-widget-container',
        '.elementor-widget-theme-post-featured-image',
        '.elementor-post__thumbnail',
        '.elementor-post__thumbnail__link',
        '.elementor-widget-image .elementor-image',
        '.elementor-widget-image .elementor-widget-container',
        '.elementor-cta__bg',
        '.elementor-bg-wrapper',
        // Divi
        '.et_pb_image_wrap',
        '.et_pb_image',
        '.et_pb_title_featured_container',
        '.et_pb_image_container',
        '.entry-featured-image-url',
        '.et_pb_gallery_image',
        // Generic
        'figure',
        '.post-thumbnail',
        '.featured-image'
    ].join(',');

    var FEATURED_IMG_SELECTOR = [
        // Newspaper / Cloud Library (single post featured)
        '.tdb_single_featured_image img',
        '.tdb_single_featured_image .entry-thumb',
        'img.entry-thumb.td-modal-image',
        '.td-module-thumb .entry-thumb',
        '.td-post-featured-image .entry-thumb',
        '.td-post-featured-image img',
        '.tdb-featured-image-bg',
        // Gutenberg
        '.wp-block-post-featured-image img',
        '.wp-block-post-featured-image',
        // Elementor Theme Builder / loops
        '.elementor-widget-theme-post-featured-image img',
        '.elementor-post__thumbnail img',
        '.elementor-post__thumbnail__link img',
        '.elementor-posts-container .elementor-post__thumbnail img',
        '.elementor-loop-container .elementor-post__thumbnail img',
        // Divi
        '.et_pb_title_featured_container img',
        '.et_pb_image_container img',
        '.entry-featured-image-url img',
        '.et_pb_blog_grid .et_pb_image_wrap img',
        '.et_pb_post .et_pb_image_wrap img',
        // Classic themes
        '.post-thumbnail img',
        '.featured-image img',
        'img.wp-post-image'
    ].join(',');

    var CONTENT_IMG_SELECTOR = [
        // Gutenberg / classic content
        '.entry-content img',
        '.wp-block-post-content img',
        '.wp-block-image img',
        '.wp-block-media-text__media img',
        '.wp-block-gallery img',
        // Newspaper content
        '.td-post-content img',
        '.tdb-block-inner.td-post-content img',
        // Elementor content widgets (not theme header/footer)
        '.elementor-widget-image img',
        '.elementor-widget-image-box img',
        '.elementor-widget-gallery img',
        '.elementor-widget-image-carousel img',
        '.elementor-widget-image-gallery img',
        '.elementor-widget-theme-post-content img',
        '.elementor-widget-text-editor img',
        // Divi modules
        '.et_pb_image img',
        '.et_pb_blurb_image img',
        '.et_pb_gallery_image img',
        '.et_pb_text img',
        '.et_pb_post_content img',
        '.et-l--body img'
    ].join(',');

    var FEATURED_ZONE = [
        '.tdb_single_featured_image',
        '.td-module-thumb',
        '.td-post-featured-image',
        '.wp-block-post-featured-image',
        '.elementor-widget-theme-post-featured-image',
        '.elementor-post__thumbnail',
        '.et_pb_title_featured_container',
        '.et_pb_image_container',
        '.entry-featured-image-url',
        '.post-thumbnail',
        '.featured-image'
    ].join(',');

    function skipHost(el) {
        if (!el || !el.closest) {
            return true;
        }
        // Category exclusions always win (even inside featured/module thumbs).
        if (el.closest('.anticopia-wm-skip')) {
            return true;
        }
        // Featured thumbs may sit inside <header> etc. — still allow watermark there.
        if (el.closest(FEATURED_ZONE)) {
            return false;
        }
        return !!el.closest(SKIP_HOST);
    }

    function isTinyImage(img) {
        if (!img || img.tagName !== 'IMG') {
            return false;
        }
        var w = parseInt(img.getAttribute('width'), 10) || img.naturalWidth || 0;
        var h = parseInt(img.getAttribute('height'), 10) || img.naturalHeight || 0;
        return (w > 0 && w <= 2) || (h > 0 && h <= 2);
    }

    function makeLabel() {
        var label = document.createElement('span');
        label.className = 'anticopia-wm__label';
        label.setAttribute('aria-hidden', 'true');
        label.textContent = wm.text || '';
        return label;
    }

    function unwrapLegacyWraps() {
        document.querySelectorAll('span.anticopia-wm.anticopia-wm--js').forEach(function (wrap) {
            var parent = wrap.parentNode;
            if (!parent) {
                return;
            }
            while (wrap.firstChild) {
                var child = wrap.firstChild;
                if (child.classList && child.classList.contains('anticopia-wm__label')) {
                    wrap.removeChild(child);
                    continue;
                }
                parent.insertBefore(child, wrap);
            }
            parent.removeChild(wrap);
        });
    }

    function resolveHost(el) {
        if (!el) {
            return null;
        }
        var host = el.closest(HOST_SELECTOR);
        if (host) {
            return host;
        }
        if (el.parentElement && el.parentElement.tagName === 'A') {
            return el.parentElement;
        }
        return el.parentElement || el;
    }

    function paintOverlay(host, context) {
        if (!host || skipHost(host)) {
            return;
        }
        if (host.getAttribute('data-anticopia-wm') === '1') {
            return;
        }
        if (host.querySelector('.anticopia-wm__label')) {
            host.setAttribute('data-anticopia-wm', '1');
            return;
        }

        var pos = context === 'featured'
            ? (wm.positionFeatured || 'bottom-right')
            : (wm.positionContent || 'bottom-right');

        host.classList.add('anticopia-wm-host', 'anticopia-wm--' + context, 'anticopia-wm--' + pos);
        host.setAttribute('data-anticopia-wm', '1');

        try {
            var cs = window.getComputedStyle(host);
            if (cs.position === 'static') {
                host.style.position = 'relative';
            }
        } catch (e) {
            host.style.position = 'relative';
        }

        host.appendChild(makeLabel());
    }

    function burnedSrc(src, context) {
        if (!src) {
            return '';
        }
        // Prefer frontend endpoint (avoids admin-ajax is_admin 403).
        var base = wm.serveUrl || wm.ajaxUrl || '';
        if (!base) {
            return '';
        }
        var join = base.indexOf('?') >= 0 ? '&' : '?';
        if (wm.serveUrl) {
            return base + join +
                'kripanov_wm=1' +
                '&ctx=' + encodeURIComponent(context) +
                '&src=' + encodeURIComponent(src);
        }
        return base + join +
            'action=kripanov_anticopia_wm' +
            '&ctx=' + encodeURIComponent(context) +
            '&src=' + encodeURIComponent(src);
    }

    function swapImageSrc(el, next) {
        if (!el || !next) {
            return;
        }
        // Drop srcset immediately so the browser cannot keep an unmarked candidate.
        el.removeAttribute('srcset');
        el.removeAttribute('sizes');
        el.setAttribute('data-anticopia-burned', 'pending');

        // Preload so we never blank the thumb if burn/redirect fails.
        var probe = new Image();
        probe.onload = function () {
            // Prefer the final URL after redirects when available.
            var finalUrl = probe.currentSrc || probe.src || next;
            el.removeAttribute('srcset');
            el.removeAttribute('sizes');
            el.setAttribute('src', finalUrl);
            ['data-src', 'data-lazy-src', 'data-img-url'].forEach(function (attr) {
                if (el.hasAttribute(attr)) {
                    el.setAttribute(attr, finalUrl);
                }
            });
            el.setAttribute('data-anticopia-burned', '1');
        };
        probe.onerror = function () {
            el.setAttribute('data-anticopia-burned', '0');
        };
        probe.src = next;
    }

    function applyBurned(el, context) {
        if (!el || skipHost(el)) {
            return;
        }
        if (el.getAttribute && el.getAttribute('data-anticopia-burned') === '1') {
            return;
        }
        if (el.getAttribute && el.getAttribute('data-anticopia-burned') === 'pending') {
            return;
        }

        if (el.tagName === 'IMG') {
            // Prefer the authored src (not currentSrc from unmarked srcset).
            var src = el.getAttribute('data-img-url') || el.getAttribute('data-src') || el.getAttribute('data-lazy-src') || el.getAttribute('src') || el.currentSrc || '';
            if (!src || src.indexOf('kripanov_wm=') !== -1 || src.indexOf('anticopia_wm') !== -1 || src.indexOf('kripanov-anticopia-wm') !== -1) {
                return;
            }
            if (src.indexOf('data:') === 0) {
                return;
            }
            var next = burnedSrc(src, context);
            if (!next) {
                return;
            }
            swapImageSrc(el, next);
            return;
        }

        // CSS background thumbs (Newspaper td-thumb-css / Cloud featured bg).
        if (!(el.classList && (el.classList.contains('td-thumb-css') || el.classList.contains('tdb-featured-image-bg')))) {
            return;
        }
        var bg = el.getAttribute('data-img-url') || '';
        if (!bg) {
            var style = el.getAttribute('style') || '';
            var m = style.match(/url\(['"]?([^'")]+)['"]?\)/i);
            if (m) {
                bg = m[1];
            }
        }
        if (!bg || bg.indexOf('kripanov_wm=') !== -1 || bg.indexOf('kripanov-anticopia-wm') !== -1) {
            return;
        }
        var burned = burnedSrc(bg, context);
        if (!burned) {
            return;
        }
        var probeBg = new Image();
        probeBg.onload = function () {
            el.style.setProperty('background-image', 'url("' + burned + '")', 'important');
            el.setAttribute('data-img-url', burned);
            el.setAttribute('data-anticopia-burned', '1');
        };
        probeBg.onerror = function () {
            el.setAttribute('data-anticopia-burned', '0');
        };
        probeBg.src = burned;
    }

    function queryAll(selector) {
        var list = [];
        try {
            document.querySelectorAll(selector).forEach(function (el) {
                list.push(el);
            });
        } catch (e) {
            // Invalid selector in very old browsers — ignore.
        }
        return list;
    }

    function collectFeaturedThumbs() {
        if (!wm.featured) {
            return [];
        }
        return queryAll(FEATURED_IMG_SELECTOR);
    }

    function collectContentImages() {
        if (!wm.content) {
            return [];
        }
        return queryAll(CONTENT_IMG_SELECTOR).filter(function (img) {
            if (img.closest(FEATURED_ZONE)) {
                return false;
            }
            if (isTinyImage(img)) {
                return false;
            }
            // Avoid Elementor/Divi header & footer chrome.
            if (skipHost(img)) {
                return false;
            }
            return true;
        });
    }

    function uniqueNodes(nodes) {
        var out = [];
        var seen = typeof WeakSet !== 'undefined' ? new WeakSet() : null;
        nodes.forEach(function (n) {
            if (!n) {
                return;
            }
            if (seen) {
                if (seen.has(n)) {
                    return;
                }
                seen.add(n);
            } else if (out.indexOf(n) !== -1) {
                return;
            }
            out.push(n);
        });
        return out;
    }

    var running = false;
    function run() {
        if (wm.skipPage || running) {
            return;
        }
        if (document.body && document.body.classList && document.body.classList.contains('anticopia-wm-skip-page')) {
            return;
        }
        running = true;
        try {
            unwrapLegacyWraps();

            uniqueNodes(collectFeaturedThumbs()).forEach(function (el) {
                if (useBurned) {
                    applyBurned(el, 'featured');
                }
                if (useOverlay) {
                    paintOverlay(resolveHost(el), 'featured');
                }
            });

            uniqueNodes(collectContentImages()).forEach(function (el) {
                if (useBurned) {
                    applyBurned(el, 'content');
                }
                if (useOverlay) {
                    paintOverlay(resolveHost(el), 'content');
                }
            });
        } finally {
            running = false;
        }
    }

    function schedule(ms) {
        setTimeout(run, ms || 0);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }

    window.addEventListener('load', function () {
        schedule(200);
        schedule(1000);
    });

    // Elementor frontend (v2/v3): re-apply after widgets render / ajax loops.
    function bindElementor() {
        try {
            if (window.elementorFrontend && elementorFrontend.hooks && elementorFrontend.hooks.addAction) {
                elementorFrontend.hooks.addAction('frontend/element_ready/global', function () {
                    schedule(50);
                });
                elementorFrontend.hooks.addAction('frontend/element_ready/image.default', function () {
                    schedule(50);
                });
                elementorFrontend.hooks.addAction('frontend/element_ready/theme-post-featured-image.default', function () {
                    schedule(50);
                });
                elementorFrontend.hooks.addAction('frontend/element_ready/posts.default', function () {
                    schedule(80);
                });
                elementorFrontend.hooks.addAction('frontend/element_ready/loop-grid.default', function () {
                    schedule(80);
                });
            }
        } catch (e) { /* noop */ }
    }

    window.addEventListener('elementor/frontend/init', bindElementor);
    // Older Elementor / late init.
    schedule(500);
    schedule(1500);
    bindElementor();

    // Divi modules init (classic jQuery event still used widely).
    // Newspaper infinite scroll / ajax blocks also land here via ajaxComplete.
    if (window.jQuery) {
        jQuery(document).on('et_pb_after_init_modules et_pb_after_ajax_load', function () {
            schedule(80);
        });
        jQuery(window).on('et_pb_animation_complete', function () {
            schedule(80);
        });
        jQuery(document).ajaxComplete(function (event, xhr, settings) {
            try {
                var url = (settings && settings.url) ? String(settings.url) : '';
                if (
                    url.indexOf('td_ajax_block') !== -1 ||
                    url.indexOf('td_ajax') !== -1 ||
                    url.indexOf('action=td_') !== -1
                ) {
                    schedule(120);
                    schedule(600);
                }
            } catch (e) { /* noop */ }
        });
    }

    // Gutenberg interactive / lazy blocks common events.
    document.addEventListener('jetpack-lazy-images-load', function () {
        schedule(50);
    });

    if (typeof MutationObserver !== 'undefined') {
        var timer = null;

        function nodeHasImage(n) {
            if (!n || n.nodeType !== 1) {
                return false;
            }
            if (n.classList && (n.classList.contains('anticopia-wm__label') || n.classList.contains('anticopia-wm-host'))) {
                return false;
            }
            if (n.tagName === 'IMG' || n.tagName === 'PICTURE') {
                return true;
            }
            if (n.classList && (n.classList.contains('td-thumb-css') || n.classList.contains('tdb-featured-image-bg'))) {
                return true;
            }
            return !!(n.querySelector && n.querySelector('img, picture, .td-thumb-css, .tdb-featured-image-bg'));
        }

        function watermarkRoot() {
            var selectors = [
                '.td-main-content-wrap',
                '#td-outer-wrap',
                '#et-main-area',
                '#et-boc',
                '.elementor',
                'main',
                '#content',
                '.site-content',
                '#page'
            ];
            for (var i = 0; i < selectors.length; i++) {
                var el = document.querySelector(selectors[i]);
                if (el) {
                    return el;
                }
            }
            return document.body;
        }

        var obs = new MutationObserver(function (mutations) {
            var relevant = false;
            for (var i = 0; i < mutations.length; i++) {
                var m = mutations[i];
                if (!m.addedNodes || !m.addedNodes.length) {
                    continue;
                }
                for (var j = 0; j < m.addedNodes.length; j++) {
                    if (nodeHasImage(m.addedNodes[j])) {
                        relevant = true;
                        break;
                    }
                }
                if (relevant) {
                    break;
                }
            }
            if (!relevant) {
                return;
            }
            clearTimeout(timer);
            timer = setTimeout(run, 350);
        });
        var root = watermarkRoot();
        if (root) {
            obs.observe(root, { childList: true, subtree: true });
        }
    }
})();
