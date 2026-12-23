#!/usr/bin/env bash
# v4.1.1 – Offene Anrufe nach Rückrufnummer gruppieren und Nebenstellenliste fixieren.
# v4.0.1 – SMS-Dienst im Konfigurationsmenü einrichten und prüfen.
# v4.0.0 – SMS-API und gemeinsame Vorlagen installieren.
# v3.9.10 – Aktenaufruf für die gewählte Nebenstelle.
# v3.9.9 – GDT-Freigabe bei lokaler T2med-Middleware prüfen und reparieren.
# v3.9.8 – Bookmark-Links mit geprüfter Nebenstellenwahl.
# v3.9.7 – Schlüsselübergabe und SSH-Prüfung vor dem Start des Abholers.
# v3.9.6 – Telefonmeldungen nach 30 Sekunden oder per × ausblenden.
# v3.9.5 – Telefonwahl mit Fon 3.2 und Middleware 1.8, GDT separat.
# v3.9.4 – freie Nebenstellenwahl und gezielte Anzeigeaktualisierung.
# v3.9.3 – Telefonie mit automatischer Arbeitsplatzkopplung über T2med 1.6.2.
# v3.9.2 – gemeinsamer Einstieg für Einzelbetrieb und Modulschnittstelle 1.
set -euo pipefail
base="$(CDPATH= cd -P -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)"
if [[ ${1:-} == --alt-app || ${1:-} == --alt-kanal ]]; then
    entry=$1
    shift
    original=("$@")
    args=()
    legacy="$base/zielserver-vorbereiten-v1.8.sh"
    if [[ "$entry" == --alt-kanal ]]; then legacy="$base/quellserver-benutzer-erzeugen-v1.8.sh"; fi
    while (( $# )); do
        case "$1" in
            --help|-h|--prepare-keys|--install-lookup-timer)
                source "$legacy"
                main "${original[@]}"
                exit $? ;;
            --source-dir)
                [[ -d ${2:-} && ! -L "$2" ]] || { echo "Quellverzeichnis fehlt." >&2; exit 3; }
                if [[ ! -f "$2/modul.json" ]]; then
                    source "$legacy"
                    main "${original[@]}"
                    exit $?
                fi
                base="$(CDPATH= cd -P -- "$2" && pwd -P)"
                shift 2 ;;
            *) args+=("$1"); shift ;;
        esac
    done
    set -- "$entry" "${args[@]}"
fi
for file in kienzlefon-app-update-v1.0.sh scripts/app_modul.py; do
    [[ -s "$base/$file" && ! -L "$base/$file" ]] || { echo "Paketdatei fehlt oder ist verlinkt: $file" >&2; exit 3; }
done
command -v python3 >/dev/null && python3 -IB -c 'import sys; sys.exit(sys.version_info < (3,10))' || {
    echo "Python ab 3.10 ist erforderlich." >&2; exit 3;
}
# Der eingebettete Updater stellt Konfigurationsübernahme, Sicherung und Dienststeuerung bereit.
exec bash "$base/kienzlefon-app-update-v1.0.sh" --modul "$@"
