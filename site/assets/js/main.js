'use strict';

document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initLightbox();
    initGalleryFilter();
    initAccordion();
    initFaqSearch();
    initPasswordToggles();
    initPasswordStrength();
    initFormValidation();
    initConfirmButtons();
    initCharCounters();
    initTabs();
    initAlerts();
    initBackToTop();
    initCountUp();
    initCopyLink();
    initUploadPreview();
    initResponsiveTables();
    initReveal();
    initParallax();
    initCarousels();
    initCloserLook();
    initLocalNav();
});

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function initReveal() {
    const items = document.querySelectorAll('.reveal');
    if (items.length === 0) return;
    if (prefersReducedMotion.matches || !('IntersectionObserver' in window)) {
        items.forEach(function (el) { el.classList.add('is-in'); });
        return;
    }
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-in');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
    items.forEach(function (el) { observer.observe(el); });
}

function initParallax() {
    const cluster = document.querySelector('[data-hero-cluster]');
    const layers = Array.from(document.querySelectorAll('[data-parallax]'));
    if ((!cluster && layers.length === 0) || prefersReducedMotion.matches) return;
    let ticking = false;
    function update() {
        ticking = false;
        const vh = window.innerHeight;
        if (cluster) {
            const rect = cluster.getBoundingClientRect();
            const progress = Math.min(Math.max((vh - rect.top) / (vh + rect.height), 0), 1);
            const scale = 1 - Math.max(progress - 0.35, 0) * 0.1;
            const lift = Math.max(progress - 0.35, 0) * -60;
            cluster.style.transform = 'translateY(' + lift.toFixed(1) + 'px) scale(' + scale.toFixed(4) + ')';
        }
        layers.forEach(function (el) {
            const speed = parseFloat(el.dataset.parallax) || 0;
            const rect = el.getBoundingClientRect();
            if (rect.bottom < -200 || rect.top > vh + 200) return;
            const offset = (rect.top + rect.height / 2 - vh / 2) * speed * -1;
            el.style.translate = '0 ' + offset.toFixed(1) + 'px';
        });
    }
    function onScroll() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    update();
}

function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
        const track = carousel.querySelector('.carousel-track');
        const items = Array.from(track.children);
        const dots = Array.from(carousel.querySelectorAll('.dots-pill .dot'));
        const playButton = carousel.querySelector('[data-carousel-play]');
        const arrows = carousel.querySelector('[data-carousel-arrows]');
        let current = 0;
        let timer = null;

        function goTo(index) {
            current = (index + items.length) % items.length;
            const offset = items[current].offsetLeft - items[0].offsetLeft;
            track.scrollTo({ left: offset, behavior: prefersReducedMotion.matches ? 'auto' : 'smooth' });
        }
        function markActive(index) {
            current = index;
            dots.forEach(function (dot, i) {
                dot.classList.toggle('active', i === index);
                if (i === index) dot.setAttribute('aria-current', 'true');
                else dot.removeAttribute('aria-current');
            });
            if (arrows) {
                const max = track.scrollWidth - track.clientWidth - 2;
                arrows.querySelector('[data-carousel-prev]').disabled = track.scrollLeft <= 2;
                arrows.querySelector('[data-carousel-next]').disabled = track.scrollLeft >= max;
            }
        }
        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function (event) {
                event.preventDefault();
                stop();
                goTo(i);
            });
        });
        let scrollTimer = null;
        track.addEventListener('scroll', function () {
            clearTimeout(scrollTimer);
            scrollTimer = setTimeout(function () {
                const start = track.scrollLeft;
                let best = 0;
                let bestDistance = Infinity;
                items.forEach(function (item, i) {
                    const distance = Math.abs(item.offsetLeft - items[0].offsetLeft - start);
                    if (distance < bestDistance) { bestDistance = distance; best = i; }
                });
                markActive(best);
            }, 80);
        }, { passive: true });

        if (arrows) {
            arrows.hidden = false;
            const step = function (direction) {
                const width = items[0].getBoundingClientRect().width + 20;
                track.scrollBy({ left: direction * width, behavior: prefersReducedMotion.matches ? 'auto' : 'smooth' });
            };
            arrows.querySelector('[data-carousel-prev]').addEventListener('click', function () { step(-1); });
            arrows.querySelector('[data-carousel-next]').addEventListener('click', function () { step(1); });
            markActive(0);
        }

        function play() {
            if (!playButton) return;
            clearInterval(timer);
            timer = setInterval(function () { goTo(current + 1); }, 5000);
            playButton.setAttribute('aria-pressed', 'true');
            playButton.setAttribute('aria-label', 'Pause highlights');
        }
        function stop() {
            if (!playButton) return;
            clearInterval(timer);
            timer = null;
            playButton.setAttribute('aria-pressed', 'false');
            playButton.setAttribute('aria-label', 'Play highlights');
        }
        if (playButton) {
            playButton.hidden = false;
            playButton.addEventListener('click', function () {
                if (timer) stop(); else play();
            });
            track.addEventListener('pointerdown', stop);
            track.addEventListener('keydown', stop);
            if (carousel.hasAttribute('data-autoplay') && !prefersReducedMotion.matches && 'IntersectionObserver' in window) {
                let started = false;
                const watcher = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting && !started) { started = true; play(); }
                        if (!entry.isIntersecting && timer) { stop(); started = false; }
                    });
                }, { threshold: 0.5 });
                watcher.observe(track);
            } else {
                stop();
            }
        }
    });
}

function initCloserLook() {
    const box = document.querySelector('[data-closer]');
    if (!box) return;
    const image = box.querySelector('[data-closer-image]');
    const items = Array.from(box.querySelectorAll('details'));
    items.forEach(function (item) {
        item.addEventListener('toggle', function () {
            if (!item.open) return;
            items.forEach(function (other) { if (other !== item) other.open = false; });
            if (image.getAttribute('src') === item.dataset.image) return;
            image.classList.add('is-swapping');
            setTimeout(function () {
                image.src = item.dataset.image;
                image.alt = item.dataset.alt || '';
                image.classList.remove('is-swapping');
            }, prefersReducedMotion.matches ? 0 : 200);
        });
    });
}

function initLocalNav() {
    const nav = document.querySelector('[data-local-nav]');
    if (!nav) return;
    const pairs = [];
    nav.querySelectorAll('.local-links a').forEach(function (link) {
        const target = document.querySelector(link.getAttribute('href'));
        if (target) pairs.push([target, link]);
    });
    if (pairs.length === 0) return;
    let ticking = false;
    function update() {
        ticking = false;
        const line = nav.getBoundingClientRect().bottom + 40;
        let current = null;
        pairs.forEach(function (pair) {
            if (pair[0].getBoundingClientRect().top <= line) current = pair[1];
        });
        pairs.forEach(function (pair) {
            pair[1].classList.toggle('active', pair[1] === current);
            if (pair[1] === current) pair[1].setAttribute('aria-current', 'true');
            else pair[1].removeAttribute('aria-current');
        });
    }
    window.addEventListener('scroll', function () {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }, { passive: true });
    update();
}

function initMobileNav() {
    const toggle = document.querySelector('.nav-toggle');
    const header = document.querySelector('.site-header');
    if (!toggle || !header) return;
    toggle.addEventListener('click', function () {
        const open = header.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && header.classList.contains('nav-open')) {
            header.classList.remove('nav-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
        }
    });
}

function initLightbox() {
    const links = Array.from(document.querySelectorAll('[data-lightbox]'));
    if (links.length === 0) return;
    let modal = document.querySelector('[data-lightbox-modal]');
    if (!modal) {
        modal = document.createElement('div');
        modal.className = 'lightbox';
        modal.hidden = true;
        modal.setAttribute('data-lightbox-modal', '');
        modal.innerHTML = '<button type="button" class="lightbox-close" aria-label="Close">×</button>' +
            '<button type="button" class="lightbox-nav prev" aria-label="Previous image">‹</button>' +
            '<figure><img src="" alt=""><figcaption></figcaption></figure>' +
            '<button type="button" class="lightbox-nav next" aria-label="Next image">›</button>';
        document.body.appendChild(modal);
    }
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    const img = modal.querySelector('img');
    const caption = modal.querySelector('figcaption');
    let index = 0;

    function visibleLinks() {
        return links.filter(function (link) { return link.offsetParent !== null; });
    }
    function open(i) {
        const list = visibleLinks();
        if (list.length === 0) return;
        index = (i + list.length) % list.length;
        img.src = list[index].getAttribute('href');
        img.alt = list[index].dataset.caption || '';
        caption.textContent = (list[index].dataset.caption || '') + '  (' + (index + 1) + ' of ' + list.length + ')';
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        modal.querySelector('.lightbox-close').focus();
    }
    function close() {
        modal.hidden = true;
        document.body.style.overflow = '';
    }
    links.forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            open(visibleLinks().indexOf(link));
        });
    });
    modal.querySelector('.lightbox-close').addEventListener('click', close);
    modal.querySelector('.prev').addEventListener('click', function () { open(index - 1); });
    modal.querySelector('.next').addEventListener('click', function () { open(index + 1); });
    modal.addEventListener('click', function (event) { if (event.target === modal) close(); });
    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;
        if (event.key === 'Escape') close();
        else if (event.key === 'ArrowLeft') open(index - 1);
        else if (event.key === 'ArrowRight') open(index + 1);
    });
}

function initGalleryFilter() {
    const buttons = document.querySelectorAll('[data-filter]');
    const items = document.querySelectorAll('[data-gallery] .gallery-item');
    const empty = document.querySelector('[data-gallery-empty]');
    if (buttons.length === 0) return;
    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            const type = button.dataset.filter;
            let shown = 0;
            buttons.forEach(function (b) { b.classList.toggle('active', b === button); });
            items.forEach(function (item) {
                const match = type === 'all' || item.dataset.type === type;
                item.classList.toggle('hidden', !match);
                if (match) shown++;
            });
            if (empty) empty.classList.toggle('hidden', shown > 0);
        });
    });
}

function initAccordion() {
    document.querySelectorAll('[data-accordion] .accordion-heading button').forEach(function (button) {
        button.addEventListener('click', function () {
            const panel = document.getElementById(button.getAttribute('aria-controls'));
            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!expanded));
            panel.hidden = expanded;
        });
    });
}

function initFaqSearch() {
    const input = document.querySelector('[data-faq-search]');
    if (!input) return;
    const items = Array.from(document.querySelectorAll('[data-faq-item]'));
    const empty = document.querySelector('[data-faq-empty]');
    input.addEventListener('input', function () {
        const term = input.value.trim().toLowerCase();
        let matches = 0;
        items.forEach(function (item) {
            const found = term === '' || item.textContent.toLowerCase().includes(term);
            item.classList.toggle('hidden', !found);
            if (found) matches++;
        });
        empty.classList.toggle('hidden', matches > 0);
    });
}

function initPasswordToggles() {
    document.querySelectorAll('.toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = button.previousElementSibling;
            const hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            button.textContent = hidden ? 'Hide' : 'Show';
            button.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
        });
    });
}

function passwordScore(value) {
    const checks = [/.{8,}/, /[A-Z]/, /[a-z]/, /\d/, /[^A-Za-z0-9]/];
    let score = 0;
    for (const rule of checks) {
        if (rule.test(value)) score += 1;
    }
    return score;
}

function initPasswordStrength() {
    document.querySelectorAll('[data-strength]').forEach(function (input) {
        const meter = input.closest('.field').querySelector('[data-strength-meter] span');
        const colours = ['#b3261e', '#b3261e', '#ed6300', '#ed6300', '#03aa49', '#03873a'];
        input.addEventListener('input', function () {
            const score = passwordScore(input.value);
            meter.style.width = (score / 5) * 100 + '%';
            meter.style.background = colours[score];
        });
    });
}

function fieldError(field, message) {
    const wrapper = field.closest('.field') || field.parentElement;
    let error = wrapper.querySelector('.js-error');
    if (message) {
        if (!error) {
            error = document.createElement('small');
            error.className = 'error js-error';
            wrapper.appendChild(error);
        }
        error.textContent = message;
        wrapper.classList.add('invalid');
    } else if (error) {
        error.remove();
        wrapper.classList.remove('invalid');
    } else {
        wrapper.classList.remove('invalid');
    }
}

function validateField(field) {
    const value = field.type === 'checkbox' ? field.checked : field.value.trim();
    const label = (field.closest('.field') && field.closest('.field').querySelector('span')) ? field.closest('.field').querySelector('span').textContent.replace('*', '').trim() : 'This field';
    if (field.required && !value) return label + ' is required.';
    if (field.type === 'email' && value && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) return 'Please enter a valid email address.';
    if (field.minLength > 0 && value && value.length < field.minLength) return label + ' must be at least ' + field.minLength + ' characters.';
    if (field.pattern && value && !new RegExp('^(?:' + field.pattern + ')$').test(value)) return 'Please use a valid format.';
    if (field.dataset.strength !== undefined && value && passwordScore(value) < 4) return 'Use upper and lower case letters and a number.';
    if (field.dataset.match) {
        const other = field.form.querySelector('[name="' + field.dataset.match + '"]');
        if (other && value !== other.value) return 'The passwords do not match.';
    }
    return '';
}

function initFormValidation() {
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        const fields = form.querySelectorAll('input:not([type=hidden]):not([type=file]), select, textarea');
        fields.forEach(function (field) {
            field.addEventListener('blur', function () { fieldError(field, validateField(field)); });
        });
        form.addEventListener('submit', function (event) {
            let firstInvalid = null;
            fields.forEach(function (field) {
                const message = validateField(field);
                fieldError(field, message);
                if (message && !firstInvalid) firstInvalid = field;
            });
            if (firstInvalid) {
                event.preventDefault();
                event.stopImmediatePropagation();
                firstInvalid.focus();
            }
        });
    });
}

function initConfirmButtons() {
    document.querySelectorAll('[data-confirm]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (!window.confirm(button.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
}

function initCharCounters() {
    document.querySelectorAll('[data-counter]').forEach(function (area) {
        const counter = document.createElement('span');
        counter.className = 'char-counter';
        area.insertAdjacentElement('afterend', counter);
        const update = function () {
            const max = area.maxLength > 0 ? area.maxLength : 1000;
            counter.textContent = area.value.length + ' / ' + max + ' characters';
        };
        area.addEventListener('input', update);
        update();
    });
}

function initTabs() {
    const box = document.querySelector('[data-tabs]');
    if (!box) return;
    const buttons = box.querySelectorAll('[data-tab]');
    const panels = box.querySelectorAll('[data-panel]');
    function activate(name) {
        buttons.forEach(function (b) { b.setAttribute('aria-selected', String(b.dataset.tab === name)); });
        panels.forEach(function (p) { p.hidden = p.dataset.panel !== name; });
    }
    buttons.forEach(function (b) { b.addEventListener('click', function () { activate(b.dataset.tab); }); });
    const fromHash = window.location.hash.replace('#', '');
    const names = Array.from(buttons).map(function (b) { return b.dataset.tab; });
    if (box.dataset.initial) activate(box.dataset.initial);
    else if (names.indexOf(fromHash) !== -1) activate(fromHash);
}

function initAlerts() {
    document.querySelectorAll('.alert-close').forEach(function (button) {
        button.addEventListener('click', function () { button.closest('.alert').remove(); });
    });
}

function initBackToTop() {
    const button = document.querySelector('[data-back-to-top]');
    if (button) button.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
}

function initCountUp() {
    const numbers = document.querySelectorAll('[data-count]');
    if (numbers.length === 0 || !('IntersectionObserver' in window)) return;
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            const target = parseInt(el.dataset.count, 10);
            let value = 0;
            const step = Math.max(1, Math.ceil(target / 40));
            const tick = setInterval(function () {
                value = Math.min(target, value + step);
                el.textContent = value;
                if (value >= target) clearInterval(tick);
            }, 30);
            observer.unobserve(el);
        });
    });
    numbers.forEach(function (n) { observer.observe(n); });
}

function initCopyLink() {
    const button = document.querySelector('[data-copy-link]');
    if (!button) return;
    button.addEventListener('click', function () {
        const done = function () { button.textContent = 'Link copied!'; setTimeout(function () { button.textContent = 'Copy link'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(window.location.href).then(done, done);
        else done();
    });
}

function initUploadPreview() {
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        const preview = document.getElementById(input.dataset.preview);
        input.addEventListener('change', function () {
            const file = input.files[0];
            const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!file) return;
            if (file.size > 8 * 1024 * 1024) {
                fieldError(input, 'The file is larger than 8 MB.');
                input.value = '';
                return;
            }
            fieldError(input, '');
            if (preview && allowed.includes(file.type)) {
                preview.src = URL.createObjectURL(file);
                preview.hidden = false;
            }
        });
    });
}

function initResponsiveTables() {
    document.querySelectorAll('table.data-table').forEach(function (table) {
        const headers = Array.from(table.querySelectorAll('thead th')).map(function (th) { return th.textContent.trim(); });
        if (headers.length === 0) return;
        table.classList.add('stackable');
        table.querySelectorAll('tbody tr').forEach(function (row) {
            Array.from(row.children).forEach(function (cell, index) {
                if (headers[index]) cell.setAttribute('data-label', headers[index]);
            });
        });
    });
}
