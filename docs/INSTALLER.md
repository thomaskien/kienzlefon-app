# Komponente kienzlefon-app

## App 4.1.1 und Modulschnittstelle 1

Das Modul kann allein oder über den Kienzle-Universalinstaller ab 1.13 laufen.
Im vollständig entpackten Verzeichnis `kienzlefon-app` öffnet der erste Befehl
das Menü. Die beiden anderen lesen ausschließlich den Zustand.

```bash
sudo bash ./kienzlefon-app-installieren.sh
sudo bash ./kienzlefon-app-installieren.sh --status
sudo bash ./kienzlefon-app-installieren.sh --pruefen
```

Der Modulstart benötigt Bash und Python ab 3.10. Die Installation setzt Linux
mit systemd und den passenden Diensten für den jeweiligen Host voraus.
Für die Praxis-App werden ein vorhandener PHP-Webdienst und PHP CLI ab 8.1
benötigt, für den Quellkanal ein aktiver OpenSSH-Server. Details zur Vorbereitung
und zur Übergabe der öffentlichen Schlüssel stehen weiter unten.

Für eine Neuinstallation je Host genau **eine** Rolle wählen. Die Praxiskennung
beginnt mit einem Kleinbuchstaben, enthält höchstens 29 Kleinbuchstaben, Ziffern
oder Bindestriche und darf weder `root`, `state` noch `www-data` sein.

| Rolle | Beispiel im Modulverzeichnis | Aktive Funktionen |
|---|---|---|
| Praxis mit Direktablage | `sudo bash ./kienzlefon-app-installieren.sh --installieren --rollenplan app --praxis muster` | `app` |
| Praxis mit SSH-Abholung und Entschlüsselung | `sudo bash ./kienzlefon-app-installieren.sh --installieren --rollenplan app-abholer --praxis muster` | `app`, `abholer` |
| SSH-Abrufkanal für Fon | `sudo bash ./kienzlefon-app-installieren.sh --installieren --rollenplan kanal --praxis muster` | `abrufkanal` |
| Quellkanal mit verschlüsseltem Formularempfang | `sudo bash ./kienzlefon-app-installieren.sh --installieren --rollenplan formular --praxis muster` | `abrufkanal`, `formularempfang` |

Eine vorhandene Installation sperrt die Neuinstallation. Bei gleicher Version
öffnet `--konfigurieren` das Fachmenü. Die folgenden Beispiele zeigen die zwei
möglichen Ergänzungen auf dem jeweiligen Host und den unabhängigen Updateaufruf.

```bash
sudo bash ./kienzlefon-app-installieren.sh --konfigurieren --rollenplan app-abholer --praxis muster
sudo bash ./kienzlefon-app-installieren.sh --konfigurieren --rollenplan formular --praxis muster
sudo bash ./kienzlefon-app-installieren.sh --update
```

Beim Ergänzen des Abholers bleiben Webdateien und Passwörter erhalten. Beim
Ergänzen der Formulare bleibt der vorhandene SSH-Zugang bestehen. Ein kombinierter
Plan darf Funktionen nur ergänzen. Im Einzelbetrieb verlangt der Wechsel zurück
zu `app` oder `kanal` eine ausdrückliche Bestätigung der angezeigten Folgen.
Enter oder Nein bricht vor der Umstellung ab. Ein Update nimmt keinen Rollenplan
an und behält die vorhandenen Funktionen bei.

### SMS im Praxisnetz

Der Installer legt `telepraxis-sms-api.php` neben der Praxis-App ab. Alle
Benutzer mit Netzwerkzugriff auf diesen Endpunkt können Vorlagen lesen,
bearbeiten und löschen und bei aktiver Queue SMS senden. Es gibt keine
Anmeldung an der SMS-API. Darum für die gesamte Praxis-App einschließlich
API denselben geschützten Webserverbereich verwenden. Keinen öffentlichen
Proxy, Gastzugang oder Mitschnitt der Anfragedaten freischalten.

#### SMS-Dienst einrichten

Ab App **4.0.1** zuerst die App aktualisieren. Dann im Universalinstaller
**Bestehende Komponente konfigurieren → Kienzlefon-App → 6 SMS-Dienst einrichten und konfigurieren**
wählen. Die Funktion gibt es für die Praxis-App mit und ohne SSH-Abholer.
Ein Update alleine startet keinen bisher fehlenden oder gestoppten SMS-Dienst.

1. In der SMS-Konfiguration der Web-App den Zustellprovider **FRITZ!Box**
   oder **seven.io** und dessen Zugangsdaten speichern. Bestehende Daten
   werden weiterverwendet. Den Datenbankpfad bei der Ersteinrichtung ohne
   vorhandene Queue leer lassen.
2. Unter Punkt 6 die angezeigte Zahl wartender SMS und den Zustellweg prüfen.
   **1** richtet Dienstkonto, Programme, Queue und systemd-Dienst ein und
   startet ihn. Bei wartenden SMS erst nach Prüfung mit **j** bestätigen.
   **Enter** oder **n** bricht ab. Ein laufender Dienst kann bestehende
   Aufträge bereits vor der Bedienung des Menüs abarbeiten.
3. Der Installer wartet auf eine neue Bereitschaftsmeldung aus der Queue,
   aktiviert den Autostart und setzt den Standard-Provider auf **Queue**.
   Die Bereitschaft zeigt den lokalen Betriebszustand. Die Prüfung erzeugt
   keine Test-SMS und garantiert keine Zustellung.
4. Bei späteren Änderungen der Zugangsdaten in der Web-App Punkt **6 → 1**
   erneut aufrufen, damit der Worker die geänderten Einstellungen lädt.

Weitere Befehle im SMS-Menü

- **2** stoppt nach Bestätigung den Dienst und schaltet den Autostart aus.
  Datenbank und Einstellungen bleiben erhalten. Im Queue-Modus können
  weitere Kartenaufträge warten. Kienzlesms benötigt einen laufenden Worker.
- **3** zeigt den Zustand von Dienst, Autostart, Queue und SMS-API ohne Versand.
- **4** richtet den inaktiven Dienst und die Datenbank ohne Start und ohne
  Autostart ein. Das geht bereits vor Eingabe der Zugangsdaten. Anschließend
  kann in der Web-App der angezeigte Queue-Pfad verwendet werden.
- **0** bricht ab.

Die Installation verwendet das Dienstkonto `telepraxis-sms` mit der
Praxisgruppe `tp-<praxis>`. Die Web-App und der Worker lesen dieselbe
`/srv/telepraxis/<praxis>/config/sms-credentials.json`. Eine neue Datenbank
heißt dort `sms-queue.sqlite`. Vorhandene Queue-Dateien im selben Ordner
oder unter `/var/lib/telepraxis-sms` bleiben am konfigurierten Ort.
Die Unit `telepraxis-sms-worker.service` startet die Programme aus
`/opt/telepraxis-sms`. Eigene Dienstdefinitionen, separate Empfangsinstallationen
und andere Datenpfade werden vom Assistenten nicht überschrieben.
Bei fehlender Startbestätigung vor einem weiteren Versuch den Auftragsstatus
prüfen. Bereits angenommene Aufträge können verschickt worden sein.

### SSH-Zugang des Abholers

Im Universalinstaller **4 – Bestehende Komponente konfigurieren → Kienzlefon-App → 2**
wählen. Bei einer App mit Direktablage ergänzt dieser Menüpunkt den Abholer.
Bei einem bereits eingerichteten Standardabholer zeigt er die Schlüssel erneut
und prüft den Zugang. Ein laufender oder pausierter Dienst behält seinen Zustand.

1. Bei der Einrichtung Quellhost, SSH-Abrufbenutzer und Port angeben. Beim erneuten
   Prüfen liest der Installer diese Werte aus dem vorhandenen Abholskript.
2. Schlüsselvorbereitung bestätigen. Vorhandene Paare werden geprüft und bleiben
   erhalten. Fehlt das SSH-Schlüsselpaar, erzeugt der Installer ein Ed25519-Paar.
   Für die Entschlüsselung verwendet er ein getrenntes RSA-Paar. Fehlt nur der
   öffentliche Teil, wird er aus dem privaten Schlüssel abgeleitet. Bei fehlendem
   privaten Teil eines vorhandenen Paars oder widersprüchlichen Schlüsseln
   die ursprünglichen Dateien aus einer Sicherung wiederherstellen.
3. Die angezeigte SSH-Zeile beim Abrufbenutzer auf dem Quellserver in
   `authorized_keys` hinterlegen. Den öffentlichen RSA-Block an den Verschlüsseler
   und gegebenenfalls den Formularempfang übergeben. Die privaten Dateien bleiben
   auf dem Praxisserver. Der Dialog wartet während der Übergabe.
4. Verbindung prüfen. Bei einem neuen Host den von OpenSSH angezeigten SHA256-
   Fingerabdruck über einen unabhängigen Weg mit dem Quellserver vergleichen.
   Bei einem Ed25519-Hostschlüssel kann die Administration am Quellserver
   `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub` verwenden. Nur bei
   Übereinstimmung mit `yes` bestätigen. Bei geändertem Hostschlüssel abbrechen
   und die Ursache klären. Der Installer ersetzt keinen bekannten Hostschlüssel.
5. Unter dem lokalen Abholkonto folgen eine zweite Anmeldung ohne Rückfragen
   und die Prüfung der Zugriffsrechte auf die entfernte Inbox. Die Probe
   liest keine Lieferungen und schreibt keine Testdateien auf den Quellserver.
   Erst nach erfolgreicher Prüfung startet ein neuer Abholer. Bei Fehlern kann
   die Prüfung wiederholt oder abgebrochen werden. Vorbereitete Schlüssel
   bleiben für den nächsten Versuch erhalten.

### Bestand und Vorprüfung

`--status` schreibt bei Erfolg genau ein JSON-Objekt auf stdout. Diagnosen
gehen an stderr. Ohne Installation lautet die Antwort
`{"modul":"kienzlefon-app","version":null,"funktionen":{}}`.
Der Installer liest im Standardaufbau die Webdateien unter `/var/www/html`,
die Inbox unter `/srv/telepraxis/<praxis>`, die Abholer unter `/usr/local/bin`,
deren systemd-Units sowie die SSH- und Formularinstallation.
Auch ohne Statusdatei liefert eine vorhandene App ihre tatsächliche PHP-Version.
Bei reinen Quellinstallationen belegt die installierte Moduldatei
`/usr/local/lib/kienzlefon-app/modul.json` die Version. Bei einem älteren
Abrufkanal ohne Versionsnachweis, mehreren uneindeutigen Quellkanälen oder einem
widersprüchlichen Bestand stoppt die Erkennung mit Code 3. Vor einem Update
den Bestand klären. Keine Ersatzversion in die Statusdatei eintragen.

Nach bestandener Funktionsprüfung ersetzt der Installer
`/var/lib/kienzle/kienzlefon-app.json` atomar mit Modus `0600`. Sie enthält nur
Modulkennung, Version, Praxiskennung, Funktionszustände und Versionsregeln.
Ein pausierter Dienst behält seine installierte Rolle.

Ohne Plan prüft `--pruefen` die lokale Installation bzw. die allgemeinen
Voraussetzungen. Im kombinierten Betrieb übergibt der Universalinstaller mit
`KIENZLE_PLAN` den absoluten Pfad zum JSON-Plan. Das Modul liest den Plan für
Vorprüfung und Aktion, vergleicht Schritt, Paketversion, Praxiskennung und Bestand
und kontrolliert den aktuellen Zustand vor dem Eingriff erneut. Der Plan bleibt
unverändert. Eigenständige Aufrufe benötigen diese Variable nicht.

| Rückgabewert | Bedeutung |
|---|---|
| 0 | Erfolgreich abgeschlossen |
| 1 | Allgemeiner Fehler |
| 2 | Abbruch durch den Benutzer |
| 3 | Fehlende Voraussetzung oder unklarer Bestand |
| 4 | Vorübergehend belegt oder Wiederherstellung ausstehend |
| 5 | Vorheriger Programmstand wiederhergestellt, erneut starten |
| 6 | Wiederherstellung fehlgeschlagen, manuell prüfen |

### Telefonie und Versionsregeln

Keine der vier Rollen setzt lokal installierte Fax-, Fon- oder T2med-Module
voraus. Die Anbindung kann auf getrennten Hosts liegen. Auch ein Betrieb ohne
Telefonie, eine reine Asterisk-Anzeige und ältere Middleware mit eingeschränktem
Funktionsumfang sind möglich. Deshalb sind `abhaengigkeiten` und
`kompatibilitaet` in `modul.json` leer.

### GDT-Freigabe bei lokaler T2med-Middleware

Sind Praxis-App und T2med-Middleware auf demselben Server installiert,
ist die Samba-Freigabe `kienzlefon-GDT` erforderlich. Der App-Installer
prüft sie beim Installieren, Aktualisieren und Konfigurieren der Rollen
`app` und `app-abholer`. Bei getrennter Installation bleibt die Freigabe
auf dem Middleware-Server. Quellkanäle und Formularempfang ändern Samba nicht.

- Der Installer liest den GDT-Stammordner und die konfigurierten Zielordner
  über den installierten T2med-Helfer. Er legt fehlende Ordner an und prüft
  den Zugriff als `kienzlefon-t2med`. Bestehende GDT-Dateien bleiben erhalten.
- Die Freigabe folgt der Vorlage der Middleware und erlaubt **schreibenden
  Gastzugriff** mit dem Dienstkonto. Den SMB-Zugang auf das Praxisnetz
  begrenzen. Auch wenn die Freigabedatei und der Eintrag in `[global]` fehlen,
  richtet der Installer beide ein. Das gilt auch nach einer früheren
  Middleware-Installation mit `--skip-samba`.
- Fehlt der Samba-Server, installiert der Installer `samba` und `smbclient`
  über die Paketverwaltung. Einen bereits aktivierten, gestoppten Dienst
  startet er wieder. Bei einem deaktivierten oder maskierten Dienst,
  einer fremden gleichnamigen Freigabe oder ungeeigneten globalen
  Einstellungen meldet er den Konflikt. Er überschreibt keine fremden Freigaben.
- Vor der Übernahme prüft `testparm` den geplanten Stand einschließlich
  anderer Freigaben. Der Installer vergleicht die Ausgangsdateien erneut,
  lädt Samba nach einer Änderung neu und prüft den Dienst. Wenn
  `smbclient` vorhanden ist, prüft er zusätzlich den lokalen SMB-Zugriff.
  Bei einem Fehler nimmt er die eigene Samba-Änderung zurück, sofern
  niemand die Dateien inzwischen verändert hat.

`--pruefen` meldet Reparaturbedarf ohne Änderungen. `--status` liefert
weiterhin den Modulstatus. Für eine erneute Prüfung mit Reparatur im
App-Menü unter `--konfigurieren` Punkt 1 wählen. Die Middleware kann weitere
nummerierte Unterordner beim [Aktenaufruf](#aktenaufruf) selbst erstellen.

## Telefonwahl ab 3.9.5

Die App spricht ausschließlich mit der Middleware. Die vorhandene Konfiguration
muss die richtige Anlagenkennung `pbx_id` und den privaten Basiszugang enthalten.
Der Zusatzschlüssel `.workplace` ermöglicht die Telefonsteuerung. Die Suche
verwendet `.lookup`. Alle Zugänge bleiben außerhalb des Webroots. Das private
Telefonieverzeichnis für PDO SQLite muss für den App-Dienst beschreibbar sein.

**Bestand umstellen.** Zuerst eine kompatible App bereitstellen. Die einmalige
Freigabe der Verzeichniswahl erfolgt ausdrücklich im Fon-Webadmin ab 3.2.
Im Installer der T2med-Middleware ab 1.8 unter `--konfigurieren` Punkt 4
verwenden. Die App selbst löst diese Umstellung nicht aus. Sie erkennt den neuen
Modus an `call_control_version=2` und `phone_selection=directory`. Nach der
ersten Bestätigung merkt sie den Modus pro Anlage in `telefonie.sqlite`.
Eine unterbrochene Verbindung löst keine Ersatzwahl über den Altmodus aus.

**Telefonwahl.** Aktive Nummern aus Fon sind nach dem Abgleich direkt verfügbar.
Das Telefon im Menü wählen oder ab 3.9.8 ein Lesezeichen mit einer Nebenstelle
öffnen, etwa `telepraxis-app.php?benutzer=Julia&arbeitsplatz=300`. Die App
prüft die Nummer im aktuellen Verzeichnis und lässt die Middleware die Wahl
bestätigen. Ist dasselbe Telefon bereits bestätigt, bleibt die Sitzung erhalten.
Fehlt die Nummer im Verzeichnis, bitte ein Telefon aus der Liste auswählen.
Die Kopfzeile zeigt die Nummer oder „—“.
Telefoniehinweise stehen im Telefoniebereich. Der Zugriff auf eine Nebenstelle
erteilt keine Rechte für Normal oder ROT.

**Benutzer.** App und Proxy unter demselben Web-Zugriffsschutz betreiben.
Wenn der Webserver persönliche Konten authentifiziert, kann er PHP die stabile,
eindeutige Konto-ID als `KIENZLEFON_AUTH_USER` übergeben. Ausschließlich
serverseitige Werte verwenden. Der Proxy bildet ein anlagenspezifisches
Pseudonym. Eine weitere Anmeldung übernimmt keine Wahl der alten Sitzung.
Eine bewusste neue Wahl desselben Kontos ersetzt die vorige.
Ohne diese Variable dient die PHP-Sitzung als Benutzergrenze. Mehrere Tabs
teilen sie. Der frei eingegebene Bearbeitername ist kein Login. Auf gemeinsam
genutzten Geräten vor dem Wechsel abwählen und getrennte Browserprofile oder
persönliche Anmeldungen verwenden. Nach Sitzungsende erneut auswählen.
Die gemeinsame Kontaktliste bleibt erhalten. Die Anrufliste ist je Anlage,
Benutzer und Wahl getrennt.

### Aktenaufruf

Ab App 3.9.10 und T2med-Middleware 1.8.3 entspricht der GDT-Unterordner im
Verzeichnismodus der bestätigten Nummer unter **Telefon**. Bei Auswahl der
externen Nebenstelle 300 bleibt die Nummer im Ordnernamen ebenfalls `300`.
Führende Nullen bleiben erhalten. Die bisherige Webservervariable
`KIENZLEFON_GDT_EXTENSION` und separate Rechnerzuordnungen entfallen für die App.

Beim Klick auf einen Patientennamen sendet der Proxy die Nummer aus der
geschützten Sitzung mit den gleichen Benutzer- und Auswahlwerten wie beim
Telefonstatus. Die Middleware prüft den Patiententreffer und die aktuelle
Auswahl. Erst danach legt sie einen fehlenden Unterordner an und schreibt die
Datei. Für 300 lautet der Standardpfad `/srv/kienzlefon-GDT/300/AUFRUFi.gdt`.
Die Telefonwahl allein erzeugt keine Datei.

T2med muss auf dem gewünschten Rechner den **zu dieser Nebenstelle gehörenden
Importordner** überwachen. Bei früher individuell benannten Verzeichnissen
die Einstellung in T2med prüfen. Die Bestätigung der App bezieht sich auf die
Dateiübergabe. Der eigenständige Anrufmonitor behält seine eigenen Ziele.

Bei fehlender Telefonwahl oder ohne `gdt_mode="selected_extension"` bleibt
der Aktenaufruf gesperrt. Zuerst die Middleware, dann die App aktualisieren.
Funktioniert die Übergabe trotz Auswahl nicht, die Schreibrechte des
Dienstkontos `kienzlefon-t2med` am Stammordner und am Ziel prüfen.

### Weitere Telefonieeinstellungen

**Bisheriger Modus.** Bis zur Umstellung bleibt die vorhandene
Arbeitsplatzkopplung erhalten. Bei abweichenden Kennungen wie `laptop` für
300 ist im alten Verfahren die Zuordnung in `clients` erforderlich.
`KIENZLEFON_WORKPLACE_ID` kann dort weiterhin als Vorgabe dienen.

**Rufgruppen.** Für Normal und ROT benötigt der Proxy den Basiszugang und die
zur Anlage passende `pbx_id`. Bei der Einrichtung liest er die Kennung aus
`GET /api/v2/extension-routing/access` und vergleicht sie mit einer bereits
gespeicherten Kennung. Ein bestehendes Dienstrecht `routing` gilt unmittelbar
für die gesamte Installation, auch bei einer früher leeren oder eingeschränkten
Arbeitsplatzliste. Eine erneute Kopplung oder Telefonwahl ist dafür unnötig.
Der zentrale Schalter und die Rechte je Nebenstelle, Gruppe und Richtung
gelten weiterhin. Bei älteren Schnittstellen bleibt die Übersicht lesbar,
die App sperrt Änderungen an Rufgruppen.

Bei externer Middleware im Konfigurationsmenü den absoluten Pfad der geschützten
Hauptschlüsseldatei angeben. Die Begleitdateien mit den Endungen `.lookup` und
`.workplace` müssen daneben liegen. Die manuelle Eingabe eines einzelnen
Schlüssels reicht für die Übersicht und bei entsprechendem Dienstrecht für
die Rufgruppen. Für die Gesprächssteuerung und die Rufnummernsuche werden
weiterhin die jeweiligen Begleitdateien benötigt.
Die Terminalprüfung bestätigt die Nebenstellenanzeige. Die Websitzung prüft die
ausgewählte Nebenstelle mit `desk` und `own_phone`. Ohne Übereinstimmung bleibt
die Gesprächssteuerung gesperrt. URL-Parameter und freie Browser-Header
erteilen keine Gesprächsberechtigung.

## Paket bauen

Im Projektordner `ionos` unter macOS oder Linux mit Bash und Python 3 ausführen. Das Ausgabeverzeichnis muss existieren.

```bash
bash scripts/pack.sh --output /absoluter/pfad/kienzlefon-app-4.1.1.tar.gz
```

Die Komponenten-ID und das oberste Archivverzeichnis heißen `kienzlefon-app`.
Die Positivliste `scripts/app-dateien.txt` bestimmt die Dateien aus dem Arbeitsverzeichnis einschließlich Manifest, Bash-Einstieg und Modulcode. Der Paketbau gleicht Liste, Manifest und App-Version ab. Das neue Archiv ersetzt die Ausgabe erst nach erfolgreichem Packen.

## Neuinstallation

Die Setup-Skripte laufen als root auf Linux. Der Praxisserver benötigt Python 3, PHP CLI, einen Webserver für `/var/www/html` und systemd. Auf Debian/Ubuntu richtet das Zielsetup die PHP-Erweiterungen über apt ein.

Nach der Vergabe der Inbox-Gruppe startet das Zielsetup die laufenden Apache-, nginx- und PHP-FPM-Dienste neu, damit ihre Prozesse die Gruppenrechte übernehmen. Zeigt eine bereits installierte App mit Apache und mod_php bei aufeinanderfolgenden Abrufen abwechselnd Vorgänge und eine leere Inbox, obwohl die Dateien vorhanden sind, genügt bei veraltetem Gruppenstand ein einmaliges `sudo systemctl restart apache2`.

Auf jedem beteiligten Linux-Host dieselbe Paketversion außerhalb des Webroots entpacken. Die folgenden Befehle verwenden beispielhaft `/opt/installer` als vorhandenes Entpackverzeichnis. `kanal1` durch den lokalen Zielbenutzer ersetzen und für beide Aufrufe auf dem App-Zielsystem beibehalten.

```bash
sudo tar -xzf /absoluter/pfad/kienzlefon-app-4.1.1.tar.gz -C /opt/installer
PAKET=/opt/installer/kienzlefon-app
ZIELBENUTZER=kanal1
```

### Bisherige Einzelaufrufe und Rollenmenüs

| Modul | Auswahl im Terminal | Option für Skripte |
| --- | --- | --- |
| Praxisserver | 1 · Mit Abholer | `--with-fetch` |
| Praxisserver | 2 · Ohne Abholer, lokaler Kienzlefon-Eingang | `--no-fetch` |
| Quellserver | 1 · SSH-Abrufkanal mit Formularempfang | `--with-forms` |
| Quellserver | 2 · Nur SSH-Abrufkanal für Kienzlefon mit Verschlüsseler | `--ssh-only` |

Beide Menüs öffnen sich beim Start des jeweiligen Skripts im Terminal. Enter wählt 1. Bei über die Standardeingabe automatisierten Installationen bleibt 1 die Vorgabe. Mit einer Rollenoption wird die Menüfrage übersprungen.

**Praxisserver mit lokaler Direktablage.** Zielsetup starten und 2 wählen.

```bash
sudo bash "$PAKET/zielserver-vorbereiten-v1.8.sh" --user "$ZIELBENUTZER"
```

Der Dialog fragt nach den beiden Adminpasswörtern und richtet App, SMS-Konfiguration und lokale Inbox ein. Das ausgegebene Verzeichnis `/srv/telepraxis/<Zielbenutzer>/inbox` im lokalen Kienzlefon als Ziel der Direktablage einstellen. Der schreibende Dienst benötigt Zugriff auf diese Inbox. SSH-Schlüssel, entfernte Zugangsdaten und Fetch-Dienst entfallen bei dieser Erstinstallation.

Für einen verschlüsselten Abruf von einem anderen Host gelten die folgenden drei Schritte.

### 1. Öffentliche Schlüssel für den entfernten Host vorbereiten

```bash
sudo bash "$PAKET/zielserver-vorbereiten-v1.8.sh" --prepare-keys --user "$ZIELBENUTZER"
```

Dieser Schritt richtet Kanalbenutzer, Gruppe, Home und Schlüsselverzeichnis ein. Er kann vor der Installation von PHP, Webapp und Fetch-Dienst ausgeführt werden. Bestehende Paare werden geprüft und weiterverwendet. Fehlt nur der öffentliche Teil, wird er vom vorhandenen privaten Schlüssel abgeleitet. Fehlt der private Teil eines vorhandenen Paars oder stimmen die Schlüssel nicht überein, bricht die Vorbereitung ab.

| Öffentliche Datei auf dem App-Zielsystem | Übergabe |
| --- | --- |
| `/srv/telepraxis/<Zielbenutzer>/telepraxis_decrypt_public.pem` | Dem Fon-Setup als „Pfad zur Telepraxis-Public-Key-PEM-Datei“ übergeben. Bei getrenntem Fon-Host diese öffentliche Datei dorthin kopieren. Bei aktiviertem Formularempfang geht derselbe PEM-Block zusätzlich an das Empfangs-PHP. |
| `/srv/telepraxis/<Zielbenutzer>/.ssh/telepraxis_fetch_key.pub` | Beim Einrichten des Quellkanals die eine SSH-Zeile übergeben. Sie kommt in `authorized_keys` des Abrufbenutzers. |

Die privaten Schlüssel `telepraxis_decrypt_private.pem` und `.ssh/telepraxis_fetch_key` bleiben auf dem App-Zielsystem.

### 2. Abrufkanal auf dem gewählten Quellserver einrichten

Nur für den Formularempfang bei Bedarf die Webbasis einrichten. Für den reinen Fon-Kanal genügt ein laufender OpenSSH-Server mit SCP/SFTP und `sha256sum`.

```bash
sudo bash "$PAKET/quellserver-vorbereiten-nginx-v1.2.sh"
```

Auf dem vorbereiteten Quellserver pro Abrufkanal ausführen.

```bash
sudo bash "$PAKET/quellserver-benutzer-erzeugen-v1.8.sh"
```

Beide Varianten fragen den **Abrufbenutzer auf dem Quellserver** und dessen öffentlichen SSH-Schlüssel ab. Bei Auswahl 2 ist der Kanal damit eingerichtet. Im Kienzlefon-Verschlüsseler `/srv/telepraxis/<Abrufbenutzer>/inbox` als Lieferverzeichnis und den öffentlichen RSA-Schlüssel aus Schritt 1 einstellen. Kienzlefon benötigt Schreibzugriff auf die Liefer-Inbox sowie Zugriff auf die Quittungen unter `.kienzlefon-ack/`. Dafür steht die Gruppe `tp-<Abrufbenutzer>` bereit.

Bei Auswahl 1 fragt der Installer zusätzlich nach dem RSA-Public-Key als vollständigem PEM-Block und dem IONOS-Secret. Er installiert `telepraxis-receive-<ssh-benutzer>.php` und `kontakt-<ssh-benutzer>.php` mit gemeinsamer kanalbezogener OTP-Datenbank. Den ausgegebenen PSK als `X-TP-Token` für den IONOS-Endpunkt verwenden.

### 3. App und Fetch-Dienst auf dem App-Zielsystem einrichten

```bash
sudo bash "$PAKET/zielserver-vorbereiten-v1.8.sh" --with-fetch --user "$ZIELBENUTZER"
```

Der Dialog fragt nach Quellhost, SSH-Benutzer des Quellkanals, Port und den zwei Adminpasswörtern. Er verwendet die in Schritt 1 vorbereiteten Schlüssel und prüft den [SSH-Zugang des Abholers](#ssh-zugang-des-abholers). Anschließend installiert er App, SMS-Bibliotheken, Telefonie-PHP, JavaScript, Schema, das kanalspezifische Fetch-Skript und daneben `telepraxis-audio-delivery.py`. Der Fetch-Dienst läuft als Zielbenutzer und verwendet SSH mit Hostschlüsselprüfung.

Für die Schlüsselvorbereitung werden OpenSSL, OpenSSH-Client und util-linux (`runuser`, `flock`) benötigt. Für den Audio-Abholer installiert das Zielsetup unter Debian/Ubuntu auch `python3-cryptography`, `jq`, `openssl` und `openssh-client`. Auf anderen Systemen müssen diese Programme vor dem Start bereitstehen. Der Quellkanal braucht `sha256sum` sowie Schreibzugriff auf `.kienzlefon-ack/` unter seiner Liefer-Inbox. Die Kienzlefon-Quittungsverarbeitung benötigt dort Lese- und Löschrechte.

Der Nachweis je Vorgangs-ID liegt unter `<LOCAL_PULL_DIR>/.vorgang-v1/` auf dem Zielsystem. Er gehört dauerhaft zur jeweiligen Inbox und in ihre konsistente Sicherung, auch nach Papierkorb und endgültiger Löschung. Er enthält Quittungsdaten und Versuchszähler. Die App steuert die WAV-Aufbewahrung über `TELEPRAXIS_AUDIO_RETENTION_DAYS`. Der Wert `0` deaktiviert die zeitgesteuerte Löschung. Beim Verschieben in den Papierkorb löscht die App die WAVs weiterhin.

Beim Start aus dem entpackten Paket verwenden Setup und Updater automatisch die Programmdateien neben dem jeweiligen Skript, unabhängig vom aktuellen Arbeitsverzeichnis. `--source-dir` wählt eine andere lokale Quelle. Fehlt eine für die gewählte Rolle benötigte Datei, bricht das Setup vor der Einrichtung ab. Ein separat kopiertes Setup-Skript bezieht benötigte Programmdateien weiterhin online. Für Betriebssystempakete verwendet der Zielhost seine üblichen Paketquellen.

## Bestehende App aktualisieren

Auf dem App-Zielsystem für beide Befehle dasselbe entpackte Paket und dieselben Zielpfade verwenden. Bei Erfolg des Prüflaufs folgt die Installation.

```bash
sudo bash "$PAKET/kienzlefon-app-update-v1.0.sh" --source-dir "$PAKET" --check &&
  sudo bash "$PAKET/kienzlefon-app-update-v1.0.sh" --source-dir "$PAKET" --yes
```

Der Standard-Webroot ist `/var/www/html`. Einen vorhandenen Worker erkennt der Updater unter `/opt/telepraxis-sms`. Bei abweichenden Pfaden beiden Befehlen dieselben Optionen `--webroot VERZEICHNIS`, `--worker-dir VERZEICHNIS` und gegebenenfalls `--web-service DIENST` und `--worker-service DIENST` mitgeben. Alle sechs Worker-Dateien einschließlich der drei Empfangsmodule gehören zu diesem Update. Der Prüflauf arbeitet ohne Dienständerung. Das Update startet nur zuvor aktive Dienste. [Details zu Erhalt, Sicherung und Rollback](APP-UPDATE.md)

Der Updater erkennt vorhandene Kanal-Abholer unter `/usr/local/bin/telepraxis_fetch_and_decrypt_<kanal>.sh`. Bei abweichendem Installationsverzeichnis beiden Aufrufen `--fetch-dir VERZEICHNIS` mitgeben. Ein Ziel mit reiner Direktablage braucht keinen Abrufkanal.
## Nebenstellenanzeige im bisherigen Universalinstaller ab 1.9

Im Praxis-Rollenmenü unter **5** eine Telefoniequelle wählen. **Lokaler Asterisk** zeigt den Status numerischer PJSIP-Endpunkte an. Ein eigener Dienst liest die Anlage alle drei Sekunden und stellt dem Webserver einen Statusauszug bereit. **Externe T2med-Middleware** benötigt die private Basisadresse und den dort eingerichteten App-Dienstschlüssel. Auf der Middleware erlaubt `installer/install.sh --app-source-ip IP` die Quelladresse des App-Servers. **T2med hier installieren** verwendet das vollständige Middleware-Paket ab 1.5.2 und verbindet die lokale App. Die Prüfung verlangt eine echte Nebenstellenliste. Ein Browser ohne gespeicherte Telefonie-Einstellung übernimmt die aktivierte Anzeige beim Laden.

Bei vorhandener App lässt sich die lokale oder externe Quelle auch direkt aus dem App-Paket mit `sudo python3 scripts/telefonie-einrichten.py asterisk` oder `sudo python3 scripts/telefonie-einrichten.py extern` wählen. `pruefen` kontrolliert den wirksamen App-Zugang.
