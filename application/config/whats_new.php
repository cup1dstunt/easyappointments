<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
 * LNU: "What's new" window.
 *
 * Newest release first. The id of the first entry is the current release: every backend user gets the window
 * once after it changes, and the footer link always shows all entries. Add a new entry on top for each
 * user-visible change of this fork (keep the CHANGELOG.md in sync).
 */

// All changes of this fork compared to the original Easy!Appointments by A. Tselegidis.
$config['whats_new_compare_url'] =
    'https://github.com/alextselegidis/easyappointments/compare/main...cup1dstunt:easyappointments:main';

$config['whats_new'] = [
    [
        'id' => '2026-12-01',
        'date' => '2026-12-01',
        'entries' => [
            'en' => [
                'New "Day overview" page in the menu: a printable overview of all appointments of one day, grouped by teacher.',
                'Teacher overview email: after the booking deadline (default: the day before at 12:00, configurable in the business settings) every teacher with appointments gets an email with the overview of their consultation day.',
            ],
            'de' => [
                'Neue Seite „Tagesübersicht“ im Menü: druckfähige Übersicht aller Termine eines Tages, gruppiert nach Lehrkraft.',
                'Terminübersicht für Lehrkräfte: Nach Ablauf der Buchungsdeadline (Standard: Vortag 12:00 Uhr, in der Geschäftslogik änderbar) bekommt jede Lehrkraft mit Terminen eine Mail mit der Übersicht ihres Sprechtags.',
            ],
        ],
    ],
    [
        'id' => '2026-11-03',
        'date' => '2026-11-03',
        'entries' => [
            'en' => [
                'Confirmation email: the provider\'s email address is shown below the name in the appointment details and is available as {provider_email} in the email template.',
            ],
            'de' => [
                'Bestätigungsmail: Die E-Mail-Adresse der Lehrkraft steht in den Termindaten unter dem Namen und ist in der E-Mail-Vorlage als {provider_email} verfügbar. „Anbieter“ heißt dort jetzt „Lehrkraft“.',
            ],
        ],
    ],
    [
        'id' => '2026-10-05c',
        'date' => '2026-10-05',
        'entries' => [
            'en' => [
                'Users > Providers: new field "Meeting Link". New appointments take it over; it is available as {meeting_link} in the email templates and is added to the calendar entry (.ics and Google Calendar button).',
                'Settings > Email templates: option to hide the appointment details below the confirmation text, for a fully custom email.',
            ],
            'de' => [
                'Benutzer > Anbieter: neues Feld „Link zum Meeting“. Neue Termine übernehmen ihn; er steht in den E-Mail-Vorlagen als {meeting_link} bereit und wird in den Kalendereintrag übernommen (.ics und Google-Kalender-Button).',
                'Einstellungen > E-Mail-Vorlagen: Termindetails unter dem Bestätigungstext lassen sich ausblenden, für eine komplett eigene E-Mail.',
            ],
        ],
    ],
    [
        'id' => '2026-10-05b',
        'date' => '2026-10-05',
        'entries' => [
            'en' => [
                'Settings > Email templates: edit subject and text of all emails (confirmation, cancellation, password reset, new password); Settings > Email (SMTP): choose HTML or plain text.',
            ],
            'de' => [
                'Einstellungen > E-Mail-Vorlagen: Betreff und Text aller E-Mails anpassen (Bestätigung, Absage, Passwort zurücksetzen, neues Passwort); Einstellungen > E-Mail (SMTP): HTML oder reinen Text wählen.',
            ],
        ],
    ],
    [
        'id' => '2026-10-05',
        'date' => '2026-10-05',
        'entries' => [
            'en' => [
                'Settings > Email (SMTP): define the mail server, sender and send a test email. Fixes emails not being sent on Docker/Unraid installs.',
                'This "What\'s new" window, shown once after each update, plus a link to all fork changes in the footer.',
            ],
            'de' => [
                'Einstellungen > E-Mail (SMTP): Mailserver und Absender festlegen und eine Test-E-Mail senden. Behebt den fehlenden E-Mail-Versand bei Docker-/Unraid-Installationen.',
                'Dieses „Was ist neu“-Fenster, das einmalig nach jedem Update erscheint, sowie ein Link zu allen Änderungen dieses Forks im Footer.',
            ],
        ],
    ],
    [
        'id' => '2026-10-04',
        'date' => '2026-10-04',
        'entries' => [
            'en' => [
                'Editable customer confirmation email (Settings > Email templates).',
                'Production Docker image and Unraid stack.',
                'Custom booking step order, provider booking email note, Reply-To customer for provider emails and company logo in emails.',
            ],
            'de' => [
                'Bearbeitbare Bestätigungs-E-Mail für Kunden (Einstellungen > E-Mail-Vorlagen).',
                'Docker-Image für den Produktivbetrieb und Unraid-Stack.',
                'Eigene Reihenfolge der Buchungsschritte, Hinweis des Anbieters in der Buchungs-E-Mail, Antwort an Kunden in Anbieter-E-Mails und Firmenlogo in E-Mails.',
            ],
        ],
    ],
];
