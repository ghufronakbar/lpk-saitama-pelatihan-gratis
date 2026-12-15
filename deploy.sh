#!/usr/bin/env bash
#
# Deploy ke cPanel lewat SSH. Penjelasan: docs/teknis/03-infra-cpanel.md#deploy
#
#   ./deploy.sh             deploy commit terakhir (HEAD)
#   ./deploy.sh --seed      sekaligus isi data wilayah + akun admin (deploy pertama)
#   ./deploy.sh --dry-run   build dan kemas saja, server tidak disentuh
#   ./deploy.sh --yes       tanpa pertanyaan konfirmasi
#
# Yang dikirim hanya isi commit. Di server, .env dan storage/ tidak pernah ditimpa.

set -euo pipefail

SSH_HOST="${DEPLOY_SSH_HOST:-saitama}"
APP_PATH="${DEPLOY_PATH:-pelatihangratis}" # relatif terhadap home cPanel
REMOTE_PHP="${DEPLOY_PHP:-/usr/local/bin/ea-php84}"
APP_URL="${DEPLOY_URL:-https://pelatihangratis.ptsaitama.com}"

# Hanya ini yang dikirim. File lain (docs, tests, node_modules, …) tidak perlu di server.
RELEASE_FILES=(
    app artisan bootstrap composer.json composer.lock config database lang
    public resources routes vendor .env.production.example
)

SEED=0
DRY_RUN=0
ASSUME_YES=0

info() { printf '\n\033[1;34m==>\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33mPERHATIAN:\033[0m %s\n' "$*" >&2; }
die() {
    printf '\033[1;31mGAGAL:\033[0m %s\n' "$*" >&2
    exit 1
}

for arg in "$@"; do
    case "$arg" in
        --seed) SEED=1 ;;
        --dry-run) DRY_RUN=1 ;;
        --yes | -y) ASSUME_YES=1 ;;
        --help | -h)
            sed -n '3,10p' "$0" | sed 's/^# \{0,1\}//'
            exit 0
            ;;
        *) die "Opsi tidak dikenal: $arg (lihat ./deploy.sh --help)" ;;
    esac
done

# Satu nama folder saja, supaya salah ketik tidak mengenai situs lain di akun ini.
[[ "$APP_PATH" =~ ^[A-Za-z0-9][A-Za-z0-9_-]*$ ]] || die "DEPLOY_PATH harus satu nama folder: '$APP_PATH'"
case "$APP_PATH" in
    public_html | www | mail | etc | ssl | logs | tmp) die "DEPLOY_PATH tidak boleh '$APP_PATH'." ;;
esac

for tool in git php composer npm tar shasum ssh curl; do
    command -v "$tool" >/dev/null || die "Perintah '$tool' tidak ditemukan di komputer ini."
done

cd "$(dirname "$0")"
COMMIT="$(git rev-parse --short HEAD)"

info "Commit $COMMIT: $(git log -1 --format=%s)"
echo "Tujuan: $SSH_HOST:~/$APP_PATH ($APP_URL)"
if [ -n "$(git status --porcelain)" ]; then
    warn "Ada perubahan yang belum di-commit. Perubahan itu TIDAK ikut dikirim:"
    git status --short >&2
fi

if [ "$DRY_RUN" = 0 ] && [ "$ASSUME_YES" = 0 ]; then
    read -r -p "Lanjut deploy? [y/N] " answer
    [[ "$answer" =~ ^[Yy]$ ]] || die "Dibatalkan."
fi

# ── Build di folder sementara, supaya vendor/ dan node_modules/ kerja tidak berubah ──

BUILD_DIR="$(mktemp -d)"
trap 'rm -rf "$BUILD_DIR"' EXIT
SRC="$BUILD_DIR/src"
ARCHIVE="$BUILD_DIR/release.tar.gz"
mkdir "$SRC"

info "Menyiapkan kode"
git archive HEAD | tar -xf - -C "$SRC"
# Vite dan Wayfinder menjalankan artisan saat build. File ini tidak ikut dikirim.
cp "$SRC/.env.example" "$SRC/.env"

info "Memasang dependensi PHP (tanpa paket dev)"
composer install --working-dir="$SRC" --no-dev --optimize-autoloader --no-interaction --no-progress --quiet

info "Build tampilan"
(
    cd "$SRC"
    npm ci --no-audit --no-fund --loglevel=error
    npm run build
)
[ -f "$SRC/public/build/manifest.json" ] || die "Build tidak menghasilkan public/build/manifest.json."

info "Mengemas"
COPYFILE_DISABLE=1 tar --no-xattrs -czf "$ARCHIVE" -C "$SRC" "${RELEASE_FILES[@]}"
CHECKSUM="$(shasum -a 256 "$ARCHIVE" | cut -d' ' -f1)"
echo "Ukuran: $(du -h "$ARCHIVE" | cut -f1 | tr -d ' '), $(tar -tzf "$ARCHIVE" | wc -l | tr -d ' ') file"

if [ "$DRY_RUN" = 1 ]; then
    info "Dry run selesai. Server tidak disentuh."
    exit 0
fi

# ── Kirim dan pasang ──

RELEASE_ID="$(date +%Y%m%d%H%M%S)-$COMMIT"

info "Mengirim ke server"
ssh "$SSH_HOST" "mkdir -p ~/$APP_PATH/.deploy && cat > ~/$APP_PATH/.deploy/$RELEASE_ID.tar.gz" <"$ARCHIVE"

info "Memasang di server"
status=0
ssh "$SSH_HOST" "bash -s -- '$APP_PATH' '$REMOTE_PHP' '$RELEASE_ID' '$CHECKSUM' '$SEED'" <<'REMOTE' || status=$?
# Dibungkus fungsi supaya bash membaca seluruh script sebelum menjalankannya.
main() {
    set -euo pipefail

    local app="$HOME/$1" php="$2" release="$3" checksum="$4" seed="$5"
    local work="$app/.deploy"
    local new="$work/new" old="$work/old" archive="$work/$release.tar.gz"
    local has_previous=0 was_down=0 item

    fail() {
        echo "GAGAL: $*" >&2
        exit 1
    }

    if ! mkdir "$work/lock" 2>/dev/null; then
        rm -f "$archive"
        fail "Deploy lain sedang berjalan. Jika yakin tidak ada, hapus folder $work/lock lalu ulangi."
    fi
    trap 'rm -rf "$HOME/'"$1"'/.deploy/lock" "$HOME/'"$1"'/.deploy/'"$release"'.tar.gz"' EXIT

    cd "$app"
    echo "$checksum  $archive" | sha256sum --check --quiet || fail "Arsip rusak saat dikirim. Ulangi deploy."

    [ -f vendor/autoload.php ] && has_previous=1
    [ -f storage/framework/down ] && was_down=1
    if [ -d "$old" ]; then
        # Deploy sebelumnya terputus: isi folder sekarang campuran, jangan dijadikan cadangan.
        echo "Deploy sebelumnya tidak selesai, dipasang ulang dari awal."
        has_previous=0
        rm -rf "$old"
    fi

    rm -rf "$new"
    mkdir -p "$new" "$old"
    tar -xzmf "$archive" -C "$new"
    (cd "$new" && "$php" artisan --version) || fail "Aplikasi tidak bisa dijalankan dengan $php. Situs tidak diubah."

    # File milik cPanel di document root: versi PHP, pengaturan PHP, dan validasi SSL.
    for item in .well-known cgi-bin .user.ini php.ini; do
        if [ -e "public/$item" ]; then cp -a "public/$item" "$new/public/"; fi
    done
    if [ -f public/.htaccess ]; then
        awk '
            /^# (php -- )?BEGIN cPanel-generated/ { keep = 1; print "" }
            keep { print }
            /^# (php -- )?END cPanel-generated/ { keep = 0 }
        ' public/.htaccess >>"$new/public/.htaccess"
    fi

    umask 077
    mkdir -p storage/app/private storage/logs storage/framework/{cache/data,sessions,views}
    if [ ! -f .env ]; then
        cp "$new/.env.production.example" .env
        echo "File .env dibuat dari .env.production.example."
    fi
    chmod 600 .env
    umask 022

    if [ "$has_previous" = 1 ] && [ "$was_down" = 0 ]; then
        "$php" artisan down --render=errors::503 --retry=15 || echo "Mode pemeliharaan gagal dinyalakan, lanjut."
    fi

    swap_in() {
        local path name
        for path in "$new"/* "$new"/.[!.]*; do
            [ -e "$path" ] || continue
            name="${path##*/}"
            case "$name" in .env | storage | .deploy) continue ;; esac
            if [ -e "$app/$name" ]; then mv "$app/$name" "$old/$name" || return 1; fi
            mv "$path" "$app/$name" || return 1
        done
    }

    restore() {
        local path name
        for path in "$old"/* "$old"/.[!.]*; do
            [ -e "$path" ] || continue
            name="${path##*/}"
            rm -rf "${app:?}/$name"
            mv "$path" "$app/$name"
        done
        rm -rf "$new" "$old"
        "$php" artisan optimize
        if [ "$was_down" = 0 ]; then "$php" artisan up; fi
    }

    abort() {
        if [ "$has_previous" = 1 ]; then
            echo "GAGAL: $1 Mengembalikan kode versi sebelumnya." >&2
            restore
            fail "Kode lama sudah aktif lagi. Perubahan database yang terlanjur jalan TIDAK dibatalkan, cek pesan di atas."
        fi
        rm -rf "$new" "$old"
        fail "$1 Situs tetap dalam mode pemeliharaan. Perbaiki, lalu jalankan deploy lagi."
    }

    swap_in || abort "Pemindahan file gagal."

    if grep -q '^APP_KEY=$' .env; then "$php" artisan key:generate --force; fi
    if [ ! -f storage/framework/down ]; then
        "$php" artisan down --render=errors::503 --retry=15
    fi

    if grep -q '^[A-Z_]*=.*ISI_DI_SERVER' .env; then
        rm -rf "$new" "$old"
        echo
        echo "Kode sudah terpasang, tetapi .env belum lengkap. Yang masih harus diisi:"
        grep '^[A-Z_]*=.*ISI_DI_SERVER' .env | cut -d= -f1 | sed 's/^/  - /'
        exit 3
    fi

    activate() {
        "$php" artisan migrate --force || return 1
        if [ "$seed" = 1 ]; then "$php" artisan db:seed --force || return 1; fi
        "$php" artisan optimize
    }

    activate || abort "Migrasi atau persiapan aplikasi gagal."

    "$php" artisan up
    rm -rf "$new" "$old"
    echo "$(date '+%Y-%m-%d %H:%M:%S') $release" >>"$work/history.log"
}
main "$@"
REMOTE

if [ "$status" = 3 ]; then
    info "Tinggal mengisi .env di server"
    echo "1. ssh -t $SSH_HOST nano $APP_PATH/.env"
    echo "2. ./deploy.sh --seed"
    exit 3
fi
[ "$status" = 0 ] || die "Deploy tidak selesai (kode $status). Lihat pesan di atas."

# ── Cek dari luar ──

info "Memeriksa $APP_URL"
health="$(curl -s -o /dev/null -m 30 -w '%{http_code}' "$APP_URL/up" || true)"
env_file="$(curl -s -o /dev/null -m 30 -w '%{http_code}' "$APP_URL/.env" || true)"
[ "$health" = 200 ] || warn "$APP_URL/up menjawab $health, seharusnya 200. Cek subdomain, SSL, dan storage/logs."
if [ "$env_file" = 200 ]; then
    die "$APP_URL/.env BISA DIBUKA UMUM. Segera arahkan document root ke ~/$APP_PATH/public."
fi

if [ "$health" = 200 ]; then
    info "Selesai. Commit $COMMIT sudah tayang di $APP_URL"
else
    info "Commit $COMMIT terpasang, tetapi situs belum terjangkau dari luar."
    exit 1
fi
