<?php
use MeinSlip\Domain\Automat\ApiSchluessel;
use MeinSlip\Http\Formularschutz;
/** @var bool $mitShop @var list<array<string,mixed>> $schluessel @var ?string $neu @var string $basis @var ?array $meldung */
$beispiel = $neu ?? 'msk_…';
?>
<p><a href="<?= $mitShop ? '/mein-bereich/einstellungen' : '/konto' ?>">← <?= te($mitShop ? 'automatprofil.einstellungen' : 'automatapi.zum_konto') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatapi.titel') ?></h1><p class="leise"><?= te('automatapi.unterzeile') ?></p></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>

<?php if (!$mitShop): ?>
<section class="abschnitt">
  <div class="karte">
    <p><?= te('automatapi.ohne_shop') ?></p>
    <div class="knoepfe"><a class="knopf" href="/konto#verkaufen"><?= te('automatshop.eroeffnen_knopf') ?></a></div>
  </div>
</section>
<?php else: ?>

<?php if ($neu !== null): ?>
<section class="abschnitt" id="neu">
  <h2><?= te('automatapi.neu_titel') ?></h2>
  <div class="karte">
    <p><strong><?= te('automatapi.neu_warnung') ?></strong></p>
    <p class="leise"><?= te('automatapi.neu_adresse') ?></p>
    <pre class="code" tabindex="0"><?= e($basis . '/mcp/' . $neu) ?></pre>
    <p class="leise"><?= te('automatapi.neu_schluessel') ?></p>
    <pre class="code" tabindex="0"><?= e($neu) ?></pre>
  </div>
</section>
<?php endif; ?>

<section class="abschnitt" id="anlegen">
  <h2><?= te('automatapi.anlegen_titel') ?></h2>
  <form method="post" action="/mein-bereich/verbindungen" class="karte">
    <?= Formularschutz::feld() ?>
    <label for="name"><?= te('automatapi.name') ?> <span class="leise"><?= te('automatapi.name_hinweis') ?></span></label>
    <input id="name" name="name" type="text" maxlength="60" required placeholder="<?= te('automatapi.name_beispiel') ?>">
    <div class="knoepfe"><button class="knopf" type="submit"><?= te('automatapi.anlegen_knopf') ?></button></div>
    <p class="leise"><?= te('automatapi.anlegen_hinweis', ['anzahl' => (string) ApiSchluessel::MAX_JE_SHOP]) ?></p>
  </form>
</section>

<?php if ($schluessel !== []): ?>
<section class="abschnitt" id="liste">
  <h2><?= te('automatapi.liste_titel') ?></h2>
  <ul class="blockliste karte">
    <?php foreach ($schluessel as $s): ?>
    <li><span><strong><?= e((string) $s['name']) ?></strong><br><span class="leise"><?= e((string) $s['anfang']) ?>… · <?= $s['zuletzt_benutzt_am'] === null ? te('automatapi.nie_benutzt') : te('automatapi.zuletzt', ['wann' => date('d.m.Y', (int) strtotime((string) $s['zuletzt_benutzt_am'] . ' UTC'))]) ?></span></span>
      <form method="post" action="/mein-bereich/verbindungen/<?= (int) $s['id'] ?>/loeschen"><?= Formularschutz::feld() ?>
        <button class="knopf klein zweit" type="submit"><?= te('automatapi.trennen') ?></button></form></li>
    <?php endforeach; ?>
  </ul>
  <p class="leise"><?= te('automatapi.trennen_hinweis') ?></p>
</section>
<?php endif; ?>

<section class="abschnitt" id="chatgpt">
  <h2><?= te('automatapi.chatgpt_titel') ?></h2>
  <div class="karte">
    <p><?= te('automatapi.chatgpt_text') ?></p>
    <ol class="anleitung">
      <li><?= te('automatapi.chatgpt_1') ?></li>
      <li><?= te('automatapi.chatgpt_2') ?></li>
      <li><?= te('automatapi.chatgpt_3') ?></li>
      <li><?= te('automatapi.chatgpt_4') ?></li>
    </ol>
    <p class="leise"><?= te('automatapi.chatgpt_hinweis') ?></p>
  </div>
</section>

<section class="abschnitt" id="claude">
  <h2><?= te('automatapi.claude_titel') ?></h2>
  <div class="karte">
    <ol class="anleitung">
      <li><?= te('automatapi.claude_1') ?></li>
      <li><?= te('automatapi.claude_2') ?></li>
      <li><?= te('automatapi.claude_3') ?></li>
    </ol>
    <p class="leise"><?= te('automatapi.andere') ?></p>
    <pre class="code" tabindex="0"><?= e($basis . "/mcp\nAuthorization: Bearer " . $beispiel) ?></pre>
  </div>
</section>

<section class="abschnitt" id="kann">
  <h2><?= te('automatapi.kann_titel') ?></h2>
  <div class="karte">
    <ul class="werkzeugliste">
      <?php foreach (['shop_anzeigen', 'artikel_auflisten', 'artikel_anlegen', 'artikel_aendern', 'beitrag_anlegen'] as $w): ?>
      <li><code><?= e($w) ?></code><br><span class="leise"><?= te('automatapi.w_' . $w) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="leise"><?= te('automatapi.kann_hinweis') ?></p>
  </div>
</section>

<section class="abschnitt" id="api">
  <h2><?= te('automatapi.api_titel') ?></h2>
  <div class="karte">
    <p><?= te('automatapi.api_text') ?></p>
    <ul class="werkzeugliste">
      <li><code>GET /api/v1/ich</code><br><span class="leise"><?= te('automatapi.w_shop_anzeigen') ?></span></li>
      <li><code>GET /api/v1/artikel</code><br><span class="leise"><?= te('automatapi.w_artikel_auflisten') ?></span></li>
      <li><code>POST /api/v1/artikel</code><br><span class="leise"><?= te('automatapi.w_artikel_anlegen') ?></span></li>
      <li><code>POST /api/v1/artikel/{id}</code><br><span class="leise"><?= te('automatapi.w_artikel_aendern') ?></span></li>
      <li><code>POST /api/v1/beitraege</code><br><span class="leise"><?= te('automatapi.w_beitrag_anlegen') ?></span></li>
    </ul>
    <p class="leise"><?= te('automatapi.api_beispiel') ?></p>
    <pre class="code" tabindex="0">curl <?= e($basis) ?>/api/v1/artikel \
  -H "Authorization: Bearer <?= e($beispiel) ?>" \
  -H "Content-Type: application/json" \
  -d '{"titel":"Schwarzer Spitzenslip","preis":"35","kategorie":"slips","status":"entwurf"}'</pre>
    <p class="leise"><?= te('automatapi.api_felder') ?></p>
  </div>
</section>
<?php endif; ?>
