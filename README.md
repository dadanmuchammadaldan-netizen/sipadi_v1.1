# SIPADI Operational Notes

## Deploy Guard

SIPADI clears Laravel compiled/runtime caches on container start so stale compiled Blade files do not survive deploy or restart.

Commands that must always run on deploy or restart:

```bash
php artisan optimize:clear
php artisan view:clear
php artisan config:clear
php artisan route:clear
```

This guard is executed automatically by:

- `docker/boot-php.sh`
- `docker/boot-reverb.sh`

The scripts are wired into:

- `Dockerfile`
- `Dockerfile.dev`
- `docker-compose.yml` for the `reverb` service

## Local / Production Restart Procedure

Use this after Blade/controller/view changes and before validating the app:

```bash
docker exec sipadi-php php artisan optimize:clear
docker restart sipadi-php sipadi-nginx
```

Important:

- Do not run `php artisan migrate` automatically as part of this guard.
- Database migrations remain a separate manual procedure.

## Emergency 504 / Stale Blade Procedure

If users report `504` but `storage/logs/laravel.log` shows `ViewException` with an old Blade variable name that no longer exists in source, treat it as a stale compiled view incident.

Emergency recovery commands:

```bash
docker exec sipadi-php php artisan optimize:clear
docker exec sipadi-php php artisan view:clear
docker exec sipadi-php php artisan config:clear
docker exec sipadi-php php artisan route:clear
docker restart sipadi-php sipadi-nginx
```

Quick checks after recovery:

```bash
docker exec sipadi-php sh -lc "php artisan route:list | grep suratkeluar"
curl -I http://localhost/kotakproses/suratkeluar/draft/252
```

Expected result:

- Route remains registered.
- HTTP response is no longer `504`.
- If unauthenticated, the endpoint may correctly return `302 /login`.
