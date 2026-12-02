<?php
// This file is part of Moodle - https://moodle.org/
/**
 * This file is part of a 108design source-available software product.
 *
 * Use and modification are permitted only under the Software License included
 * with this distribution. See LICENSE.md for the full terms.
 *
 * File documentation for lang/de/local_moveactivities.php.
 *
 * @package   local_moveactivities
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license   See LICENSE.md for the full terms.
 */
// Copyright (C) 2026 Andreas Giesen <andreas@108design.com>. See LICENSE.md.
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Bulk Activity Transfer';
$string['moveactivities'] = 'Bulk Activity Transfer';
$string['moveactivities:move'] = 'Aktivitäten zwischen Kursen kopieren oder verschieben';
$string['sourcecourse'] = 'Quellkurs';
$string['targetcourse'] = 'Zielkurs';
$string['sourcecoursesearch'] = 'Quellkurs suchen';
$string['targetcoursesearch'] = 'Zielkurs suchen';
$string['coursehint'] = 'Geben Sie mindestens zwei Zeichen des Namens, Kurznamens oder der ID-Nummer ein oder eine numerische Kurs-ID. Es erscheinen bis zu 20 passende Kurse.';
$string['activities'] = 'Aktivitäten zum Kopieren oder Verschieben';
$string['activitytypefilter'] = 'Nach Aktivitätstyp filtern';
$string['sectionfilter'] = 'Nach Abschnitt filtern';
$string['selectallvisible'] = 'Alle angezeigten auswählen';
$string['clearselection'] = 'Auswahl aufheben';
$string['resetfilters'] = 'Filter zurücksetzen';
$string['targetsectionmode'] = 'Zielabschnitt';
$string['targetsectionmode_sourcecoursename'] = 'Abschnitt mit dem Namen des Quellkurses verwenden oder anlegen';
$string['targetsectionmode_first'] = 'Ersten Abschnitt verwenden';
$string['execute'] = 'Ausgewählte Aktivitäten kopieren oder verschieben';
$string['enqueue'] = 'Hintergrundauftrag starten';
$string['actionmode'] = 'Aktion';
$string['actionmode_move'] = 'Verschieben (kopieren und Originale löschen)';
$string['actionmode_copy'] = 'Nur kopieren (Originale behalten)';
$string['moveconfirmwarning'] = 'Die ausgewählten Aktivitäten werden im Quellkurs gelöscht.';
$string['moveconfirmquestion'] = 'Beim Verschieben werden die ausgewählten Originale nach der Wiederherstellung im Zielkurs gelöscht. Die wiederhergestellten Aktivitäten erhalten neue IDs. Eine spätere Rückkopie stellt die ursprünglichen Aktivitäts-IDs und die zugehörigen Lerndaten nicht wieder her. Prüfen Sie vor der Bestätigung Quelle, Ziel und Aktivitäten.';
$string['noactivities'] = 'In diesem Quellkurs wurden keine übertragbaren Aktivitäten gefunden.';
$string['resultheader'] = 'Ergebnis der Übertragung';
$string['resultok'] = 'Erfolgreich verschoben';
$string['resultokcopy'] = 'Erfolgreich kopiert';
$string['resulterror'] = 'Fehlgeschlagen';
$string['jobqueued'] = 'Der Auftrag wurde in die Warteschlange gestellt.';
$string['jobstatus'] = 'Auftragsstatus';
$string['jobs'] = 'Hintergrundaufträge';
$string['status'] = 'Status';
$string['created'] = 'Erstellt';
$string['modified'] = 'Zuletzt geändert';
$string['items'] = 'Einträge';
$string['done'] = 'Abgeschlossen';
$string['failed'] = 'Fehlgeschlagen';
$string['queued'] = 'In Warteschlange';
$string['running'] = 'Wird ausgeführt';
$string['done_with_errors'] = 'Mit Fehlern abgeschlossen';
$string['retryfailed'] = 'Fehlgeschlagene Einträge erneut versuchen';
$string['viewjobs'] = 'Aufträge anzeigen';
$string['backtoselection'] = 'Zurück zur Auswahl';
$string['loadactivities'] = 'Aktivitäten laden';
$string['selectsourcefirst'] = 'Wählen Sie einen Quellkurs und klicken Sie auf „Aktivitäten laden“.';
$string['nojobsyet'] = 'Es gibt noch keine Aufträge. Legen Sie einen auf der Auswahlseite an.';
$string['jobid'] = 'Auftrags-ID';
$string['source'] = 'Quelle';
$string['target'] = 'Ziel';
$string['action'] = 'Aktion';
$string['progress'] = 'Fortschritt';
$string['details'] = 'Details';
$string['autorefreshhint'] = 'Während Aufträge laufen, wird diese Seite alle 10 Sekunden aktualisiert.';
$string['refreshnow'] = 'Jetzt aktualisieren';
$string['jobstatus_queued'] = 'In Warteschlange';
$string['jobstatus_running'] = 'Wird ausgeführt';
$string['jobstatus_done'] = 'Abgeschlossen';
$string['jobstatus_done_with_errors'] = 'Mit Fehlern abgeschlossen';
$string['privacy:path'] = 'Aufträge zum Kopieren oder Verschieben';
$string['privacy:metadata:job'] = 'Ein von einer Person angelegter Auftrag zum Kopieren oder Verschieben.';
$string['privacy:metadata:job:userid'] = 'Die ID der Person, die den Auftrag angelegt hat.';
$string['privacy:metadata:job:sourcecourseid'] = 'Die ID des Quellkurses.';
$string['privacy:metadata:job:targetcourseid'] = 'Die ID des Zielkurses.';
$string['privacy:metadata:job:deletesource'] = 'Ob die Originalaktivität nach dem Kopieren gelöscht wird.';
$string['privacy:metadata:job:status'] = 'Der Bearbeitungsstatus des Auftrags.';
$string['privacy:metadata:job:timecreated'] = 'Der Zeitpunkt, zu dem der Auftrag angelegt wurde.';
$string['privacy:metadata:job:timemodified'] = 'Der Zeitpunkt der letzten Änderung des Auftrags.';
$string['privacy:metadata:item'] = 'Eine im Auftrag bearbeitete Aktivität.';
$string['privacy:metadata:item:cmid'] = 'Die Kursmodul-ID der Originalaktivität.';
$string['privacy:metadata:item:activityname'] = 'Der für den Auftrag gespeicherte Aktivitätsname.';
$string['privacy:metadata:item:status'] = 'Der Bearbeitungsstatus der Aktivität.';
$string['privacy:metadata:item:message'] = 'Das Ergebnis oder die Fehlermeldung der Bearbeitung.';
$string['privacy:metadata:item:timecreated'] = 'Der Zeitpunkt, zu dem der Auftragseintrag angelegt wurde.';
$string['privacy:metadata:item:timemodified'] = 'Der Zeitpunkt der letzten Änderung des Auftragseintrags.';
$string['adminhelp'] = 'Hilfe zur Verwaltung';
$string['adminhelpmore'] = 'Mehr dazu im Hilfepanel';
$string['adminhelptopics'] = 'Hilfethemen';
$string['adminhelp_overview'] = 'Aktivitäten übertragen';
$string['adminhelp_overview_article'] = '<p>Wählen Sie Quellkurs, Zielkurs und die gewünschten Aktivitäten. Prüfen Sie vor dem Start, ob die gewählte Aktion Inhalte kopiert oder verschiebt und ob der richtige Zielabschnitt ausgewählt ist.</p><p>Sie benötigen die passenden Rechte für Quelle, Ziel und Moodles Sicherungs- beziehungsweise Wiederherstellungsfunktionen. Sichern Sie wichtige Inhalte vor größeren Übertragungen.</p>';
$string['adminhelp_results'] = 'Aufträge und Ergebnisse';
$string['adminhelp_results_article'] = '<p>Prüfen Sie den Auftragsstatus und anschließend die übertragenen Aktivitäten im Zielkurs. Ein gestarteter Auftrag ist noch keine Bestätigung für eine vollständig abgeschlossene Übertragung.</p><p>Bei Fehlern prüfen Sie zunächst das Ergebnis des vorhandenen Auftrags, bevor Sie dieselbe Auswahl erneut starten. So vermeiden Sie unbeabsichtigte Mehrfachkopien.</p>';
$string['coursesearch'] = 'Nach Name, Kurzname oder Kurs-ID suchen';
$string['confirmmove'] = 'Verschieben bestätigen';
$string['sourcecourse_help'] = 'Suchen Sie einen Kurs, in dem Sie Aktivitäten übertragen dürfen. Geben Sie mindestens zwei Zeichen des Namens, Kurznamens oder der ID-Nummer ein oder die numerische Kurs-ID. Es erscheinen bis zu 20 passende Kurse.';
$string['targetcourse_help'] = 'Wählen Sie einen anderen Zielkurs. Dort benötigen Sie die Rechte zum Übertragen und Wiederherstellen von Aktivitäten. Die Kursauswahl ändert Ihre Berechtigungen nicht.';
$string['activities_help'] = 'Laden Sie die Aktivitäten des Quellkurses und wählen Sie die gewünschten Einträge aus. Die Auswahlknöpfe betreffen nur die angezeigten Aktivitäten. Laden Sie die Liste nach einem Wechsel des Quellkurses oder der Filter erneut.';
$string['activitytypefilter_help'] = 'Wählen Sie einen oder mehrere Aktivitätstypen und laden Sie die Aktivitäten erneut. Ein leerer Filter berücksichtigt alle Typen.';
$string['sectionfilter_help'] = 'Wählen Sie einen oder mehrere Quellabschnitte und laden Sie die Aktivitäten erneut. Beim Zurücksetzen der Filter bleiben die ausgewählten Kurse erhalten.';
$string['targetsectionmode_help'] = 'Verwenden Sie einen Abschnitt mit dem Namen des Quellkurses oder den ersten Abschnitt. Verwendet der Zielkurs das Format „Flexible Abschnitte“, können Sie zusätzlich die Quellabschnitte unter einem Quellkursabschnitt erhalten. Flache Quellabschnitte werden zu Unterabschnitten; bei Flexsections-Quellen bleibt die Verschachtelung erhalten. Zum Anlegen von Abschnitten oder Erhalten der Hierarchie benötigen Sie das Recht, den Zielkurs zu bearbeiten.';
$string['actionmode_help'] = 'Kopieren behält die Originale. Verschieben stellt Kopien im Zielkurs wieder her und löscht danach jedes erfolgreich wiederhergestellte Original. Bevor ein Verschiebeauftrag angelegt wird, erscheint eine eigene Bestätigungsseite.';
$string['jobs_help'] = 'Diese Seite zeigt Ihre eigenen Aufträge und die Ergebnisse jeder Aktivität. Aufträge in der Warteschlange oder in Bearbeitung benötigen den Moodle-Cron. Prüfen Sie Fehler und Zielkurs vor einem erneuten Versuch, um Mehrfachkopien zu vermeiden.';
$string['adminhelp_overview_help'] = 'Prüfen Sie Quelle, Ziel, Aktivitätsauswahl und die Aktion „Kopieren“ oder „Verschieben“. Das Hilfepanel erklärt Berechtigungen und Bestätigung.';
$string['adminhelp_results_help'] = 'Ein gestarteter Auftrag ist noch keine abgeschlossene Übertragung. Das Hilfepanel erklärt Fortschritt, Ergebnisse und erneute Versuche.';



// Optional information before native package confirmation.
$string['updateinfo_heading'] = 'Paketinformationen: {$a}';
$string['updateinfo_verified'] = 'Der eingebettete Herausgebernachweis passt zur installierten Ausgabe.';
$string['updateinfo_missing'] = 'Dieses Paket enthält keinen eingebetteten Herausgebernachweis.';
$string['updateinfo_line'] = 'Dieses Paket gehört zu einer anderen Ausgabe als das installierte Plugin.';
$string['updateinfo_mismatch'] = 'Der eingebettete Herausgebernachweis konnte mit den Angaben des installierten Plugins nicht bestätigt werden.';
$string['updateinfo_unavailable'] = 'Die Herausgeberinformationen für das ausgewählte Paket konnten nicht gelesen werden.';
$string['updateinfo_choice'] = 'Kontrollieren Sie vor dem Fortfahren die Paketquelle und Moodles Prüfergebnisse. Mit „{$a}“ unten können Sie abbrechen.';

$string['targetsectionmode_flexhierarchy'] = 'Abschnittshierarchie unter einem Quellkursabschnitt erhalten';

$string['hierarchyrequiresflex'] = 'Zum Erhalten der Hierarchie müssen Quelle und Ziel unterschiedliche Kurse sein. Der Zielkurs muss das Format „Flexible Abschnitte“ verwenden.';

$string['hierarchyinvalidsource'] = 'Die ausgewählte Quellhierarchie ist nicht verfügbar oder ungültig. Laden Sie die Aktivitäten erneut und prüfen Sie die Quellabschnitte.';

$string['hierarchydepth'] = 'Die übertragene Hierarchie würde die erlaubte Verschachtelungstiefe von Flexsections überschreiten. Erhöhen Sie die erlaubte Tiefe vor dieser Übertragung.';

$string['hierarchytargetchanged'] = 'Ein zugeordneter Archivabschnitt wurde aus seinem vorgesehenen übergeordneten Abschnitt verschoben. Prüfen Sie die Zielhierarchie vor einem erneuten Versuch.';

$string['adminhelp_hierarchy'] = 'Zielabschnitte und Hierarchie';

$string['adminhelp_hierarchy_help'] = 'Verwendet der Zielkurs das Format „Flexible Abschnitte“, können Sie die Quellabschnitte unter einem Quellkursabschnitt erhalten. Das Hilfepanel erklärt flache Quellen, Wiederverwendung und Tiefenlimit.';

$string['adminhelp_hierarchy_article'] = '<p>Wählen Sie unter „Zielabschnitt“ die Option „Abschnittshierarchie unter einem Quellkursabschnitt erhalten“. Sie erscheint, wenn der Zielkurs das Format „Flexible Abschnitte“ verwendet. Eine flache Quelle, etwa ein Themenkurs, erhält im Archiv zwei Ebenen: den Quellkursabschnitt und dessen Unterabschnitte. Bei Flexsections-Quellen bleibt die Verschachtelung erhalten.</p><p>Die Übertragung legt einen obersten Abschnitt mit dem Namen des Quellkurses an. Darunter werden die Namen und die Verschachtelung der Abschnitte der ausgewählten Aktivitäten samt übergeordneten Abschnitten eine Ebene tiefer nachgebildet. Aktivitäten aus dem allgemeinen Quellabschnitt erhalten einen eigenen Unterabschnitt. Nicht ausgewählte Aktivitäten und unbeteiligte leere Abschnitte bleiben außen vor. Native Unterabschnitte (mod_subsection) werden als Flexsections-Unterabschnitte unter ihrem ursprünglichen Elternabschnitt nachgebildet. Das gilt auch für gemischte Flexsections-Kurse. Wählen Sie deren Inhalte zur Übertragung aus; die nativen Unterabschnittscontainer dienen als Struktur und erscheinen in diesem Modus nicht in der Aktivitätsauswahl. Andere an Aktivitäten delegierte Abschnittstypen werden nicht unterstützt.</p><p>Spätere Übertragungen aus demselben Quellkurs verwenden diese zugeordneten Archivabschnitte erneut. Das funktioniert auch bei gleichen Abschnittsnamen. Bestehende Zielnamen und Inhalte bleiben erhalten. Die erste Übertragung legt einen eigenen Kursknoten an und führt ihn nicht mit einem zufällig gleichnamigen Abschnitt zusammen.</p><p>Sie benötigen das Recht, den Zielkurs zu bearbeiten. Das Tiefenlimit muss die zusätzliche Ebene erlauben. Zielformat und Rechte werden bei der Verarbeitung erneut geprüft. Wenn Sie einen zugeordneten Archivabschnitt unter einen anderen übergeordneten Abschnitt verschieben, stellen Sie vor einem erneuten Versuch seine vorgesehene Position wieder her. Kopieren und Verschieben betreffen weiterhin nur die ausgewählten Aktivitäten; beim Verschieben bleibt die Quellabschnittsstruktur bestehen.</p><p>Dieser Modus übernimmt Abschnittsnamen und Hierarchie. Abschnittsbeschreibungen und Abschnittsvoraussetzungen werden nicht kopiert. Prüfen Sie den Zielkurs, bevor Sie archivierte Inhalte zugänglich machen.</p><p>Der oberste Quellkursabschnitt hält die Quellkurs-ID und den Kurznamen als Badges in seiner Beschreibung fest. Die Angaben werden beim ersten Ergänzen gespeichert und bleiben nach einer Änderung des Kurstitels erkennbar. Vorhandener Beschreibungstext bleibt erhalten. Bestehende eindeutig zugeordnete Archivknoten erhalten fehlende Badges beim Plugin-Upgrade oder bei der nächsten Übertragung, sofern der Quellkurs noch vorhanden ist. Unbeteiligte Abschnitte bleiben unverändert.</p>';

// Resource main-file type selection.
$string['resourcefiletypefilter'] = 'Dateityp der Datei-Ressource';
$string['resourcefiletypefilter_help'] = 'Wählen Sie einen oder mehrere Dateitypen und laden Sie die Aktivitäten erneut. Der Filter berücksichtigt nur Materialien vom Typ „Datei“ und wirkt gemeinsam mit den übrigen Filtern. Eine leere Auswahl schränkt den Dateityp nicht ein.';
$string['resourcefiletypechanged'] = 'Die Ressource entspricht nicht mehr dem ausgewählten Dateityp. Laden Sie die Quellaktivitäten erneut und prüfen Sie den Auftrag vor einem weiteren Versuch.';
$string['privacy:metadata:job:resourcefiletypes'] = 'Die für diesen Übertragungsauftrag ausgewählten MIME-Typen der Hauptdatei.';
$string['adminhelp_filetypes'] = 'Datei-Ressourcen filtern';
$string['adminhelp_filetypes_help'] = 'Der Dateityp richtet sich nach der Hauptdatei der Ressource. Der Auftrag prüft ihn vor dem Kopieren oder Löschen erneut. Das Hilfepanel erklärt PDF-Auswahl und Begleitdateien.';
$string['adminhelp_filetypes_article'] = '<p>Wählen Sie unter „Dateityp der Datei-Ressource“ den Eintrag PDF und klicken Sie auf „Aktivitäten laden“. Die Liste enthält dann nur Materialien vom Typ „Datei“, deren Hauptdatei ein PDF ist. Sie können mehrere Dateitypen auswählen. Eine leere Auswahl ergänzt keine Dateitypbeschränkung. Aktivitätstyp- und Abschnittsfilter wirken zusätzlich.</p><p>Der Filter verwendet den gespeicherten MIME-Typ der Hauptdatei. Bei einem nicht angegebenen Typ wird die Dateiendung verwendet. Für die Hauptdatei gilt dieselbe Reihenfolge wie in Moodle. Ein PDF als Begleitdatei einer HTML-Ressource macht diese Ressource daher nicht zum PDF-Treffer. Dateien in Verzeichnissen und PDFs in anderen Aktivitätstypen gehören nicht zu diesem Filter.</p><p>Die ausgewählten Typen bleiben im Hintergrundauftrag gespeichert und werden anhand der aktuellen Hauptdatei erneut geprüft. Wurde sie durch einen anderen Dateityp ersetzt, schlägt dieser Auftragseintrag fehl und das Original bleibt erhalten. Prüfen Sie Quelle und Ziel vor einem erneuten Versuch.</p><p>Übertragen wird weiterhin die gesamte ausgewählte Ressource einschließlich ihrer Begleitdateien. Der Filter dient der Auswahl anhand von Dateimetadaten und prüft nicht den Dateiinhalt. „Filter zurücksetzen“ leert auch diesen Filter.</p>';

// Herkunftsangaben in der Beschreibung des Archiv-Hauptabschnitts.
$string['originsourcecourseid'] = 'Quellkurs-ID: {$a}';
$string['originsourceshortname'] = 'Kurzname: {$a}';
