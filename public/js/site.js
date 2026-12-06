/*
 * Innes Eye – public website behaviour (no build step). Loaded before js/app.js (which starts Alpine),
 * so the Alpine components below are registered in time.
 *
 *   header            .ie-header: "is-scrolled" after scrolling; over a hero it turns solid after the hero
 *   [data-reveal]     fades/slides in when scrolled into view (optional style="--d:.1s" delay)
 *   [data-words]      words light up one by one as the block scrolls through the screen
 *   [data-carousel]   scroll-snap track with arrows and dots
 *   [data-video-toggle] pauses/plays the hero video
 *   Alpine: bookingSteps(config) – the step-by-step appointment request
 */
(function () {
    'use strict';
    var doc = document.documentElement;
    doc.classList.remove('no-js');
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function ready(fn) {
        if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn);
    }

    // ---------------------------------------------------------------- forms that must be sent only once
    // <form data-once data-once-label="Opening payment page…">: after the first submit the submit button is
    // disabled and relabelled, so a second tap while the server talks to Paystack cannot create a duplicate
    // booking or order. Re-enabled when the page is shown again (browser back from Paystack).
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.matches('form[data-once]') || e.defaultPrevented) return;
        if (form.getAttribute('data-sending') === '1') { e.preventDefault(); return; }
        form.setAttribute('data-sending', '1');
        var label = form.getAttribute('data-once-label') || 'Please wait…';
        form.querySelectorAll('button[type="submit"]').forEach(function (b) {
            b.setAttribute('data-once-html', b.innerHTML);
            b.setAttribute('aria-disabled', 'true');
            b.textContent = label;
            // Disable after this tick so the button's own name/value is still sent with the form.
            setTimeout(function () { b.disabled = true; }, 0);
        });
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-once][data-sending="1"]').forEach(function (form) {
            form.removeAttribute('data-sending');
            form.querySelectorAll('button[data-once-html]').forEach(function (b) {
                b.innerHTML = b.getAttribute('data-once-html');
                b.disabled = false;
                b.removeAttribute('aria-disabled');
            });
        });
    });

    ready(function () {
        // ------------------------------------------------------------ header
        var header = document.querySelector('.ie-header');
        var hero = document.querySelector('.ie-hero');
        var lastY = window.scrollY;
        function onScroll() {
            var y = window.scrollY;
            if (header) {
                var threshold = hero ? Math.max(40, hero.offsetHeight - 80) : 8;
                header.classList.toggle('is-scrolled', y > threshold);
                // Hide on scroll down, show on scroll up (not while the mobile menu is open).
                var hide = y > 400 && y > lastY + 4 && !document.body.classList.contains('ie-lock');
                if (y < lastY - 4 || y < 400) header.classList.remove('is-hidden');
                else if (hide) header.classList.add('is-hidden');
            }
            lastY = y;
            words();
        }
        window.addEventListener('scroll', onScroll, { passive: true });

        // ------------------------------------------------------------ reveal on scroll
        var revealables = document.querySelectorAll('[data-reveal]');
        if (!('IntersectionObserver' in window) || reduce) {
            revealables.forEach(function (el) { el.classList.add('is-in'); });
        } else {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-in');
                        io.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
            revealables.forEach(function (el) { io.observe(el); });
        }

        // ------------------------------------------------------------ word-by-word statement
        var wordBlocks = [];
        document.querySelectorAll('[data-words]').forEach(function (el) {
            var text = el.textContent.trim().replace(/\s+/g, ' ');
            el.setAttribute('aria-label', text);
            el.textContent = '';
            text.split(' ').forEach(function (w, i, all) {
                var span = document.createElement('span');
                span.setAttribute('aria-hidden', 'true');
                span.textContent = w + (i < all.length - 1 ? ' ' : '');
                el.appendChild(span);
            });
            el.classList.add('ie-words');
            wordBlocks.push(el);
        });
        function words() {
            wordBlocks.forEach(function (el) {
                var spans = el.children;
                if (reduce) { for (var j = 0; j < spans.length; j++) spans[j].style.setProperty('--o', 1); return; }
                var r = el.getBoundingClientRect();
                var vh = window.innerHeight;
                // 0 when the block's top reaches 85% of the screen, 1 when its bottom reaches 40%.
                var p = (vh * 0.85 - r.top) / (r.height + vh * 0.45);
                p = Math.max(0, Math.min(1, p));
                var lit = p * spans.length;
                for (var i = 0; i < spans.length; i++) {
                    var o = Math.max(0, Math.min(1, lit - i));
                    spans[i].style.setProperty('--o', (0.22 + o * 0.78).toFixed(3));
                }
            });
        }

        // ------------------------------------------------------------ carousels
        document.querySelectorAll('[data-carousel]').forEach(function (root) {
            var track = root.querySelector('[data-track]');
            var prev = root.querySelector('[data-prev]');
            var next = root.querySelector('[data-next]');
            var dots = root.querySelector('[data-dots]');
            if (!track) return;
            var items = Array.prototype.slice.call(track.children);
            var buttons = [];
            if (dots) {
                items.forEach(function (item, i) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.setAttribute('aria-label', 'Show item ' + (i + 1) + ' of ' + items.length);
                    b.addEventListener('click', function () { go(i); });
                    dots.appendChild(b);
                    buttons.push(b);
                });
            }
            function index() {
                var left = track.scrollLeft, best = 0, dist = Infinity;
                items.forEach(function (item, i) {
                    var d = Math.abs(item.offsetLeft - track.offsetLeft - left);
                    if (d < dist) { dist = d; best = i; }
                });
                return best;
            }
            function go(i) {
                i = Math.max(0, Math.min(items.length - 1, i));
                track.scrollTo({ left: items[i].offsetLeft - track.offsetLeft, behavior: reduce ? 'auto' : 'smooth' });
            }
            function update() {
                var i = index();
                buttons.forEach(function (b, j) { b.setAttribute('aria-current', j === i ? 'true' : 'false'); });
                if (prev) prev.disabled = track.scrollLeft < 4;
                if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
            }
            if (prev) prev.addEventListener('click', function () { go(index() - 1); });
            if (next) next.addEventListener('click', function () { go(index() + 1); });
            track.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
            window.addEventListener('resize', update);
            update();
        });

        // ------------------------------------------------------------ hero video
        document.querySelectorAll('[data-video-toggle]').forEach(function (btn) {
            var video = document.getElementById(btn.getAttribute('data-video-toggle'));
            if (!video) return;
            if (reduce) { video.pause(); video.removeAttribute('autoplay'); }
            function label() {
                btn.setAttribute('aria-label', video.paused ? 'Play background video' : 'Pause background video');
                btn.querySelector('[data-play]').style.display = video.paused ? '' : 'none';
                btn.querySelector('[data-pause]').style.display = video.paused ? 'none' : '';
            }
            btn.addEventListener('click', function () { if (video.paused) video.play(); else video.pause(); label(); });
            video.addEventListener('play', label);
            video.addEventListener('pause', label);
            label();
        });

        onScroll();
    });

    // ================================================================ Alpine components
    document.addEventListener('alpine:init', function () {
        var Alpine = window.Alpine;

        function iso(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        function parse(s) {
            var p = String(s).split('-');
            return new Date(+p[0], +p[1] - 1, +p[2]);
        }
        function monday(d) {
            var x = new Date(d.getFullYear(), d.getMonth(), d.getDate());
            var day = (x.getDay() + 6) % 7;
            x.setDate(x.getDate() - day);
            return x;
        }
        var DAY = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

        /**
         * Step-by-step booking: 1 branch → 2 service → 3 date & time → 4 your details.
         * The form posts the same fields as before (branch_id, service_id, requested_date, requested_time ...).
         */
        Alpine.data('bookingSteps', function (c) {
            return {
                step: c.step || 1,
                branch: c.branch ? String(c.branch) : '',
                service: c.service ? String(c.service) : '',
                date: c.date || '',
                time: c.time || '',
                branches: c.branches || [],
                services: c.services || [],
                weekStart: null,
                slots: [],
                loading: false,
                message: '',
                init: function () {
                    var self = this;
                    var start = this.date ? parse(this.date) : parse(c.minDate);
                    this.weekStart = monday(start);
                    if (this.branch && this.date) this.loadSlots(true);
                    history.replaceState({ ieStep: this.step }, '');
                    window.addEventListener('popstate', function (e) {
                        if (e.state && e.state.ieStep) self.step = e.state.ieStep;
                    });
                },
                go: function (n) {
                    this.step = n;
                    history.pushState({ ieStep: n }, '');
                    var top = document.getElementById('booking-top');
                    if (top) top.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    this.$nextTick(function () {
                        var h = document.querySelector('[data-step-title="' + n + '"]');
                        if (h) h.focus({ preventScroll: true });
                    });
                },
                back: function () { if (this.step > 1) history.back(); },
                get progress() { return (this.step / 4 * 100) + '%'; },
                get branchObj() { var b = this.branch; return this.branches.find(function (x) { return String(x.id) === b; }) || null; },
                get serviceObj() { var s = this.service; return this.services.find(function (x) { return String(x.id) === s; }) || null; },
                offered: function (id) {
                    var b = this.branchObj;
                    return !b || b.serviceIds.indexOf(Number(id)) !== -1;
                },
                chooseBranch: function (id) {
                    this.branch = String(id);
                    if (this.service && !this.offered(this.service)) this.service = '';
                    this.time = '';
                    this.slots = [];
                    if (this.date) this.loadSlots(true);
                    this.go(2);
                },
                chooseService: function (id) {
                    this.service = String(id);
                    this.go(3);
                },
                // ---- week strip
                get days() {
                    var out = [];
                    for (var i = 0; i < 7; i++) {
                        var d = new Date(this.weekStart);
                        d.setDate(d.getDate() + i);
                        out.push({ iso: iso(d), label: DAY[i], num: String(d.getDate()).padStart(2, '0'), disabled: this.dayDisabled(d) });
                    }
                    return out;
                },
                get monthLabel() {
                    var mid = new Date(this.weekStart); mid.setDate(mid.getDate() + 3);
                    return MONTHS[mid.getMonth()] + ' ' + mid.getFullYear();
                },
                get canPrev() { return monday(parse(c.minDate)) < this.weekStart; },
                get canNext() { var n = new Date(this.weekStart); n.setDate(n.getDate() + 7); return n <= parse(c.maxDate); },
                shiftWeek: function (n) { var d = new Date(this.weekStart); d.setDate(d.getDate() + 7 * n); this.weekStart = d; },
                dayDisabled: function (d) {
                    var s = iso(d);
                    if (s < c.minDate || s > c.maxDate) return true;
                    var b = this.branchObj;
                    var isoDay = ((d.getDay() + 6) % 7) + 1;
                    return !!(b && b.closed.indexOf(isoDay) !== -1);
                },
                chooseDate: function (s) { this.date = s; this.time = ''; this.loadSlots(); },
                // ---- times
                get groups() {
                    var g = [
                        { label: 'Morning', items: [] },
                        { label: 'Afternoon', items: [] },
                        { label: 'Evening', items: [] }
                    ];
                    this.slots.forEach(function (t) {
                        var h = parseInt(t.slice(0, 2), 10);
                        g[h < 12 ? 0 : (h < 17 ? 1 : 2)].items.push(t);
                    });
                    return g.filter(function (x) { return x.items.length; });
                },
                label12: function (t) {
                    var h = parseInt(t.slice(0, 2), 10), m = t.slice(3, 5);
                    return ((h % 12) || 12) + ':' + m + (h < 12 ? ' AM' : ' PM');
                },
                chooseTime: function (t) { this.time = t; this.go(4); },
                loadSlots: function (keep) {
                    var self = this;
                    if (!keep) this.time = '';
                    this.slots = [];
                    this.message = '';
                    if (!this.branch || !this.date) return;
                    this.loading = true;
                    var url = new URL(c.endpoint, window.location.origin);
                    url.searchParams.set('branch', this.branch);
                    url.searchParams.set('date', this.date);
                    fetch(url, { headers: { Accept: 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            self.slots = data.slots || [];
                            self.message = data.message || (self.slots.length ? '' : 'There are no times left on this day. Please try another day.');
                            if (keep && self.time && self.slots.indexOf(self.time) === -1) self.time = '';
                        })
                        .catch(function () { self.message = 'We could not load available times. Please try again or contact the branch.'; })
                        .finally(function () { self.loading = false; });
                },
                get dateLabel() {
                    if (!this.date) return '';
                    var d = parse(this.date);
                    return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][d.getDay()] + ' ' + d.getDate() + ' ' + MONTHS[d.getMonth()];
                }
            };
        });
    });
})();
