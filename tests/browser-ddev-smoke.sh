#!/usr/bin/env bash
# Opt-in authentifizierter Browser-Smoke gegen die laufende DDEV-Umgebung.
# Prüft: Login, Menü-Eintrag "Kapazität" (Standalone-Navigation), App-Seite rendert.
# Voraussetzungen: DDEV-Projekt läuft, App ist aktiviert (occ app:enable flz_kapazitaet),
# google-chrome auf dem Host installiert.
# Nutzung: tests/browser-ddev-smoke.sh  (KAP_BASE_URL/KAP_BROWSER_USER/KAP_BROWSER_PASSWORD optional)
set -euo pipefail

base_url="${KAP_BASE_URL:-https://nextcloud-dev.ddev.site}"
user="${KAP_BROWSER_USER:-admin}"
password="${KAP_BROWSER_PASSWORD:-admin}"
workdir="$(mktemp -d)"
chrome_profile="$workdir/chrome-profile"
chrome_log="$workdir/chrome.log"
screenshot="$workdir/flz-kapazitaet-browser.png"
chrome_pid=''

cleanup() {
    if [[ -n "$chrome_pid" ]] && kill -0 "$chrome_pid" >/dev/null 2>&1; then
        kill "$chrome_pid" >/dev/null 2>&1 || true
        wait "$chrome_pid" >/dev/null 2>&1 || true
    fi
    sleep 0.2
    rm -rf "$workdir" 2>/dev/null || true
}
trap cleanup EXIT

mkdir -p "$chrome_profile"
google-chrome \
    --headless=new \
    --disable-dev-shm-usage \
    --no-sandbox \
    --ignore-certificate-errors \
    --remote-allow-origins='*' \
    --remote-debugging-port=0 \
    --user-data-dir="$chrome_profile" \
    about:blank >"$chrome_log" 2>&1 &
chrome_pid=$!

for _ in $(seq 1 100); do
    [[ -s "$chrome_profile/DevToolsActivePort" ]] && break
    if ! kill -0 "$chrome_pid" >/dev/null 2>&1; then
        echo 'Headless Chrome wurde unerwartet beendet.' >&2
        sed -n '1,120p' "$chrome_log" >&2
        exit 1
    fi
    sleep 0.1
done
if [[ ! -s "$chrome_profile/DevToolsActivePort" ]]; then
    echo 'Chrome stellte innerhalb des Zeitlimits keinen DevTools-Port bereit.' >&2
    exit 1
fi
cdp_port="$(sed -n '1p' "$chrome_profile/DevToolsActivePort")"

KAP_CDP_PORT="$cdp_port" \
KAP_BASE_URL="$base_url" \
KAP_BROWSER_USER="$user" \
KAP_BROWSER_PASSWORD="$password" \
KAP_BROWSER_SCREENSHOT="$screenshot" \
node "$(dirname "$0")/js/browser-ddev-smoke.mjs"

if [[ ! -s "$screenshot" ]]; then
    echo 'Die App-Seite wurde nicht als temporärer Sichtnachweis erfasst.' >&2
    exit 1
fi

echo 'flz_kapazitaet DDEV-Browser-Smoke: OK'
