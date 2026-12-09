<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var \MeinSlip\Domain\Automat\Mail\Mime $mail @var int $uid @var string $ordner @var array $ordnerListe @var ?string $htmlDokument @var bool $bilder @var bool $hatFremdeBilder */
$basis = '/admin/mail/nachricht/' . $uid;
$q = static fn (array $mehr = []): string => '?' . http_build_query(['ordner' => $ordner] + $mehr);
$adressen = static fn (string $feld): string => implode(', ', array_map(
    static fn (array $a): string => $a['name'] !== '' ? $a['name'] . ' <' . $a['email'] . '>' : $a['email'],
    $mail->adressen($feld)
));
$sichtbar = [];
foreach ($mail->anhaenge as $i => $a) {
    if (!$a['inline'] || $htmlDokument === null || ($a['cid'] ?? '') === '' || stripos($mail->html, 'cid:' . $a['cid']) === false) {
        $sichtbar[$i] = $a;
    }
}
$istPapierkorb = false;
foreach ($ordnerListe as $o) {
    if ($o['name'] === $ordner && $o['rolle'] === 'papierkorb') {
        $istPapierkorb = true;
    }
}
?>
<p style="margin-top:20px"><a href="<?= e('/admin/mail' . $q()) ?>">← <?= te('automatmail.zur_liste') ?></a></p>
<h1><?= $mail->betreff() !== '' ? e($mail->betreff()) : te('automatmail.ohne_betreff') ?></h1>

<dl class="post-kopf">
  <dt><?= te('automatmail.feld_von') ?></dt><dd><?= e($adressen('from')) ?></dd>
  <dt><?= te('automatmail.feld_an') ?></dt><dd><?= e($adressen('to')) ?></dd>
  <?php if ($adressen('cc') !== ''): ?><dt><?= te('automatmail.feld_cc') ?></dt><dd><?= e($adressen('cc')) ?></dd><?php endif; ?>
  <?php if ($adressen('reply-to') !== ''): ?><dt><?= te('automatmail.feld_antwort_an') ?></dt><dd><?= e($adressen('reply-to')) ?></dd><?php endif; ?>
  <dt><?= te('automatmail.feld_datum') ?></dt><dd><?= $mail->zeit() === null ? '–' : e(Zeit::anzeigen(gmdate('Y-m-d H:i:s', $mail->zeit()))) ?></dd>
</dl>

<div class="zeile" style="margin-bottom:16px">
  <a class="knopf klein" href="<?= e('/admin/mail/neu' . $q(['art' => 'antworten', 'uid' => $uid])) ?>"><?= te('automatmail.antworten') ?></a>
  <a class="knopf klein zweit" href="<?= e('/admin/mail/neu' . $q(['art' => 'allen', 'uid' => $uid])) ?>"><?= te('automatmail.allen_antworten') ?></a>
  <a class="knopf klein zweit" href="<?= e('/admin/mail/neu' . $q(['art' => 'weiter', 'uid' => $uid])) ?>"><?= te('automatmail.weiterleiten') ?></a>
  <form method="post" action="/admin/mail/aktion" class="zeile"><?= Formularschutz::feld() ?>
    <input type="hidden" name="ordner" value="<?= e($ordner) ?>"><input type="hidden" name="uid[]" value="<?= $uid ?>">
    <input type="hidden" name="zurueck" value="<?= e($basis . $q()) ?>">
    <button class="knopf klein zweit" type="submit" name="aktion" value="ungelesen"><?= te('automatmail.als_ungelesen') ?></button>
    <button class="knopf klein zweit" type="submit" name="aktion" value="loeschen"<?= $istPapierkorb ? ' data-frage="' . te('automatmail.frage_endgueltig') . '" onclick="return confirm(this.dataset.frage)"' : '' ?>><?= te($istPapierkorb ? 'automatmail.endgueltig_loeschen' : 'automatmail.loeschen') ?></button>
  </form>
</div>

<?php if ($sichtbar !== []): ?>
<h2 class="versteckt"><?= te('automatmail.anhaenge') ?></h2>
<ul class="post-anhaenge">
  <?php foreach ($sichtbar as $i => $a): ?>
  <li><a href="<?= e($basis . '/anhang/' . $i . $q()) ?>">📎 <?= e((string) $a['name']) ?> <span class="leise">(<?= e(number_format(strlen($a['daten']) / 1024, 0, ',', '.')) ?> KB)</span></a></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>

<?php if ($htmlDokument !== null): ?>
  <?php if ($hatFremdeBilder && !$bilder): ?>
  <p class="leise"><?= te('automatmail.bilder_geblockt') ?> <a href="<?= e($basis . $q(['bilder' => '1'])) ?>"><?= te('automatmail.bilder_laden') ?></a></p>
  <?php endif; ?>
  <iframe class="post-inhalt" title="<?= te('automatmail.html_rahmen') ?>" sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" srcdoc="<?= e($htmlDokument) ?>"></iframe>
  <?php if (trim($mail->text) !== ''): ?>
  <details style="margin-top:12px"><summary><?= te('automatmail.als_text') ?></summary><pre class="post-text"><?= e($mail->text) ?></pre></details>
  <?php endif; ?>
<?php else: ?>
  <pre class="post-text"><?= e($mail->text) ?></pre>
<?php endif; ?>
