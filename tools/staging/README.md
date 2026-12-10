# Экспорт демо-сайта «Ямастер» в `site/` (GitHub Pages)

Каталог `site/` — статическая копия лендинга «Ямастер» (СИП-панели 2500×1250, дома под ключ), собранная **на блоках Bot_aicms**: каждая секция — обычный блок темы `default`, текст и картинки правятся в админке.

Публикация: GitHub Pages, ветка `main`, каталог `/site` (workflow `.github/workflows/pages.yml`).

## Что внутри

| Файл | Назначение |
| --- | --- |
| `build-yamaster.php` | Собирает сайт в отдельную песочницу (данные вне репозитория): установка, настройки, 8 страниц, меню, прогрев кэша. |
| `export-yamaster.sh` | Копирует `assets/cache/*.html` в `site/`, складывает нужные статические файлы в `site/assets/`, переписывает абсолютные пути в относительные, ставит `.nojekyll`. |
| `run2.mjs` | Мини-раннер PHP-WASM (когда в системе нет PHP): `node run2.mjs -- <script.php>`, `node run2.mjs -l <file>`, `node run2.mjs <Filter>`. |

## Как пересобрать

Нужен PHP 8.1+ **или** Node.js 20+ с `@php-wasm/node` и `jsdom`.

```bash
# 1. Собрать сайт (по умолчанию в /tmp/yamaster, репозиторий не трогается)
BOT_YM_DIR=/tmp/yamaster php tools/staging/build-yamaster.php
#    без системного PHP:
#    cd /tmp/phpbin && BOT_ROOT=$PWD/../.. node run2.mjs -- <repo>/tools/staging/build-yamaster.php

# 2. Выгрузить статику в site/
bash tools/staging/export-yamaster.sh

# 3. Опубликовать
git add site && git commit -m "docs: обновить статическую копию «Ямастер»" && git push
```

## Ограничения статики

- Форма заявки отправляется на `/_/lead` — на GitHub Pages этого эндпоинта нет, кнопка вернёт 404. Для живых заявок сайт нужно ставить на PHP-хостинг.
- Каталог `/admin/` и редактор в статике не работают: страницы — заранее отрендеренные HTML.
- Картинки — прямые ссылки Unsplash (`images.unsplash.com`), внешний CDN.
- Даты в кэше «зашиты» в HTML: после правки контента в админке копию надо пересобрать.

## Публикация (GitHub Pages)

Каталог `site/` лежит в ветке `main`. Включение Pages — разовая настройка в браузере: токену агента это недоступно (нет прав на создание сайта Pages):

1. <https://github.com/Rimlin-UNC/Bot_aicms/settings/pages>
2. **Build and deployment → Source: GitHub Actions**
3. Затем workflow `pages.yml` публикует `site/` при каждом пуше в `main`, который трогает `site/**` (и вручную: Actions → Deploy static site to Pages → Run workflow)

Альтернатива: **Source: Deploy from a branch** — Branch: `main`, folder: `/site` → **Save**, через минуту сайт: <https://rimlin-unc.github.io/Bot_aicms/>

## Канал обновлений (кнопка «Обновить» в «Системе»)

Сайт обновляется из адреса, который лежит на Pages рядом с самим сайтом:
`https://rimlin-unc.github.io/Bot_aicms/release.json`.

| Файл | Зачем |
| --- | --- |
| `channel-keys.php` | Ключи подписи (Ed25519 + ECDSA P-256) в `~/.config/bot_aicms`, печатает команду доверия для сайтов |
| `make-release.php` | Пакет из чистого checkout + подпись + проверка подписи и обратной распаковки |
| `publish-update.php` | `release.json` и пакет в `site/`, архив прошлых версий в `site/releases/<версия>/` |
| `verify-channel.php` | Путь сайта целиком: подпись → sha256 → распаковка → версия внутри пакета (`CHANNEL OK`) |

Порядок выпуска и разбор ошибок — [docs/ОБНОВЛЕНИЕ.md](../../docs/ОБНОВЛЕНИЕ.md).
