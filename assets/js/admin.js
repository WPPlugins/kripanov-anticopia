/**
 * Admin UI helpers for gated settings controls.
 *
 * - Enable protection gates Protections toggles.
 * - Enable watermark gates watermark fields.
 * - Overlay and Burned modes are mutually exclusive.
 *
 * @package KripanovAnticopia
 * @since   1.4.7
 */
(function () {
    'use strict';

    function bindExclusiveModes() {
        var overlay = document.getElementById('kripanov_anticopia_watermark_overlay');
        var burned = document.getElementById('kripanov_anticopia_watermark_burned');
        if (!overlay || !burned) {
            return;
        }

        function onToggle(changed, other) {
            if (changed.checked) {
                other.checked = false;
            }
        }

        overlay.addEventListener('change', function () {
            onToggle(overlay, burned);
        });
        burned.addEventListener('change', function () {
            onToggle(burned, overlay);
        });
    }

    function bindMasterGate(deps) {
        if (!deps) {
            return;
        }
        var masterId = deps.getAttribute('data-master');
        var master = masterId ? document.getElementById(masterId) : null;
        if (!master) {
            return;
        }

        var form = master.closest('form');

        function setEnabled(on) {
            deps.classList.toggle('is-disabled', !on);
            deps.setAttribute('aria-disabled', on ? 'false' : 'true');
            deps.querySelectorAll('input, select, textarea, button').forEach(function (el) {
                el.disabled = !on;
            });
        }

        setEnabled(!!master.checked);
        master.addEventListener('change', function () {
            setEnabled(!!master.checked);
        });

        // Disabled fields are not posted; re-enable so saved values are preserved.
        if (form) {
            form.addEventListener('submit', function () {
                deps.querySelectorAll('input, select, textarea, button').forEach(function (el) {
                    el.disabled = false;
                });
            });
        }
    }

    function init() {
        bindExclusiveModes();
        document.querySelectorAll('.ka-gated-deps').forEach(bindMasterGate);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
