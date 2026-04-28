/**
 * Kripanov Anticopia - Frontend protection script.
 *
 * @package KripanovAnticopia
 * @since   1.0.0
 */
(function () {
    'use strict';

    var opts = window.KripanovAnticopia || {};

    function showNotice(msg) {
        if (!opts.showMessage) return;
        var existing = document.getElementById('kripanov-anticopia-notice');
        if (existing) {
            existing.classList.add('anticopia-show');
            clearTimeout(existing._hideTimer);
            existing._hideTimer = setTimeout(function () {
                existing.classList.remove('anticopia-show');
            }, 1800);
            return;
        }
        var el = document.createElement('div');
        el.id = 'kripanov-anticopia-notice';
        el.className = 'anticopia-notice anticopia-show';
        el.setAttribute('role', 'alert');
        el.textContent = msg || 'Protected content.';
        document.body.appendChild(el);
        el._hideTimer = setTimeout(function () {
            el.classList.remove('anticopia-show');
        }, 1800);
    }

    function block(e) {
        if (e && e.preventDefault) e.preventDefault();
        if (e && e.stopPropagation) e.stopPropagation();
        showNotice(opts.customMessage);
        return false;
    }

    // Block right-click.
    if (opts.disableRightClick) {
        document.addEventListener('contextmenu', function (e) {
            block(e);
        }, false);
    }

    // Block mouse selection.
    if (opts.disableSelection) {
        document.addEventListener('selectstart', function (e) {
            var t = e.target;
            if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) {
                return true;
            }
            e.preventDefault();
            return false;
        }, false);

        document.addEventListener('mousedown', function (e) {
            if (e.detail > 1) {
                var t = e.target;
                if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) {
                    return true;
                }
                e.preventDefault();
            }
        }, false);
    }

    // Block copy.
    if (opts.disableCopy) {
        document.addEventListener('copy', function (e) {
            var t = e.target;
            if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) {
                return true;
            }
            block(e);
        }, false);
    }

    // Block cut.
    if (opts.disableCut) {
        document.addEventListener('cut', function (e) {
            var t = e.target;
            if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) {
                return true;
            }
            block(e);
        }, false);
    }

    // Block paste.
    if (opts.disablePaste) {
        document.addEventListener('paste', function (e) {
            var t = e.target;
            if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) {
                return true;
            }
            block(e);
        }, false);
    }

    // Block image dragging.
    if (opts.disableDragImg) {
        document.addEventListener('dragstart', function (e) {
            if (e.target && e.target.tagName === 'IMG') {
                e.preventDefault();
                return false;
            }
        }, false);
    }

    // Block keyboard shortcuts and inspection tools.
    if (opts.disableShortcuts || opts.disableDevtools || opts.disablePrint) {
        document.addEventListener('keydown', function (e) {
            var key = (e.key || '').toLowerCase();
            var code = e.keyCode || e.which;
            var ctrl = e.ctrlKey || e.metaKey;
            var shift = e.shiftKey;

            // DevTools: F12.
            if (opts.disableDevtools && (code === 123 || key === 'f12')) {
                return block(e);
            }

            // DevTools: Ctrl+Shift+I / J / C / K.
            if (opts.disableDevtools && ctrl && shift && ['i', 'j', 'c', 'k'].indexOf(key) !== -1) {
                return block(e);
            }

            // View source: Ctrl+U.
            if (opts.disableDevtools && ctrl && key === 'u') {
                return block(e);
            }

            if (opts.disableShortcuts && ctrl) {
                // Copy / Cut / Paste / Select all / Save.
                if (['c', 'x', 'v', 'a', 's'].indexOf(key) !== -1) {
                    var t = e.target;
                    if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) {
                        // Allow inside form fields.
                        if (key === 's') {
                            return block(e);
                        }
                        return true;
                    }
                    return block(e);
                }
            }

            // Print: Ctrl+P.
            if (opts.disablePrint && ctrl && key === 'p') {
                return block(e);
            }
        }, false);
    }

    // Block printing via window.print.
    if (opts.disablePrint) {
        try {
            window.print = function () {
                showNotice(opts.customMessage);
            };
        } catch (err) { /* noop */ }

        window.addEventListener('beforeprint', function (e) {
            e.preventDefault();
            showNotice(opts.customMessage);
        });
    }

    // Basic DevTools open detection.
    if (opts.disableDevtools) {
        var devtoolsOpen = false;
        var threshold = 160;

        function checkDevtools() {
            var widthDiff = window.outerWidth - window.innerWidth;
            var heightDiff = window.outerHeight - window.innerHeight;
            var open = widthDiff > threshold || heightDiff > threshold;
            if (open && !devtoolsOpen) {
                devtoolsOpen = true;
                showNotice(opts.customMessage);
            } else if (!open) {
                devtoolsOpen = false;
            }
        }

        setInterval(checkDevtools, 1200);
    }
})();
