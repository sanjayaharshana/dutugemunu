/* Seat maps — vanilla JS, no build step.
 *
 * 1. Every [data-seatmap]: shrink seats to fit the card, zoom buttons.
 * 2. <form data-seat-form>: picking seats. Seats are plain checkboxes
 *    (name="seats[]"), so the form still submits without JavaScript; this
 *    adds the running total, the seat limit and live greying-out of seats
 *    other people book meanwhile.
 *      data-max="10"                   most seats per booking (0 = no limit)
 *      data-categories='{"3":{…}}'     ticket classes, for the summary lines
 *      data-availability-url="…"       optional JSON endpoint: {"taken": ["A-1", …]}
 * 3. <form data-seat-editor>: admin seat map editor — click seats to mark them
 *    "not for sale" or "no seat"; Shift+click changes the whole row.
 */
(function () {
    'use strict';

    var money = function (n) { return 'Rs. ' + Number(n).toLocaleString('en-US'); };

    /* 1. Fit + zoom ------------------------------------------------------- */
    document.querySelectorAll('[data-seatmap]').forEach(function (map) {
        var scroller = map.querySelector('.seatmap__scroll');
        var hall = map.querySelector('.seatmap__inner');
        var userZoomed = false;
        var seatSize = function () { return parseFloat(getComputedStyle(map).getPropertyValue('--seat')) || 26; };

        // Shrink the seats until the whole hall fits the card (never below 18px; scroll beyond that).
        var fit = function () {
            if (userZoomed || !scroller || !hall) return;
            map.style.removeProperty('--seat');
            var size = seatSize();
            while (size > 18 && hall.offsetWidth > scroller.clientWidth) {
                size -= 1;
                map.style.setProperty('--seat', size + 'px');
            }
            // Still too wide (phones): start scrolled to the middle, facing the stage.
            scroller.scrollLeft = Math.max(0, (hall.offsetWidth - scroller.clientWidth) / 2);
        };
        fit();
        var fitTimer;
        window.addEventListener('resize', function () {
            clearTimeout(fitTimer);
            fitTimer = setTimeout(fit, 150);
        });

        map.querySelectorAll('[data-zoom]').forEach(function (button) {
            button.addEventListener('click', function () {
                var next = Math.min(40, Math.max(14, seatSize() + 3 * parseInt(button.getAttribute('data-zoom'), 10)));
                userZoomed = true;
                map.style.setProperty('--seat', next + 'px');
            });
        });
    });

    /* 2. Picking seats ---------------------------------------------------- */
    document.querySelectorAll('[data-seat-form]').forEach(function (form) {
        var map = form.querySelector('[data-seatmap]');
        if (!map) return;

        var max = parseInt(form.getAttribute('data-max') || '0', 10);
        var categories = {};
        try { categories = JSON.parse(form.getAttribute('data-categories') || '{}'); } catch (e) {}

        var el = function (sel) { return form.querySelector(sel); };
        var all = function (sel) { return form.querySelectorAll(sel); };
        var chips = el('[data-summary-chips]');
        var lines = el('[data-summary-lines]');
        var empty = el('[data-summary-empty]');
        var notice = el('[data-seat-notice]');
        var bar = el('[data-summary-bar]');
        var summary = el('[data-summary]');
        var submit = el('[data-submit]');
        var summaryInView = false;
        var noticeTimer;

        var selected = function () {
            return Array.prototype.slice.call(map.querySelectorAll('input[name="seats[]"]:checked'));
        };

        var notify = function (message) {
            if (!notice) return;
            notice.textContent = message;
            notice.hidden = false;
            clearTimeout(noticeTimer);
            noticeTimer = setTimeout(function () { notice.hidden = true; }, 7000);
        };

        var updateBar = function (count) {
            if (bar) bar.classList.toggle('is-visible', count > 0 && !summaryInView);
        };

        var render = function () {
            var seats = selected();
            var total = 0;
            var groups = {};

            seats.forEach(function (input) {
                var price = Number(input.getAttribute('data-price'));
                var key = input.getAttribute('data-category');
                total += price;
                groups[key] = groups[key] || { count: 0, amount: 0 };
                groups[key].count++;
                groups[key].amount += price;
            });

            if (chips) {
                chips.innerHTML = '';
                seats.forEach(function (input) {
                    var chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'tk-chip tk-chip--' + input.getAttribute('data-tone');
                    chip.textContent = input.value;
                    chip.title = 'Remove seat ' + input.value;
                    chip.addEventListener('click', function () {
                        input.checked = false;
                        render();
                    });
                    chips.appendChild(chip);
                });
            }

            if (lines) {
                lines.innerHTML = '';
                Object.keys(categories).forEach(function (key) {
                    if (!groups[key]) return;
                    var row = document.createElement('div');
                    var dt = document.createElement('dt');
                    var dd = document.createElement('dd');
                    dt.textContent = categories[key].label + ' × ' + groups[key].count;
                    dd.textContent = money(groups[key].amount);
                    row.appendChild(dt);
                    row.appendChild(dd);
                    lines.appendChild(row);
                });
            }

            if (empty) empty.hidden = seats.length > 0;
            all('[data-summary-total]').forEach(function (n) { n.textContent = money(total); });
            all('[data-summary-count]').forEach(function (n) {
                n.textContent = seats.length === 1 ? '1 seat' : seats.length + ' seats';
            });
            // e.g. the admin's "Add booking" button, which opens the form for the chosen seats.
            all('[data-needs-seats]').forEach(function (button) { button.disabled = seats.length === 0; });
            updateBar(seats.length);
        };

        all('[data-clear-seats]').forEach(function (button) {
            button.addEventListener('click', function () {
                selected().forEach(function (input) { input.checked = false; });
                render();
            });
        });

        map.addEventListener('change', function (e) {
            var input = e.target;
            if (input.name !== 'seats[]') return;

            if (input.checked && max > 0 && selected().length > max) {
                input.checked = false;
                notify('එක් වෙන්කිරීමකින් උපරිම ආසන ' + max + 'ක් පමණි · You can select up to ' + max + ' seats in one booking.');
            }
            render();
        });

        form.addEventListener('submit', function (e) {
            if (selected().length === 0) {
                e.preventDefault();
                notify('කරුණාකර අවම වශයෙන් එක් ආසනයක් තෝරන්න · Please select at least one seat.');
                map.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            if (submit) {
                submit.disabled = true;
                submit.classList.add('is-busy');
            }
        });

        // Coming back with the browser's Back button restores the page as it was left.
        window.addEventListener('pageshow', function () {
            if (submit) {
                submit.disabled = false;
                submit.classList.remove('is-busy');
            }
            render();
        });

        // Hide the floating bar once the real summary is on screen.
        if (bar && summary && 'IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                summaryInView = entries[0].isIntersecting;
                updateBar(selected().length);
            }, { threshold: 0.15 }).observe(summary);
        }

        // Live availability.
        var url = form.getAttribute('data-availability-url');
        if (url && window.fetch) {
            var refresh = function () {
                if (document.hidden) return;
                fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (!data || !data.taken) return;
                        var lost = [];
                        data.taken.forEach(function (code) {
                            var input = map.querySelector('input[name="seats[]"][value="' + String(code).replace(/"/g, '') + '"]');
                            if (!input || input.disabled) return;
                            if (input.checked) lost.push(code);
                            input.checked = false;
                            input.disabled = true;
                            input.closest('.seat').classList.add('is-taken');
                        });
                        if (lost.length) {
                            notify('සමාවන්න — ' + lost.join(', ') + ' දැන් වෙනත් අයෙකු වෙන්කරගෙන ඇත · Sorry, ' + lost.join(', ') + ' was just booked by someone else.');
                        }
                        render();
                    })
                    .catch(function () {});
            };
            setInterval(refresh, 20000);
            document.addEventListener('visibilitychange', refresh);
        }

        // The phone rule sits in the field's pattern, so a mistyped number is caught here, without
        // reloading the page. Say what is wrong instead of the browser's "match the requested format".
        var phone = el('#phone[pattern]');
        if (phone) {
            phone.addEventListener('invalid', function () {
                if (phone.validity.patternMismatch) {
                    phone.setCustomValidity(phone.getAttribute('data-invalid-message') || '');
                }
            });
        }

        // Once a field is changed, its earlier error no longer applies.
        form.addEventListener('input', function (e) {
            var field = e.target;
            if (field.setCustomValidity) field.setCustomValidity('');
            if (field.getAttribute('aria-invalid') === 'true') {
                var message = document.getElementById(field.getAttribute('aria-describedby') || '');
                if (message) message.hidden = true;
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
            }
        });

        // When the server turned the details down, the page reloads at the top: go straight back to
        // the field to fix. Again once images have loaded and moved it, unless the visitor scrolled.
        var rejected = el('.tk-details [aria-invalid="true"]');
        if (rejected) {
            var visitorMoved = false;
            var showRejected = function () {
                var root = document.documentElement;
                var smooth = root.style.scrollBehavior;
                root.style.scrollBehavior = 'auto';
                rejected.scrollIntoView({ block: 'center' });
                root.style.scrollBehavior = smooth;
            };
            ['wheel', 'touchmove', 'keydown'].forEach(function (type) {
                window.addEventListener(type, function () { visitorMoved = true; }, { once: true, passive: true });
            });
            showRejected();
            rejected.focus({ preventScroll: true });
            window.addEventListener('load', function () {
                if (!visitorMoved) showRejected();
            });
        }

        render();
    });

    /* 3. Seat map editor (admin) ------------------------------------------ */
    document.querySelectorAll('[data-seat-editor]').forEach(function (form) {
        var blockedInput = form.querySelector('[name="blocked_seats"]');
        var hiddenInput = form.querySelector('[name="hidden_seats"]');
        var counter = form.querySelector('[data-editor-changes]');
        var read = function (input) { try { return JSON.parse(input.value || '[]'); } catch (e) { return []; } };
        var blocked = new Set(read(blockedInput));
        var hidden = new Set(read(hiddenInput));
        var changes = 0;

        var brush = function () {
            var checked = form.querySelector('[name="brush"]:checked');
            return checked ? checked.value : 'blocked';
        };

        var stateOf = function (code) {
            return hidden.has(code) ? 'hidden' : (blocked.has(code) ? 'blocked' : 'available');
        };

        var apply = function (button, state) {
            var code = button.getAttribute('data-code');
            blocked.delete(code);
            hidden.delete(code);
            if (state === 'blocked') blocked.add(code);
            if (state === 'hidden') hidden.add(code);
            button.classList.remove('is-available', 'is-blocked', 'is-hidden');
            button.classList.add('is-' + state);
        };

        form.addEventListener('click', function (e) {
            var button = e.target.closest('button[data-code]');
            if (!button) return;

            // Clicking a seat that already has the brush's state puts it back on sale.
            var next = stateOf(button.getAttribute('data-code')) === brush() ? 'available' : brush();
            var targets = e.shiftKey
                ? button.closest('.seatmap__row').querySelectorAll('button[data-code]')
                : [button];

            Array.prototype.forEach.call(targets, function (seat) { apply(seat, next); });

            blockedInput.value = JSON.stringify(Array.from(blocked));
            hiddenInput.value = JSON.stringify(Array.from(hidden));
            changes += targets.length;
            if (counter) {
                counter.textContent = changes + ' unsaved ' + (changes === 1 ? 'change' : 'changes');
                counter.hidden = false;
            }
        });

        window.addEventListener('beforeunload', function (e) {
            if (changes > 0 && !form.dataset.submitting) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        form.addEventListener('submit', function () { form.dataset.submitting = '1'; });
    });
})();
