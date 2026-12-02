#!/usr/bin/env bash
# Smoke test: request every main page (logged out, then logged in as a seed
# user), check the main security guarantees, and fail on unexpected status
# codes or a PHP fatal error in the app container log.
set -euo pipefail

BASE="${1:-http://localhost:8000}"
JAR="$(mktemp)"
START="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
fail=0

pass() { echo "ok   $1"; }
flunk() { echo "FAIL $1"; fail=1; }

check() {
  local path="$1" expect="$2"
  local code
  code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/$path")
  if [[ "$code" =~ ^($expect)$ ]]; then pass "$path -> $code"; else flunk "$path -> $code (expected $expect)"; fi
}

# csrf <path>: the CSRF token embedded in a page (same cookie jar, so same session).
csrf() {
  curl -s -b "$JAR" -c "$JAR" "$BASE/$1" | grep -o 'name="csrf_token" value="[0-9a-f]*"' | head -1 | sed 's/.*value="//; s/"$//'
}

# post <path> [curl args...]: POST with the session's CSRF token, prints the redirect target.
post() {
  local path="$1"; shift
  local token
  token=$(csrf "html/log_in_page.php")
  curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" --data-urlencode "csrf_token=$token" "$@" "$BASE/$path"
}

sql() {
  docker compose exec -T db mysql -uroot -N ethiohomes_data_base -e "$1" 2>/dev/null | tr -d '[:space:]'
}

echo "== logged out"
check "" "302"
check "html/index.php" "200"
check "html/log_in_page.php" "200"
check "html/contact_page.php" "200"
check "html/sign_up_page/first_and_last_name.php" "200"
check "html/explore_page/all_property_page.php" "200"
check "html/view_page/view_page.php?house_id=40" "200"
check "html/home_page.php" "302"
check "html/user_page/dash_board_page.php" "302"
check "database/ethiohomes_data_base.sql" "403|404"
check ".env.example" "403|404"
check "php/sign_up_page/PHPMailer/get_oauth_token.php" "403|404"
loc=$(post "php/user_page/delete_buy_house.php?house_id=40")
if [[ "$loc" == *log_in_page.php ]]; then pass "handlers require login"; else flunk "visitor handler -> $loc"; fi

loc=$(post "php/home_page/subscriber_recording.php" --data-urlencode "email=smoke-$(date +%s)@example.com" --data-urlencode "subscribe=")
if [[ "$loc" == *subscribed* ]]; then pass "newsletter sign-up"; else flunk "newsletter sign-up -> $loc"; fi
loc=$(post "php/sign_up_page/user_ip_address_and_location.php" --data-urlencode "next_4=")
if [[ "$loc" == *user_national_id_and_chapa_key.php ]]; then pass "sign-up location step"; else flunk "sign-up location step -> $loc"; fi

echo "== SQL injection in the login form is rejected"
loc=$(post "php/log_in_page/log_in_page.php" --data-urlencode "user_name=' OR '1'='1' -- " --data-urlencode "user_password=x" --data-urlencode "log_in=")
if [[ "$loc" == *invalid_inputs* ]]; then pass "injection rejected"; else flunk "injection login -> $loc"; fi

echo "== log in as seed user"
loc=$(post "php/log_in_page/log_in_page.php" --data-urlencode "user_name=${SMOKE_USER:-Eyasu}" --data-urlencode "user_password=${SMOKE_PASSWORD:-eyasu12345}" --data-urlencode "log_in=")
if [[ "$loc" == *home_page.php ]]; then pass "login"; else flunk "login -> $loc"; fi

echo "== logged in"
for page in html/home_page.php html/all_page.php html/buy_page.php html/rent_page.php html/post_page.php \
            html/explore_page/all_property_page.php html/explore_page/featured_property_page.php \
            html/explore_page/latest_property_page.php \
            html/user_page/dash_board_page.php html/user_page/houses_page.php html/user_page/houses_for_sale.php \
            html/user_page/houses_for_rent.php html/user_page/notification_page.php html/user_page/post_page.php \
            html/user_page/profile_page.php html/user_page/update_page.php html/user_page/upload_page.php \
            "html/view_page/view_page.php?house_id=40" "html/view_page/profile_view_page.php?user_id=3" \
            "html/view_page/chat_page.php?to_user_id=3" "html/view_page/payment_page.php?house_id=40"; do
  check "$page" "200"
done

echo "== CSRF: state changes need POST and a valid token"
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/php/user_page/delete_buy_house.php?house_id=28")
if [[ "$code" == "405" ]]; then pass "GET delete refused"; else flunk "GET delete -> $code"; fi
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" --data "csrf_token=forged" "$BASE/php/user_page/delete_buy_house.php?house_id=28")
if [[ "$code" == "403" ]]; then pass "forged token refused"; else flunk "forged token -> $code"; fi
if [[ "$(sql "SELECT COUNT(*) FROM house_table WHERE house_id=28")" == "1" ]]; then pass "listing kept"; else flunk "listing deleted without a valid token"; fi

echo "== users cannot delete someone else's listing"
# House 40 belongs to seed user 3; the smoke user is seed user 1.
post "php/user_page/delete_buy_house.php?house_id=40" > /dev/null
if [[ "$(sql "SELECT COUNT(*) FROM house_table WHERE house_id=40")" == "1" ]]; then pass "foreign listing untouched"; else flunk "foreign listing deleted"; fi

echo "== payments and sign-up cannot be skipped"
before=$(sql "SELECT COUNT(*) FROM transaction_table")
body=$(curl -s -b "$JAR" "$BASE/html/view_page/successfull_payment_page.php?tx_ref=eh-forged")
after=$(sql "SELECT COUNT(*) FROM transaction_table")
if [[ "$body" == *"Payment not confirmed"* && "$before" == "$after" ]]; then pass "forged payment rejected"; else flunk "forged payment accepted"; fi
loc=$(post "php/sign_up_page/user_recording.php")
if [[ "$loc" == *first_and_last_name.php ]]; then pass "sign-up steps required"; else flunk "sign-up skipped -> $loc"; fi

echo "== security headers"
headers=$(curl -s -I "$BASE/html/index.php")
if grep -qi "x-content-type-options: nosniff" <<<"$headers" && grep -qi "x-frame-options" <<<"$headers"; then pass "headers present"; else flunk "security headers missing"; fi

if docker compose logs --since "$START" app 2>/dev/null | grep -E "PHP Fatal error|PHP Parse error"; then
  flunk "PHP fatal errors in app log"
fi

rm -f "$JAR"
exit $fail
