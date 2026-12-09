<?php use MeinSlip\Http\Formularschutz; /** @var ?array $anbieterin @var string $token @var ?string $fehler */ ?>
<?php if ($anbieterin === null): ?>
<section class="nachricht-kopf"><h1><?= te('automatbereich.link_abgelaufen') ?></h1></section>
<p><?= te('automatbereich.link_abgelaufen_text') ?></p>
<p><a href="/mein-bereich/anmelden"><?= te('automatbereich.zur_anmeldung') ?></a></p>
<?php else: ?>
<section class="nachricht-kopf">
  <div class="vorzeile"><?= te('automatbereich.fuer_anbieterinnen') ?></div>
  <h1><?= te('automatbereich.willkommen', ['name' => (string) $anbieterin['pseudonym']]) ?></h1>
  <p class="leise"><?= te('automatbereich.passwort_waehlen') ?> <strong><?= e((string) $anbieterin['email']) ?></strong></p>
</section>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/mein-bereich/einladung/<?= e($token) ?>" class="karte">
  <?= Formularschutz::feld() ?>
  <input type="email" name="email" autocomplete="username" value="<?= e((string) $anbieterin['email']) ?>" hidden>
  <label for="passwort"><?= te('automatbereich.neues_passwort') ?> <span class="leise"><?= te('automatbereich.min_zeichen') ?></span></label>
  <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="10" required>
  <label for="passwort2"><?= te('automatbereich.wiederholen') ?></label>
  <input id="passwort2" name="passwort2" type="password" autocomplete="new-password" minlength="10" required>
  <div class="knoepfe"><button class="knopf" type="submit"><?= te('automatbereich.zugang_einrichten') ?></button></div>
</form>
<?php endif; ?>
