# Kienzlesms mit der Kienzlefon-App 4.0.0 verbinden

Bitte auf der Clientseite die folgende SMS-API 1 der Kienzlefon-App unterstützen.
Bei der Einrichtung nur die Basis-URL der App abfragen. Alle Anwendungen teilen
sich den Versandworker, die Warteschlange und die Vorlagen der Praxis.

## Anschluss

- Mindestversion ist **Kienzlefon-App 4.0.0 einschließlich SMS-Worker**. Das SMS-Modul
  nutzt weder Kienzlefon-Telefonie noch die T2med-Middleware. Dafür gilt keine
  zusätzliche Versionsanforderung an die Telefonanlage.
- Endpunkt `POST <Basis-URL>/telepraxis-sms-api.php`. Ein vorhandenes Unterverzeichnis
  beibehalten. Aus `https://praxis.example/app/` wird
  `https://praxis.example/app/telepraxis-sms-api.php`.
- Nur im geschützten Praxisnetz. HTTPS bevorzugen. HTTP ist technisch möglich.
  Keine zusätzliche Anmeldung, Schlüssel, Tokens, Cookies, Kopplung oder SSH.
  Alle, die den Endpunkt erreichen dürfen, können senden und Vorlagen ändern.
  Keine öffentliche Weiterleitung. Den Webserver wie für die App absichern.
- Anfragen als JSON-Objekt in UTF-8 mit `Content-Type: application/json`,
  maximal 16 KiB, keine weiteren Felder und keine URL-Parameter. Native Clients
  benötigen keine Browserheader. Keine fremden Browser-Ursprünge oder Redirects.
  Weder Telefonnummern noch Inhalte protokollieren. Keine Patientennummer,
  Aktenkennung, T2med-Anmeldedaten oder sonstige Aktenfelder übertragen.
- Antworten enthalten `ok` und `api_version`. Nur Version 1 verarbeiten.
  Bei einer alten Installation, HTML, unbekannter Version oder fehlender
  Bestätigung niemals auf einen anderen Versandweg umschalten.

## 1. Verfügbarkeit und gemeinsame Vorlagen

Beim Öffnen und vor einer neuen Sendung aktuelle Daten abrufen.

```json
{"op":"info"}
```

HTTP 200

```json
{
  "ok": true,
  "api_version": 1,
  "ready": true,
  "reason_code": null,
  "route": "14b3bdccac2f41b99cd9249f8658b6a1",
  "provider": "fritz",
  "max_text_length": 70,
  "length_unit": "utf16",
  "templates_available": true,
  "templates": [
    {"id":"a8b789c8fa7e43918bfc75ce8491120a","revision":1,"name":"Rückruf","text":"Bitte melden Sie sich in der Praxis."}
  ]
}
```

- Nur bei `ready=true`, gültiger `route` und bekanntem `provider` senden.
  Der Server meldet die lokale Bereitschaft des Workers. Er sendet keine Test-SMS.
  Bei `ready=false` erklärt `reason_code` die Störung. `provider` oder `route`
  können dann null sein. Die Vorlagen bleiben separat bearbeitbar, solange
  `templates_available=true` ist. Bei false die Liste als nicht verfügbar anzeigen.
- `route` bezeichnet die konkrete Queue mit 32 kleinen Hexzeichen und bleibt
  über Updates und Neustarts erhalten. Für jeden Auftrag den ursprünglichen
  Wert aufbewahren. Eine neue Queue erhält eine neue Kennung.
- `fritz` zählt UTF-16-Codeeinheiten, höchstens 70. Ein Emoji kann zwei Einheiten
  belegen. `seven` zählt Unicode-Codepunkte, standardmäßig 612. Maßgeblich sind
  jeweils `length_unit` (`utf16` oder `codepoints`) und `max_text_length`.
  Der Client zeigt einen Zähler an. Der Server prüft erneut. Keine automatische
  Aufteilung in mehrere Aufträge.

## 2. SMS einreichen

Für jede bewusst verfasste neue SMS eine neue zufällige UUID als 32 Hexzeichen
ohne Bindestriche erzeugen. Die Kennung vor dem ersten Versuch zusammen mit dem
Auftrag sichern und bis zur Klärung beibehalten. `provider` und `route` aus
`info` übernehmen. Der Server bestimmt den konfigurierten Anbieter.

```json
{
  "op":"submit",
  "id":"0123456789abcdef0123456789abcdef",
  "route":"14b3bdccac2f41b99cd9249f8658b6a1",
  "provider":"fritz",
  "recipient":"+4917612345678",
  "message":"Bitte melden Sie sich in der Praxis."
}
```

HTTP 202 nach dauerhafter Aufnahme

```json
{"ok":true,"api_version":1,"provider":"fritz","status":"pending","accepted_at":null}
```

Genau eine deutsche Mobilfunknummer als Zeichenkette senden, bevorzugt mit
`+49`. Auch `0049` und die nationale Form mit führender Null sind zulässig.
Der Server prüft Nummernbereich und Länge. Eine Erreichbarkeitsprüfung findet
dabei nicht statt. Der endgültige frei bearbeitete Text steht vollständig in
`message`. Keine Vorlagen-ID mitsenden. Die Queue kennzeichnet externe Aufträge
mit `source_file=kienzlesms`. Es entsteht keine Karte.

## 3. Status und Akteneintrag

Für denselben Auftrag etwa alle zwei Sekunden abfragen, solange er offen ist.

```json
{"op":"status","id":"0123456789abcdef0123456789abcdef","route":"14b3bdccac2f41b99cd9249f8658b6a1"}
```

HTTP 200 bei bestätigter Annahme

```json
{"ok":true,"api_version":1,"provider":"fritz","status":"accepted","accepted_at":"2026-12-16T14:30:00.123456Z"}
```

| Status | Verhalten im Client |
| --- | --- |
| `pending` | Eingereiht. Weiter abfragen. |
| `sending` | Versand läuft. Weiter abfragen. |
| `accepted` | Erst mit gültigem `accepted_at` einmalig in der eAkte dokumentieren und nach erfolgreichem Eintrag das Fenster schließen. |
| `failed` | Vor dem Versand gescheitert. Fehler anzeigen. Keine automatische Wiederholung. |
| `uncertain` | Versand möglicherweise erfolgt. Manuell prüfen. Keine automatische Wiederholung. |

`accepted_at` ist der Zeitpunkt der vom Worker gespeicherten Annahmebestätigung
in UTC (ISO 8601). Sonst ist der Wert null. Die Annahme belegt keine Zustellung
am Mobiltelefon. Bei einem Fehler im Akteneintrag nur die Dokumentation
wiederaufnehmen. Bei unbekanntem Status oder fehlendem Zeitstempel im Zustand
`accepted` bleibt der Vorgang ungeklärt.

### Verbindungsabbruch und doppelte Kennungen

1. Nach Antwortverlust zuerst `status` mit der ursprünglichen ID und Route
   abfragen, auch nach Wiederverbindung oder Neustart.
2. Nur bei eindeutigem `404 job_not_found` auf derselben Route kann die
   ursprüngliche Anfrage unverändert mit derselben ID wiederholt werden.
   Keine neue ID, keine Ersatzroute und kein automatischer Neuversand.
3. Identische Wiederholungen liefern HTTP 200 mit dem aktuellen Status,
   auch bei parallelen Anfragen und bei bereits abgeschlossenen Aufträgen.
   Verglichen werden Anbieter, normalisierte Rufnummer und exakter Nachrichtentext.
   Abweichungen ergeben `409 id_conflict`. Ein reiner Anbieterwechsel ändert
   bereits gespeicherte Aufträge nicht.
4. Bei Routewechsel, Ausfall oder unklarem Ergebnis den Auftrag offenhalten
   und manuell klären. Ein neuer Versand erfordert eine neue bewusste Entscheidung.

## 4. Vorlage speichern oder bearbeiten

Eine Vorlage durch Anklicken in den Entwurf übernehmen und dort frei bearbeiten.
Nur die eigene Schaltfläche **SMS senden** löst einen Versand aus.
**Als Vorlage speichern** fragt nach einer Bezeichnung. Bearbeiten per Stift.
Die gemeinsame Bezeichnung umfasst 1 bis 80 Zeichen ohne Steuerzeichen.
Für den Text gilt die aktuelle SMS-Grenze. Keine personenbezogenen Vorlagen
anlegen. Alle Benutzer der Praxis sehen dieselben Texte.

Neue Vorlage ohne ID und Revision

```json
{"op":"template_save","name":"Rückruf","text":"Bitte melden Sie sich in der Praxis."}
```

HTTP 200

```json
{"ok":true,"api_version":1,"template":{"id":"a8b789c8fa7e43918bfc75ce8491120a","revision":1,"name":"Rückruf","text":"Bitte melden Sie sich in der Praxis."}}
```

Änderung mit der aus `info` übernommenen ID und Revision

```json
{"op":"template_save","id":"a8b789c8fa7e43918bfc75ce8491120a","revision":1,"name":"Rückruf","text":"Bitte rufen Sie uns zurück."}
```

HTTP 200

```json
{"ok":true,"api_version":1,"template":{"id":"a8b789c8fa7e43918bfc75ce8491120a","revision":2,"name":"Rückruf","text":"Bitte rufen Sie uns zurück."}}
```

## 5. Vorlage löschen

Kleiner Papierkorb neben jeder Vorlage. Vorher mit dem Namen bestätigen lassen,
z. B. „Vorlage ‚Rückruf‘ für alle Benutzer löschen?“ Den bereits übernommenen
SMS-Entwurf erhalten.

```json
{"op":"template_delete","id":"a8b789c8fa7e43918bfc75ce8491120a","revision":2}
```

HTTP 200

```json
{"ok":true,"api_version":1,"deleted":true}
```

Nach Speichern, Löschen, Konflikt oder Antwortverlust die Liste mit `info`
neu lesen. Keine automatische Wiederholung von Vorlagenänderungen. Bei
`template_conflict` den eigenen Entwurf erhalten und die aktuelle Vorlage
erneut auswählen lassen. Änderungen gelten auf allen Rechnern.

## Fehler

Beispiel für HTTP 409

```json
{"ok":false,"api_version":1,"error":"id_conflict"}
```

| HTTP | Fehlercode und Bedeutung |
| --- | --- |
| 400 | `invalid_request` für fehlerhaftes JSON, falsche Felder, Typen oder URL-Parameter. `invalid_id` oder `invalid_route` für ungültige Kennungen. `unknown_operation` für eine unbekannte Operation. |
| 403 | `network_forbidden` für eine nicht zugelassene Herkunft. `origin_forbidden` für eine fremde Browserseite. |
| 404 | `job_not_found` für eine unbekannte Auftragskennung auf der bestätigten Route. Ein allgemeines Webserver-404 zählt nicht. |
| 405 | `method_not_allowed` bei anderen Methoden als POST. |
| 409 | `id_conflict` für abweichende Auftragsdaten. `route_changed` für eine andere Queue. `provider_changed` für einen geänderten Anbieter. `template_conflict` für geänderte oder fehlende Vorlagen. |
| 413 | `request_too_large` für mehr als 16 KiB. |
| 415 | `json_required` für einen falschen Medientyp. |
| 422 | `invalid_recipient`, `empty_text`, `text_too_long` oder `invalid_name`. Eingabe korrigieren. |
| 503 | `sms_disabled` für deaktivierte SMS. `queue_disabled` für direkten App-Versand ohne Queue. `queue_missing` für eine fehlende Queue. `queue_unavailable` bei Konfigurations- oder Datenbankproblemen. `worker_unavailable` bei fehlender aktueller Betriebsbereitschaft. `provider_unavailable` bei nicht eingerichtetem Anbieter. `templates_unavailable` bei nicht verfügbarem Vorlagenspeicher. |

Bei `info` erscheinen die Versandhindernisse aus der letzten Zeile als
`reason_code` bei `ready=false`. Netzwerkfehler und nicht auswertbare
Antworten bestätigen keinen Auftrag.
