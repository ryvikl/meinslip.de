<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $ordnerListe @var string $ordner @var ?array $aktuell @var string $suche @var array $liste @var string $absender */
$rolle = $aktuell['rolle'] ?? null;
$hier = '/admin/mail?' . http_build_query(['ordner' => $ordner, 'seite' => $liste['seite'], 'suche' => $suche]);
$link = static fn (array $mehr): string => '/admin/mail?' . http_build_query(['ordner' => $ordner] + $mehr);
?>
<div class="zeile" style="justify-content:space-between;margin-top:24px">
  <h1 style="margin:0"><?= e((string) ($aktuell['anzeige'] ?? $ordner)) ?></h1>
  <div class="zeile">
    <a class="knopf klein zweit" href="/admin/mail/signaturen"><?= te('automatmail.signaturen') ?></a>
    <a class="knopf klein" href="/admin/mail/neu"><?= te('automatmail.schreiben') ?></a>
  </div>
</div>
<p class="leise"><?= te('automatmail.absender_info', ['absender' => $absender]) ?></p>

<div class="post">
  <nav aria-label="<?= te('automatmail.postfach') ?>">
    <ul class="post-ordner">
      <?php foreach ($ordnerListe as $o): ?>
      <li><a href="<?= e('/admin/mail?' . http_build_query(['ordner' => $o['name']])) ?>"<?= $o['name'] === $ordner ? ' aria-current="page"' : '' ?>>
        <span><?= e((string) $o['anzeige']) ?></span>
        <?php if (($o['ungelesen'] ?? 0) > 0 && $o['rolle'] !== 'papierkorb' && $o['rolle'] !== 'gesendet'): ?><span class="zahl-klein"><?= (int) $o['ungelesen'] ?></span><?php endif; ?>
      </a></li>
      <?php endforeach; ?>
    </ul>
  </nav>

  <section>
    <form method="get" action="/admin/mail" class="post-leiste" role="search">
      <input type="hidden" name="ordner" value="<?= e($ordner) ?>">
      <label for="suche" class="versteckt"><?= te('automatmail.suchen') ?></label>
      <input id="suche" type="search" name="suche" value="<?= e($suche) ?>" placeholder="<?= te('automatmail.suche_platzhalter') ?>">
      <button class="knopf klein zweit" type="submit"><?= te('automatmail.suchen') ?></button>
    </form>
    <?php if ($suche !== ''): ?>
    <p class="leise"><?= te('automatmail.suche_treffer', ['anzahl' => (string) $liste['gesamt'], 'suche' => $suche]) ?> · <a href="<?= e($link([])) ?>"><?= te('automatmail.suche_zuruecksetzen') ?></a></p>
    <?php endif; ?>

    <form method="post" action="/admin/mail/aktion" id="auswahl">
      <?= Formularschutz::feld() ?>
      <input type="hidden" name="ordner" value="<?= e($ordner) ?>">
      <input type="hidden" name="zurueck" value="<?= e($hier) ?>">
      <div class="post-leiste">
        <label class="versteckt" for="aktion"><?= te('automatmail.auswahl') ?></label>
        <select id="aktion" name="aktion">
          <option value="gelesen"><?= te('automatmail.als_gelesen') ?></option>
          <option value="ungelesen"><?= te('automatmail.als_ungelesen') ?></option>
          <option value="markieren"><?= te('automatmail.markieren') ?></option>
          <option value="entmarkieren"><?= te('automatmail.entmarkieren') ?></option>
          <?php if ($rolle !== 'spam'): ?><option value="spam"><?= te('automatmail.ist_spam') ?></option><?php endif; ?>
          <option value="verschieben"><?= te('automatmail.verschieben_nach') ?></option>
        </select>
        <label class="versteckt" for="ziel"><?= te('automatmail.verschieben') ?></label>
        <select id="ziel" name="ziel">
          <?php foreach ($ordnerListe as $o): if ($o['name'] === $ordner) { continue; } ?>
          <option value="<?= e((string) $o['name']) ?>"><?= e((string) $o['anzeige']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="knopf klein zweit" type="submit"><?= te('automatmail.auswahl') ?></button>
        <button class="knopf klein zweit" type="submit" name="aktion" value="loeschen"<?= $rolle === 'papierkorb' ? ' data-frage="' . te('automatmail.frage_endgueltig') . '" onclick="return confirm(this.dataset.frage)"' : '' ?>><?= te($rolle === 'papierkorb' ? 'automatmail.endgueltig_loeschen' : 'automatmail.loeschen') ?></button>
      </div>

      <ul class="post-liste">
        <?php foreach ($liste['eintraege'] as $m): ?>
        <li class="<?= $m['gelesen'] ? '' : 'neu' ?>">
          <input type="checkbox" name="uid[]" value="<?= (int) $m['uid'] ?>" aria-label="<?= te('automatmail.auswahl') ?>">
          <a href="<?= e('/admin/mail/nachricht/' . (int) $m['uid'] . '?' . http_build_query(['ordner' => $ordner])) ?>">
            <span class="wer"><?= e((string) (in_array($rolle, ['gesendet', 'entwuerfe'], true) ? $m['an'] : $m['von'])) ?: '–' ?><?php if (!$m['gelesen']): ?><span class="versteckt"> (<?= te('automatmail.ungelesen') ?>)</span><?php endif; ?></span>
            <span class="was"><?= $m['betreff'] !== '' ? e((string) $m['betreff']) : te('automatmail.ohne_betreff') ?></span>
          </a>
          <span class="wann">
            <?= $m['zeit'] === null ? '' : e(Zeit::anzeigen(gmdate('Y-m-d H:i:s', (int) $m['zeit']))) ?><br>
            <?php if ($m['markiert']): ?><span class="zeichen" title="<?= te('automatmail.markiert') ?>">★</span><?php endif; ?>
            <?php if ($m['beantwortet']): ?><span class="zeichen" title="<?= te('automatmail.beantwortet') ?>">↩</span><?php endif; ?>
            <?php if ($m['anhang']): ?><span class="zeichen" title="<?= te('automatmail.anhang') ?>">📎</span><?php endif; ?>
          </span>
        </li>
        <?php endforeach; ?>
        <?php if ($liste['eintraege'] === []): ?><li style="display:block" class="leise"><?= te('automatmail.leer') ?></li><?php endif; ?>
      </ul>
    </form>

    <div class="post-blaettern">
      <span><?php if ($liste['seite'] > 1): ?><a href="<?= e($link(['seite' => $liste['seite'] - 1, 'suche' => $suche])) ?>">← <?= te('automatmail.zurueck') ?></a><?php endif; ?></span>
      <span class="leise"><?= te('automatmail.seite_von', ['nr' => (string) $liste['seite'], 'gesamt' => (string) $liste['seiten']]) ?></span>
      <span><?php if ($liste['seite'] < $liste['seiten']): ?><a href="<?= e($link(['seite' => $liste['seite'] + 1, 'suche' => $suche])) ?>"><?= te('automatmail.weiter') ?> →</a><?php endif; ?></span>
    </div>

    <?php if ($rolle === 'papierkorb' && $liste['gesamt'] > 0): ?>
    <form method="post" action="/admin/mail/papierkorb-leeren" style="margin-top:18px"><?= Formularschutz::feld() ?>
      <button class="knopf klein zweit" type="submit" data-frage="<?= te('automatmail.frage_papierkorb') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatmail.papierkorb_leeren') ?></button>
    </form>
    <?php endif; ?>
  </section>
</div>
