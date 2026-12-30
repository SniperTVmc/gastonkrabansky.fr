<?php
    if (!easterEnabled()) {
        $page_not_found = true;
 return;
    }

    $page_seo_key = 'firefly';
    $page_styles = ['/assets/css/easter.css'];

    $settings = easterSettings();
    $journal = easterLoadJournal();

    $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

    $rich = static function ($text) use ($e): string {
 $t = $e($text);
        $t = preg_replace_callback('/~~(.+?)~~/su', static function (array $m): string {
     $v = (crc32($m[1]) % 2 === 0)
         ? ['M0 6.5 C14 3.6 24 7.8 38 5.2 S64 6.8 78 4.4 S94 5.4 101 3.2', 'M4 3.8 C22 6.6 44 3.4 64 5.6 S90 4 99 6.2']
  : ['M0 3.4 C16 5.8 30 2.8 46 5 S72 3.6 86 5.8 S98 5 102 6.6', 'M2 6.4 C24 4 46 6.8 68 4.2 S92 5.4 99 3.6'];
     return '<span class="x-out">' . $m[1]
         . '<svg class="x-line" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
  . '<path d="' . $v[0] . '"/><path d="' . $v[1] . '"/></svg></span>';
        }, $t);
 $t = preg_replace('/\*\*(.+?)\*\*/su', '<strong class="ul">$1</strong>', $t);
        return (string) $t;
    };
?>

<main class="egg no-js" id="egg" data-mode="double" data-sound="off" data-volume="<?= $e(round($settings['volume'] / 100, 2)) ?>" data-parallax="<?= $settings['parallax'] ? 'on' : 'off' ?>">

    <div class="stage" aria-hidden="true">
        <div class="scene-layer scene-far" data-depth="10"></div>
 <div class="scene-layer scene-mid" data-depth="22"></div>
 <div class="scene-fog"></div>
 <div class="scene-layer scene-near" data-depth="40"></div>
        <div class="scene-overlay"></div>
    </div>

    <section class="journal-stage" id="journal" aria-label="<?= $e($journal['title']) ?>">
        <div class="book-wrap" id="book-wrap">
     <div class="book" id="book" data-state="start"></div>
        </div>

 <div class="egg-controls">
     <button type="button" class="egg-ctl" id="egg-prev" aria-label="Page précédente"><i class="fas fa-chevron-left"></i></button>
     <span id="egg-label" aria-live="polite">Couverture</span>
     <button type="button" class="egg-ctl" id="egg-next" aria-label="Page suivante"><i class="fas fa-chevron-right"></i></button>
        </div>
    </section>

    <?php if ($settings['ambient_fireflies']): ?>
        <canvas id="egg-canvas" aria-hidden="true"></canvas>
    <?php endif; ?>

    <a href="/" class="egg-ctl egg-home" aria-label="Retour au portfolio" title="Retour au portfolio"><i class="fas fa-house"></i></a>

    <?php if ($settings['sound']): ?>
        <button type="button" class="egg-mute" id="egg-sound" aria-pressed="false" aria-label="Couper ou remettre le son" title="Son (touche M)">
     <i class="fas fa-volume-high"></i><span>Son</span>
        </button>
 <p class="egg-hint" id="egg-hint" hidden>Ouvre le journal pour lancer l'ambiance sonore</p>
    <?php endif; ?>

    <div id="journal-source">
 <article class="jp jp-cover" data-type="cover">
     <h2><?= $e($journal['title']) ?></h2>
 </article>

        <?php foreach ($journal['pages'] as $i => $page):
     $type = $page['type'];
        ?>
     <article class="jp jp-<?= $e($type) ?>" data-type="<?= $e($type) ?>">
  <?php if ($type === 'tattoo'): ?>
      <span class="page-tattoo" aria-hidden="true"></span>
         <?php endif; ?>

         <?php if (!empty($page['date']) || !empty($page['title'])): ?>
      <header class="jp-head">
   <?php if (!empty($page['date'])): ?><span class="jp-date"><?= $e($page['date']) ?></span><?php endif; ?>
          <?php if (!empty($page['title'])): ?><h2><?= $e($page['title']) ?></h2><?php endif; ?>
      </header>
  <?php endif; ?>

  <?php foreach (($page['body'] ?? []) as $paragraph): ?>
      <?php if ($paragraph === ''): ?>
   <p class="jp-gap" aria-hidden="true"></p>
      <?php else: ?>
          <p><?= $rich($paragraph) ?></p>
      <?php endif; ?>
  <?php endforeach; ?>

         <?php if (!empty($page['list'])): ?>
      <ul class="jp-list">
          <?php foreach ($page['list'] as $item):
       $state = '';
       if (str_starts_with($item, '[x] ')) { $state = 'done'; $item = substr($item, 4); }
       elseif (str_starts_with($item, '[ ] ')) { $state = 'todo'; $item = substr($item, 4); }
          ?>
       <li<?= $state !== '' ? ' class="' . $state . '"' : '' ?>><?= $rich($item) ?></li>
          <?php endforeach; ?>
      </ul>
  <?php endif; ?>

  <?php if (!empty($page['note'])): ?>
      <p class="jp-note"><?= $rich($page['note']) ?></p>
         <?php endif; ?>

         <?php if ($type !== 'empty'): ?>
      <span class="jp-no" aria-hidden="true"><?= (int) $i + 1 ?></span>
         <?php endif; ?>
     </article>
        <?php endforeach; ?>

 <article class="jp jp-back" data-type="back">
     <span class="back-logo-wrap" aria-hidden="true"><span class="back-logo"></span></span>
        </article>
    </div>

    <?php if ($settings['sound']): ?>
 <audio id="egg-audio" src="/assets/audio/ambient.mp3" loop preload="auto"></audio>
    <?php endif; ?>
</main>

<script src="/assets/js/easter.js?v=<?= @filemtime(__DIR__ . '/../assets/js/easter.js') ?: 1 ?>" defer></script>
