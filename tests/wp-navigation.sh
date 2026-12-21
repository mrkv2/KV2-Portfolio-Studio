#!/usr/bin/env bash
# Run only against a fresh database and disposable WordPress document root on CI.
set -euo pipefail
repo="$PWD"
site_dir="$(mktemp -d)"
export KV2PS_TEST_MANIFEST="$site_dir/../kv2ps-nav-fixture-$$.json"
trap 'if [[ -n ${wp_pid:-} ]]; then kill "$wp_pid" 2>/dev/null || true; fi' EXIT
cd "$site_dir"
wp core download --quiet
wp config create --dbname=kv2ps_ci --dbuser=root --dbpass=root --quiet
wp db create --quiet
wp core install --url=http://127.0.0.1:8123 --title=Atelier --admin_user=atelier --admin_password=ephemeral-test-only --admin_email=fixture@example.test --skip-email --quiet
wp theme install astra --activate --quiet
project_dir=wp-content/plugins/kv2-portfolio-studio
mkdir -p "$project_dir"
cp -R "$repo"/{assets,includes,templates,examples,schema,kv2-portfolio-studio.php,readme.txt,uninstall.php} "$project_dir/"
wp plugin activate kv2-portfolio-studio --quiet
wp plugin install contact-form-7 flamingo --activate --quiet
mkdir -p wp-content/mu-plugins
cp "$repo/tests/quote-mail-capture.php" wp-content/mu-plugins/
wp rewrite structure '/%postname%/' --quiet
wp eval-file "$repo/tests/wp-navigation-fixture.php"
wp eval-file "$repo/tests/wp-quote-fixture.php"
wp rewrite flush --quiet
wp server --host=127.0.0.1 --port=8123 > "$site_dir/server.log" 2>&1 &
wp_pid=$!
for i in {1..15}; do if curl -sf http://127.0.0.1:8123/ -o /dev/null; then break; fi; sleep 1; done
php "$repo/tests/wp-navigation-check.php"
php "$repo/tests/wp-quote-check.php"
wp eval-file "$repo/tests/wp-quote-result.php"
python3 "$repo/tests/wp-grid-check.py" "$site_dir" "$KV2PS_TEST_MANIFEST"

# Exercise the other supported routing mode, where term archives are disabled.
wp option patch update kv2ps_settings routing_mode existing_page --quiet
wp rewrite flush --quiet
wp eval '$path = getenv("KV2PS_TEST_MANIFEST"); $m = json_decode(file_get_contents($path), true); $m["case"] = get_permalink($m["case_id"]); $m["related"] = array_map("get_permalink", $m["related_ids"]); file_put_contents($path, wp_json_encode($m));'
php "$repo/tests/wp-navigation-check.php"
