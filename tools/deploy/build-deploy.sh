#!/usr/bin/env bash
#
# NATOPERA — safe deployment builder.
#
# Builds a production ZIP from the working `app/` folder ONLY, after passing
# every guard. Fails closed: if any guard fails, NO archive is produced.
#
#   ./tools/deploy/build-deploy.sh              # full build (guards + schema)
#   ./tools/deploy/build-deploy.sh --skip-db    # skip the DB guard (offline)
#   PHP_BIN=/usr/bin/php8.2 ./tools/deploy/build-deploy.sh
#
# Output: dist/natopera-app-deploy-YYYY-MM-DD-HHMM.zip
#         dist/natopera-app-deploy-YYYY-MM-DD-HHMM-MANIFEST.txt
#
# This script NEVER writes inside app/ and NEVER deletes anything.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SRC="$ROOT/app"          # HARDCODED. Not a parameter. See "provenance" below.
DIST="$ROOT/dist"
SKIP_DB=0

for arg in "$@"; do
  case "$arg" in
    --skip-db) SKIP_DB=1 ;;
    -h|--help) sed -n '2,18p' "${BASH_SOURCE[0]}"; exit 0 ;;
    *) echo "unknown option: $arg" >&2; exit 2 ;;
  esac
done

hr () { printf '%s\n' "────────────────────────────────────────────────────────────"; }
die () { echo ""; echo "  BUILD ABORTED: $*" >&2; exit 1; }

echo ""
hr
echo "  NATOPERA deployment builder"
hr

# ─── 0. PHP CLI detection (no hardcoded path) ───────────────────────────────
# Requires PHP >= 8.0 — this project fails on the XAMPP 7.4 CLI.
detect_php () {
  local candidates=()
  [[ -n "${PHP_BIN:-}" ]] && candidates+=("$PHP_BIN")
  command -v php    >/dev/null 2>&1 && candidates+=("$(command -v php)")
  command -v php8.4 >/dev/null 2>&1 && candidates+=("$(command -v php8.4)")
  command -v php8.3 >/dev/null 2>&1 && candidates+=("$(command -v php8.3)")
  command -v php8.2 >/dev/null 2>&1 && candidates+=("$(command -v php8.2)")
  command -v php8.1 >/dev/null 2>&1 && candidates+=("$(command -v php8.1)")
  candidates+=(
    /opt/homebrew/bin/php
    /usr/local/bin/php
    /usr/bin/php
    /opt/cpanel/ea-php82/root/usr/bin/php
    /opt/cpanel/ea-php81/root/usr/bin/php
  )
  for c in "${candidates[@]}"; do
    [[ -x "$c" ]] || continue
    if "$c" -r 'exit(PHP_VERSION_ID >= 80000 ? 0 : 1);' >/dev/null 2>&1; then
      echo "$c"; return 0
    fi
  done
  return 1
}

PHP="$(detect_php)" || die "no PHP >= 8.0 CLI found. Set PHP_BIN=/path/to/php and retry."
echo "  php     : $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

# ─── 1. Sanity: are we actually in the project root? ────────────────────────
[[ -f "$ROOT/spark" && -d "$SRC" && -f "$SRC/Config/Paths.php" ]] \
  || die "'$ROOT' does not look like the NATOPERA project root."
echo "  source  : $SRC"

# ─── 2. PROVENANCE TRIPWIRE ─────────────────────────────────────────────────
# The root cause of the recurring o.class_id regression was a deployment ZIP
# built from a DOWNLOADED PRODUCTION COPY rather than from working source.
# These markers only ever appear in production-derived trees.
echo ""
echo "  [1/6] provenance"
for marker in "Views-old" "__MACOSX" "Controllers/Admin/Classes-old.php"; do
  [[ -e "$SRC/$marker" ]] && die "app/ contains '$marker' — this looks like a downloaded
                 production copy, not working source. Deployments must be
                 built from app/ only. Investigate before rebuilding."
done
case "$SRC" in
  *app-live*|*backup*|*bkp*|*-old*|*" 2"*) die "forbidden source path: $SRC" ;;
esac
# app/ must not itself be an extracted archive
[[ -e "$SRC/app" ]] && die "app/app exists — app/ appears to be an extracted archive."
echo "        PASS — no production-derived markers in app/"

# ─── 3. Guard A: alias-aware o.class_id scan (source) ───────────────────────
echo ""
echo "  [2/6] SQL guard (source)"
"$PHP" "$ROOT/tools/deploy/guard-orders-class-id.php" "$SRC" "$ROOT/" \
  || die "nato_orders.class_id reference found in app/. Fix before deploying."

# ─── 4. Guard B: database relationships ─────────────────────────────────────
echo ""
if [[ $SKIP_DB -eq 1 ]]; then
  echo "  [3/6] schema guard — SKIPPED (--skip-db)"
else
  echo "  [3/6] schema guard"
  "$PHP" "$ROOT/tools/deploy/guard-schema.php" "$ROOT" \
    || die "database relationship assertions failed."
fi

# ─── 5. Stage a clean copy ──────────────────────────────────────────────────
echo ""
echo "  [4/6] staging"
STAMP="$(date +%Y-%m-%d-%H%M)"
STAGE="$(mktemp -d "${TMPDIR:-/tmp}/natopera-deploy-XXXXXX")"
cleanup () { [[ -n "${STAGE:-}" && -d "$STAGE" ]] && rm -rf "$STAGE"; }
trap cleanup EXIT

command -v rsync >/dev/null 2>&1 || die "rsync not found."
rsync -a \
  --exclude='*-old.php'   --exclude='*-old/'      --exclude='Views-old/' \
  --exclude='__MACOSX/'   --exclude='.DS_Store'   --exclude='*.zip' \
  --exclude='*.bak'       --exclude='*~'          --exclude='*.orig' \
  --exclude='*.rej'       --exclude='Tmp*.php'    --exclude='*-copy.php' \
  --exclude='*-backup.php' --exclude='backup/'    --exclude='backups/' \
  --exclude='*backup*/'   --exclude='*-bkp/'      --exclude='bkp/' \
  --exclude='* 2.*'       --exclude='* copy.*'    --exclude='.git/' \
  "$SRC/" "$STAGE/app/"

STAGED_FILES="$(find "$STAGE/app" -type f | wc -l | tr -d ' ')"
SOURCE_FILES="$(find "$SRC" -type f | wc -l | tr -d ' ')"
echo "        source $SOURCE_FILES file(s) -> staged $STAGED_FILES file(s)"

# Prove the exclusions actually bit.
for forbidden in '*-old.php' '__MACOSX' '.DS_Store' '*.zip' 'Views-old'; do
  hits="$(find "$STAGE/app" -name "$forbidden" | wc -l | tr -d ' ')"
  [[ "$hits" == "0" ]] || die "exclusion failed: $hits x '$forbidden' still staged."
done
echo "        PASS — no excluded artifacts present"

# ─── 6. Guard A again, against exactly what will ship ───────────────────────
echo ""
echo "  [5/6] SQL guard (staged tree)"
"$PHP" "$ROOT/tools/deploy/guard-orders-class-id.php" "$STAGE/app" "$STAGE/" \
  || die "staged tree failed the SQL guard."

# ─── 7. Manifest + archive ──────────────────────────────────────────────────
echo ""
echo "  [6/6] manifest + archive"

if command -v shasum >/dev/null 2>&1; then SHA="shasum -a 256"
elif command -v sha256sum >/dev/null 2>&1; then SHA="sha256sum"
else die "no shasum/sha256sum available."; fi

(
  cd "$STAGE"
  {
    echo "# NATOPERA deployment manifest"
    echo "# build      : $STAMP"
    echo "# source     : app/ (working source)"
    echo "# host       : $(hostname)"
    echo "# php        : $("$PHP" -r 'echo PHP_VERSION;')"
    echo "# files      : $STAGED_FILES"
    echo "#"
    echo "# <sha256>  <path>"
    find app -type f -print0 | LC_ALL=C sort -z | xargs -0 $SHA
  } > MANIFEST.txt
)

mkdir -p "$DIST"
OUT="$DIST/natopera-app-deploy-$STAMP.zip"
[[ -e "$OUT" ]] && die "$OUT already exists — refusing to overwrite."

command -v zip >/dev/null 2>&1 || die "zip not found."
( cd "$STAGE" && zip -qr "$OUT" app MANIFEST.txt -x '*.DS_Store' )
cp "$STAGE/MANIFEST.txt" "${OUT%.zip}-MANIFEST.txt"

ARCHIVE_SHA="$($SHA "$OUT" | awk '{print $1}')"

echo ""
hr
echo "  BUILD OK"
hr
echo "  archive  : $OUT"
echo "  manifest : ${OUT%.zip}-MANIFEST.txt"
echo "  files    : $STAGED_FILES"
echo "  size     : $(du -h "$OUT" | awk '{print $1}')"
echo "  sha256   : $ARCHIVE_SHA"
echo ""
echo "  Next: upload this archive via cPanel File Manager, extract at the"
echo "        project root, then run tools/deploy/verify-remote.php."
echo ""
