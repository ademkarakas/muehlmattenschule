#!/usr/bin/env bash
# Post-Deployment Smoke-Test für https://muehlmattenschule.de
# Verwendung: ./scripts/smoke-test.sh https://muehlmattenschule.de
set -euo pipefail

BASE_URL="${1:-https://muehlmattenschule.de}"
BASE_URL="${BASE_URL%/}"
FAILURES=0

check_status() {
    local path="$1"
    local expected="$2"
    local code
    code="$(curl -s -o /dev/null -w "%{http_code}" "${BASE_URL}${path}")"
    if [[ "${code}" != "${expected}" ]]; then
        echo "FAIL: ${path} -> HTTP ${code} (erwartet ${expected})"
        FAILURES=$((FAILURES + 1))
    else
        echo "OK:   ${path} -> HTTP ${code}"
    fi
}

check_status "/" "200"
check_status "/aktuelles" "200"
check_status "/termine" "200"
check_status "/termine.ics" "200"
check_status "/galerie" "200"
check_status "/downloads" "200"
check_status "/kontakt" "200"
check_status "/impressum" "200"
check_status "/datenschutz" "200"
check_status "/sitemap.xml" "200"
check_status "/robots.txt" "200"
check_status "/favicon.ico" "200"
check_status "/up" "200"
check_status "/admin/login" "200"
check_status "/unsere-schule" "301"
check_status "/diese-seite-existiert-nicht-404" "404"

if [[ "${FAILURES}" -gt 0 ]]; then
    echo "Smoke-Test fehlgeschlagen (${FAILURES} Fehler)."
    exit 1
fi

echo "Alle Smoke-Tests erfolgreich bestanden."

