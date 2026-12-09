<?php
/** Hinweis, solange MAIL_* in der .env fehlt. */
?>
<h1><?= te('automatmail.einrichten_titel') ?></h1>
<section class="karte">
  <p><?= te('automatmail.einrichten_text') ?></p>
<pre class="code">MAIL_HOST=w021dc27.kasserver.com
MAIL_IMAP_PORT=993
MAIL_PORT=465
MAIL_BENUTZER=m084a619
MAIL_PASSWORT=…
MAIL_ABSENDER=hello@meinslip.de
MAIL_ABSENDER_NAME=MeinSlip</pre>
  <p class="leise"><?= te('automatmail.einrichten_danach') ?></p>
  <a class="knopf klein zweit" href="/admin/mail/signaturen"><?= te('automatmail.signaturen') ?></a>
</section>
