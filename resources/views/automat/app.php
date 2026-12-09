<?php /** Installieren als App: Knopf, wo der Browser ihn erlaubt, sonst Anleitung. */ ?>
<section class="einbau-seite">
  <img class="einbau-seite__symbol" src="/assets/symbole/icon-192.png" width="96" height="96" alt="">
  <h1><?= te('automatapp.kopf') ?></h1>
  <p class="einbau-seite__unter"><?= te('automatapp.unter') ?></p>
  <p><button type="button" class="pille" data-installieren hidden><?= te('automatapp.installieren') ?></button></p>
  <p class="einbau-seite__stand" data-app-laeuft hidden><?= te('automatapp.laeuft') ?></p>
  <p class="einbau-seite__stand" data-app-ist-da hidden><?= te('automatapp.ist_da') ?></p>

  <div class="einbau-wege">
    <article class="karte" data-weg="apple">
      <h2><?= te('automatapp.iphone') ?></h2>
      <ol>
        <li><?= te('automatapp.iphone_1') ?></li>
        <li><?= te('automatapp.iphone_2') ?></li>
        <li><?= te('automatapp.iphone_3') ?></li>
      </ol>
    </article>
    <article class="karte" data-weg="android">
      <h2><?= te('automatapp.android') ?></h2>
      <ol>
        <li><?= te('automatapp.android_1') ?></li>
        <li><?= te('automatapp.android_2') ?></li>
        <li><?= te('automatapp.android_3') ?></li>
      </ol>
    </article>
    <article class="karte" data-weg="rechner">
      <h2><?= te('automatapp.rechner') ?></h2>
      <p><?= te('automatapp.rechner_1') ?></p>
    </article>
  </div>
  <p class="einbau-seite__klein"><?= te('automatapp.diskret') ?></p>
</section>
