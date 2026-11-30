#!/usr/bin/env bash
set -Eeuo pipefail
umask 022

root=/srv/openboard
export PGHOST=/var/run/postgresql PGUSER=openboard
exec 9>"$root/deploy.lock"
flock 9
if [[ ${1:-} != --initial ]]; then
    [[ -f "$root/inbox/pending" ]] || exit 0
    mv -f "$root/inbox/pending" "$root/inbox/processing"
fi

git --git-dir="$root/repository.git" fetch --no-tags origin     '+refs/heads/master:refs/remotes/origin/master'
sha=$(git --git-dir="$root/repository.git" rev-parse refs/remotes/origin/master)
previous=$(readlink "$root/current" || true)
if [[ "$previous" == "$root/releases/$sha" ]]; then
    rm -f "$root/inbox/processing"
    exit 0
fi

release="$root/releases/$sha"
mkdir -p "$release"
if [[ ! -f "$release/.built" ]]; then
    git --git-dir="$root/repository.git" archive "$sha" | tar -x -C "$release"
    chgrp -R openboard-run "$release"
    cd "$release"
    npm ci --no-audit --no-fund
    npm run build
    rm -rf node_modules
    # Build before attaching production credentials.
    php8.5 /usr/bin/composer install --no-dev --no-scripts --prefer-dist --optimize-autoloader --no-interaction
    test -s public/build/manifest.json
    touch "$release/.built"
fi

cd "$release"
ln -sfn "$root/shared/.env" .env
for directory in logs app; do
    if [[ ! -L "storage/$directory" ]]; then
        mv "storage/$directory" "storage/$directory.release"
        ln -s "$root/shared/storage/$directory" "storage/$directory"
    fi
done
# Bootstrap and compiled views are release-local.
chmod 2775 bootstrap/cache storage/framework/views
php8.5 artisan package:discover --no-interaction
php8.5 artisan optimize --no-interaction
if [[ -n "$previous" ]]; then
    # Future migrations must remain compatible with the currently serving release.
    umask 077
    pg_dump --format=custom --no-password --file="$root/backups/pre-$sha.dump.tmp" openboard
    mv "$root/backups/pre-$sha.dump.tmp" "$root/backups/pre-$sha.dump"
    umask 022
fi
php8.5 artisan migrate --force --no-interaction

switch() {
    ln -s "$1" "$root/.current.$$"
    mv -Tf "$root/.current.$$" "$root/current"
}
switch "$release"
if ! curl --silent --show-error --fail --retry 4 --retry-connrefused     --max-time 12 --resolve openboard.ir:443:127.0.0.1 https://openboard.ir/up >/dev/null ||
   ! curl --silent --show-error --fail --max-time 12     --resolve openboard.ir:443:127.0.0.1 https://openboard.ir/ >/dev/null; then
    if [[ -n "$previous" ]]; then
        switch "$previous"
    else
        rm "$root/current"
    fi
    echo 'Health check failed. Release activation reverted.' >&2
    exit 1
fi
rm -f "$root/inbox/processing"
/usr/bin/php8.5 artisan queue:restart
printf 'Activated %s\n' "$sha"
