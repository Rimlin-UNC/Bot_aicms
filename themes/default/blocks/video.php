<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
<?php
$provider = (string)($data['provider'] ?? 'youtube');
$url = (string)($data['url'] ?? '');
$ratio = in_array((string)($data['ratio'] ?? ''), ['4:3', '1:1'], true) ? (string)$data['ratio'] : '16:9';
$src = '';
if ($provider === 'youtube' && preg_match('~(?:youtu\.be/|[?&]v=|/shorts/)([A-Za-z0-9_-]{6,})~', $url, $m) === 1) {
    $src = 'https://www.youtube-nocookie.com/embed/' . $m[1];
} elseif ($provider === 'vimeo' && preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m) === 1) {
    $src = 'https://player.vimeo.com/video/' . $m[1];
} elseif ($provider === 'embed' && preg_match('~^https?://[^\s]+$~', $url) === 1) {
    $src = $url;
}
?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if ($src !== ''): ?>
                <div class="ba-video ratio-<?= str_replace(':', '-', ba_e($ratio)) ?>">
                    <iframe src="<?= ba_e($src) ?>" title="<?= ba_e(($data['title'] ?? '') !== '' ? (string)$data['title'] : 'Видео') ?>"
                            loading="lazy" allowfullscreen
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                </div>
<?php elseif ($editing): ?>
                <div class="notice">Ссылка на видео не распознана: проверьте адрес в настройках блока.</div>
<?php endif; ?>
            </div>
        </section>
