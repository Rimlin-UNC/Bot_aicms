# Плагины: библиотеки с GitHub

Сайт работает без CDN: политика безопасности (CSP, `core/security-headers.php`, `.htaccess`, `nginx.vhost.example`) разрешает только файлы самого сайта. Поэтому рабочие библиотеки лежат рядом с кодом в `assets/vendor/` — версия зафиксирована, лицензия приложена, обновление копирует dist-файлы из свежего пакета.

| Библиотека | Версия | Откуда | Лицензия | Файлы | Зачем |
| --- | --- | --- | --- | --- | --- |
| **Swiper** | 14.5.0 | [nolimits4web/swiper](https://github.com/nolimits4web/swiper) (npm `swiper`) | MIT | `assets/vendor/swiper/swiper-bundle.min.{css,js}`, `LICENSE` | Карусель блока «Слайдер»: перелистывание, стрелки, точки, автопрокрутка. |
| **GLightbox** | 3.3.1 | [biati-dimmu/glightbox](https://github.com/biati-dimmu/glightbox) (npm `glightbox`) | MIT | `assets/vendor/glightbox/glightbox.min.{css,js}`, `LICENSE` | Увеличение картинок блока «Галерея» по клику, листание и закрытие по Esc. |
| **CountUp.js** | 2.10.1 | [inorganik/countUp.js](https://github.com/inorganik/countUp.js) (npm `countup.js`) | MIT | `assets/vendor/countup/countUp.umd.js`, `LICENSE` | Анимация чисел блока «Цифры»: значение нарастает, когда блок появляется на экране. |
| **Lucide** | 1.89.0 | [lucide-icons/lucide](https://github.com/lucide-icons/lucide) (npm `lucide-static`) | ISC | `assets/vendor/lucide/sprite.svg`, `ICONS.txt`, `LICENSE` | SVG-спрайт значков: блок «Значок», иконки кнопок, иконка в отзывах и команде. Подмножество (список в `ICONS.txt`), 58 символов. |

Как подключается:

- `Renderer::renderSlug` добавляет `<link>`/`<script defer>` в `<head>` только на страницах, где есть соответствующий блок, и **не добавляет их в режиме правки** — редактор работает со статичной разметкой (слайды стопкой, все вкладки видны).
- Порядок в `<head>`: библиотеки идут до `app.js` темы (он тоже `defer`), поэтому `app.js` при `DOMContentLoaded` застаёт `window.Swiper`, `window.GLightbox`, `window.countUp` готовыми и запускает их.
- Иконки используются как `<svg><use href="/assets/vendor/lucide/sprite.svg#имя"></use></svg>` — символы спрайта несут атрибуты обводки, CSS им не мешает.

Что НЕ взято извне (сделано своим кодом, без зависимости):

- **Вкладки** — свой мини-скрипт в `app.js` (роль `tablist`, стрелки клавиатуры); без JS видны все панели.
- **Появление при прокрутке** — `IntersectionObserver` в `app.js` (классы `animate` панели «Вёрстка»), уважает `prefers-reduced-motion`.
- **Выпадающее меню** — CSS (`:hover`, `:focus-within`) плюс касание на телефонах в `app.js`.
- **Бегущая строка, разделители, раскладки** — чистый CSS (`assets/app.css`, `assets/layout.css`).

Обновление библиотеки:

```bash
npm pack swiper            # или glightbox, countup.js, lucide-static
tar -xzf <пакет>.tgz
cp package/dist/... assets/vendor/<имя>/   # только нужные dist-файлы + LICENSE
```

Версию в таблице выше и `?v=` (берётся из `filemtime`) обновлять вместе с файлами; после обновления — прогон `tests/BlockWidgetsTest.php` (проверяет наличие файлов, лицензий и символов спрайта).
