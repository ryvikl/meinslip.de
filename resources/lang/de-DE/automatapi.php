<?php

declare(strict_types=1);

/** Verbindungen: API-Schluessel, MCP-Zugang und die Anleitung dazu. */
return [
    'titel' => 'Verbindungen',
    'unterzeile' => 'ChatGPT, Claude oder ein eigenes Programm mit deinem Shop verbinden.',
    'kurz' => 'Lass ChatGPT, Claude oder ein eigenes Programm Artikel anlegen, Artikel ändern und Beiträge schreiben.',
    'einrichten' => 'Verbindung einrichten',
    'zum_konto' => 'Mein Konto',
    'ohne_shop' => 'Verbindungen gibt es für Shops: Ein Assistent legt darüber Artikel an und schreibt Beiträge. Eröffne erst deinen Shop, dann richtest du hier die Verbindung ein.',

    'neu_titel' => 'Deine neue Verbindung',
    'neu_warnung' => 'Kopier dir das jetzt. Wir zeigen es nur dieses eine Mal.',
    'neu_adresse' => 'Adresse für ChatGPT und Claude (der Schlüssel steckt schon drin):',
    'neu_schluessel' => 'Schlüssel allein, für die API:',

    'anlegen_titel' => 'Neue Verbindung',
    'name' => 'Name',
    'name_hinweis' => 'nur für dich, damit du sie wiedererkennst',
    'name_beispiel' => 'ChatGPT',
    'anlegen_knopf' => 'Verbindung anlegen',
    'anlegen_hinweis' => 'Du bekommst eine geheime Adresse und einen Schlüssel. Wer sie hat, kann in deinem Namen Artikel und Beiträge anlegen. Gib sie also nur Diensten, denen du traust. Bis zu :anzahl Verbindungen sind möglich.',
    'angelegt' => 'Verbindung angelegt.',
    'geloescht' => 'Verbindung getrennt. Der Schlüssel gilt nicht mehr.',

    'liste_titel' => 'Deine Verbindungen',
    'nie_benutzt' => 'noch nie benutzt',
    'zuletzt' => 'zuletzt benutzt am :wann',
    'trennen' => 'Trennen',
    'trennen_hinweis' => 'Nach dem Trennen kommt der Dienst sofort nicht mehr rein. Schlüssel verloren? Trennen und neu anlegen.',

    'chatgpt_titel' => 'So verbindest du ChatGPT',
    'chatgpt_text' => 'ChatGPT spricht mit MeinSlip über einen eigenen Connector. Dafür brauchst du ein bezahltes ChatGPT und den Entwicklermodus.',
    'chatgpt_1' => 'Leg oben eine Verbindung an und kopier die Adresse.',
    'chatgpt_2' => 'Öffne in ChatGPT die Einstellungen, dann „Apps & Connectors“. Schalte unter „Erweitert“ den Entwicklermodus ein.',
    'chatgpt_3' => 'Tipp auf „Erstellen“, füg die Adresse als MCP-Server-URL ein und wähl bei Authentifizierung „Keine“.',
    'chatgpt_4' => 'Schalte den Connector im Chat ein und schreib zum Beispiel: „Leg auf MeinSlip einen Entwurf für einen roten String für 30 Euro an.“',
    'chatgpt_hinweis' => 'Die Menüs heißen bei ChatGPT immer mal anders. Such im Zweifel nach „Connector“ oder „MCP“.',

    'claude_titel' => 'Claude und andere',
    'claude_1' => 'Leg oben eine Verbindung an und kopier die Adresse.',
    'claude_2' => 'Öffne in Claude die Einstellungen, dann „Connectors“ und „Benutzerdefinierten Connector hinzufügen“.',
    'claude_3' => 'Füg die Adresse ein, speichern, fertig. Im Chat schaltest du MeinSlip dann über das Werkzeug-Menü ein.',
    'andere' => 'Jedes Programm, das MCP über HTTP spricht, geht genauso. Kann es eine Kopfzeile mitschicken, nimm lieber diese Adresse und den Schlüssel getrennt:',

    'kann_titel' => 'Was der Assistent kann',
    'w_shop_anzeigen' => 'Zeigt deinen Shop samt erlaubten Kategorien und Status.',
    'w_artikel_auflisten' => 'Listet deine Artikel auf, auch Entwürfe.',
    'w_artikel_anlegen' => 'Legt einen Artikel an. Ohne Angabe wird es ein Entwurf.',
    'w_artikel_aendern' => 'Ändert Titel, Text, Preis, Status und mehr. Was nicht mitkommt, bleibt.',
    'w_beitrag_anlegen' => 'Schreibt einen Beitrag auf dein Profil, auf Wunsch nur für Follower.',
    'kann_hinweis' => 'Mehr geht nicht: keine Nachrichten, kein Löschen, kein Zugriff auf andere Shops. Fotos kann ein Assistent mitschicken, im Chat klappt das aber selten. Häng sie im Zweifel selbst an.',

    'api_titel' => 'Für Entwickler: die API',
    'api_text' => 'Alles geht auch direkt über HTTP. Schick den Schlüssel als Kopfzeile mit und die Daten als JSON.',
    'api_beispiel' => 'Ein Artikel als Entwurf:',
    'api_felder' => 'Felder für Artikel: titel, beschreibung, preis, versand, status (entwurf, online, reserviert, verkauft), kategorie, plz, land, uebergabe und fotos (Liste aus Base64). Für Beiträge: text, foto, nur_follower. Fehler kommen als JSON mit dem Feld „fehler“.',
];
