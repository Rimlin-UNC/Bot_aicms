(function () {
    'use strict';

    // Anonymous page-view beacon: no cookies, honours Do Not Track, skipped in edit mode.
    if (!document.body.classList.contains('is-editing') && navigator.doNotTrack !== '1' && navigator.sendBeacon) {
        navigator.sendBeacon('/_/hit', JSON.stringify({ p: location.pathname }));
    }

    // Lead forms. The page itself is a static file, so the anti-spam token is fetched on load.
    document.querySelectorAll('form[data-lead]').forEach(function (form) {
        var status = form.querySelector('.form-status');
        var tokenField = form.querySelector('input[name="token"]');
        fetch('/_/token', { cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (d) { tokenField.value = d.token; })
            .catch(function () {});

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            status.className = 'form-status';
            status.textContent = '';
            var body = {};
            var known = ['name', 'phone', 'message', 'consent', 'token', 'website_hp', 'page'];
            var extra = [];
            new FormData(form).forEach(function (value, key) {
                if (known.indexOf(key) >= 0) { body[key] = value; }
                else if (String(value).trim() !== '') {
                    var field = form.elements[key];
                    var label = (field && (field.dataset.label || field.placeholder)) || key;
                    extra.push(label + ': ' + value);
                }
            });
            if (extra.length) { body.message = (body.message ? body.message + '\n' : '') + extra.join('\n'); }
            body.page = form.dataset.page || '';
            fetch('/_/lead', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
              .then(function (res) {
                  if (res.ok) {
                      form.reset();
                      status.textContent = form.dataset.success;
                      fetch('/_/token', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) { tokenField.value = d.token; });
                  } else {
                      status.className = 'form-status error';
                      status.textContent = res.data.error || 'Не удалось отправить, попробуйте позже.';
                  }
              })
              .catch(function () {
                  status.className = 'form-status error';
                  status.textContent = 'Нет связи, попробуйте позже.';
              });
        });
    });

    // ---- Виджеты страницы -------------------------------------------------------------------
    // В режиме правки ничего не включается: вкладки показаны все, слайды стопкой, числа уже на месте —
    // редактор работает со статичной разметкой (vendor-скрипты в edit mode не подключаются).

    if (!document.body.classList.contains('is-editing')) {
        // Вкладки: role=tablist, стрелки клавиатуры, без JS видны все панели.
        document.querySelectorAll('[data-ba-tabs]').forEach(function (root) {
            var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
            var panels = Array.prototype.slice.call(root.querySelectorAll('[role="tabpanel"]'));
            if (!tabs.length) { return; }
            root.classList.add('js');
            var select = function (i) {
                tabs.forEach(function (tab, j) {
                    tab.setAttribute('aria-selected', j === i ? 'true' : 'false');
                    tab.tabIndex = j === i ? 0 : -1;
                });
                panels.forEach(function (panel, j) { panel.classList.toggle('on', j === i); });
            };
            tabs.forEach(function (tab, i) {
                tab.addEventListener('click', function () { select(i); });
                tab.addEventListener('keydown', function (e) {
                    var dir = e.key === 'ArrowRight' ? 1 : (e.key === 'ArrowLeft' ? -1 : 0);
                    if (!dir) { return; }
                    e.preventDefault();
                    var next = (i + dir + tabs.length) % tabs.length;
                    select(next);
                    tabs[next].focus();
                });
            });
            select(0);
        });

        // Слайдер (vendor: assets/vendor/swiper, подключается Renderer только на страницах с блоком).
        if (window.Swiper) {
            document.querySelectorAll('[data-ba-slider]').forEach(function (el) {
                var slides = el.querySelectorAll('.swiper-slide').length;
                if (slides < 2) { return; }
                var interval = parseInt(el.dataset.interval, 10) || 5;
                new window.Swiper(el, {
                    loop: true,
                    autoplay: el.dataset.autoplay === '1' ? { delay: interval * 1000, disableOnInteraction: false } : false,
                    navigation: el.dataset.arrows === '1' ? {
                        nextEl: el.querySelector('.swiper-button-next'),
                        prevEl: el.querySelector('.swiper-button-prev')
                    } : false,
                    pagination: el.dataset.dots === '1' ? { el: el.querySelector('.swiper-pagination'), clickable: true } : false,
                    a11y: { prevSlideMessage: 'Предыдущий слайд', nextSlideMessage: 'Следующий слайд' }
                });
            });
        }

        // Галерея (vendor: assets/vendor/glightbox).
        if (window.GLightbox) {
            window.GLightbox({ selector: '.gal-item', touchNavigation: true, loop: true });
        }

        // Счётчики: число нарастает, когда блок появляется (vendor: assets/vendor/countup).
        if (window.countUp && 'IntersectionObserver' in window) {
            var counterObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) { return; }
                    counterObserver.unobserve(entry.target);
                    var target = parseInt(entry.target.dataset.count, 10) || 0;
                    var counter = new window.countUp.CountUp(entry.target, target, { separator: ' ', duration: 1.6 });
                    if (!counter.error) { counter.start(); }
                });
            }, { threshold: 0.4 });
            document.querySelectorAll('.ba-count').forEach(function (el) { counterObserver.observe(el); });
        }

        // Калькулятор: площадь × (толщина + выбранные услуги). Сумма в HTML уже посчитана на сервере,
        // здесь пересчёт на каждый ввод; строки разбираются через textContent (CSP, чужие данные не в разметку).
        document.querySelectorAll('[data-ba-calc]').forEach(function (root) {
            var areaInput = root.querySelector('[data-calc-area]');
            var areaOut = root.querySelector('[data-calc-area-out]');
            var totalEl = root.querySelector('[data-calc-total]');
            var breakdown = root.querySelector('[data-calc-breakdown]');
            if (!areaInput || !totalEl || !breakdown) { return; }
            var fmt = function (n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); };
            var recalc = function () {
                var area = parseInt(areaInput.value, 10) || 0;
                if (areaOut) { areaOut.textContent = String(area); }
                var rate = root.querySelector('input[type="radio"]:checked');
                var ratePrice = rate ? parseInt(rate.value, 10) || 0 : 0;
                var rateLabel = rate ? rate.getAttribute('data-label') || '' : '';
                var rows = [{ name: 'Домокомплект (' + area + ' м² × ' + rateLabel + ')', sum: area * ratePrice }];
                var total = area * ratePrice;
                root.querySelectorAll('input[type="checkbox"]:checked').forEach(function (box) {
                    var sum = area * (parseInt(box.value, 10) || 0);
                    total += sum;
                    rows.push({ name: box.getAttribute('data-name') || '', sum: sum });
                });
                totalEl.textContent = fmt(total);
                while (breakdown.firstChild) { breakdown.removeChild(breakdown.firstChild); }
                rows.forEach(function (row) {
                    var li = document.createElement('li');
                    var span = document.createElement('span');
                    span.textContent = row.name;
                    var b = document.createElement('b');
                    b.textContent = fmt(row.sum) + ' \u20bd';
                    li.appendChild(span);
                    li.appendChild(b);
                    breakdown.appendChild(li);
                });
            };
            areaInput.addEventListener('input', recalc);
            root.addEventListener('change', recalc);
        });

        // Появление блока при прокрутке (классы animate из панели «Вёрстка», assets/layout.css).
        if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var animated = document.querySelectorAll('.ba-anim-fade, .ba-anim-rise, .ba-anim-zoom');
            if (animated.length) {
                var revealObserver = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('ba-in');
                            revealObserver.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
                animated.forEach(function (el) {
                    el.classList.add('ba-armed');
                    revealObserver.observe(el);
                });
            }
        }

        // Подпункты меню на сенсорных экранах: первое касание открывает список, второе ведёт по ссылке.
        if (window.matchMedia('(hover: none)').matches) {
            document.querySelectorAll('.nav-item.has-kids > .nav-parent').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    var item = link.parentElement;
                    if (item.classList.contains('open')) { return; }
                    e.preventDefault();
                    document.querySelectorAll('.nav-item.open').forEach(function (open) {
                        if (open !== item) {
                            open.classList.remove('open');
                            var parent = open.querySelector('.nav-parent');
                            if (parent) { parent.setAttribute('aria-expanded', 'false'); }
                        }
                    });
                    item.classList.add('open');
                    link.setAttribute('aria-expanded', 'true');
                });
            });
            document.addEventListener('click', function (e) {
                if (e.target.closest && e.target.closest('.nav-item')) { return; }
                document.querySelectorAll('.nav-item.open').forEach(function (open) {
                    open.classList.remove('open');
                    var parent = open.querySelector('.nav-parent');
                    if (parent) { parent.setAttribute('aria-expanded', 'false'); }
                });
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('.nav-item.open').forEach(function (open) {
                        open.classList.remove('open');
                        var parent = open.querySelector('.nav-parent');
                        if (parent) { parent.setAttribute('aria-expanded', 'false'); }
                    });
                }
            });
        }
    }
}());
