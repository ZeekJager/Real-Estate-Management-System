#!/usr/bin/env bash
# Smoke test: request every main page (logged out, then logged in as a seed
# user) and fail on HTTP 5xx or a PHP fatal error in the app container log.
set -euo pipefail

BASE="${1:-http://localhost:8000}"
JAR="$(mktemp)"
START="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
fail=0

check() {
  local path="$1" expect="$2"
  local code
  code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/$path")
  if [[ ! "$code" =~ ^($expect)$ ]]; then
    echo "FAIL $path -> $code (expected $expect)"
    fail=1
  else
    echo "ok   $path -> $code"
  fi
}

echo "== logged out"
check "" "302"
check "html/index.php" "200"
check "html/log_in_page.php" "200"
check "html/contact_page.php" "200"
check "html/sign_up_page/first_and_last_name.php" "200"
check "html/home_page.php" "200|302"
check "html/user_page/dash_board_page.php" "200|302"
check "database/ethiohomes_data_base.sql" "403|404"
check ".env.example" "403|404"
loc=$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/php/user_page/delete_buy_house.php?house_id=40")
if [[ "$loc" == *log_in_page.php ]]; then echo "ok   handlers require login"; else echo "FAIL visitor handler -> $loc"; fail=1; fi

echo "== SQL injection in the login form is rejected"
loc=$(curl -s -o /dev/null -w '%{redirect_url}'   --data-urlencode "user_name=' OR '1'='1' -- " --data-urlencode "user_password=x" --data-urlencode "log_in="   "$BASE/php/log_in_page/log_in_page.php")
if [[ "$loc" == *invalid_inputs* ]]; then echo "ok   injection rejected"; else echo "FAIL injection login -> $loc"; fail=1; fi

echo "== log in as seed user"
curl -s -o /dev/null -b "$JAR" -c "$JAR" "$BASE/html/log_in_page.php"
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" \
  --data-urlencode "user_name=${SMOKE_USER:-Eyasu}" \
  --data-urlencode "user_password=${SMOKE_PASSWORD:-eyasu12345}" \
  --data-urlencode "log_in=" \
  "$BASE/php/log_in_page/log_in_page.php")
[[ "$code" == "302" ]] || { echo "FAIL login -> $code"; fail=1; }

echo "== logged in"
for page in html/home_page.php html/all_page.php html/buy_page.php html/rent_page.php html/post_page.php \
            html/explore_page/all_property_page.php html/explore_page/featured_property_page.php \
            html/explore_page/latest_property_page.php \
            html/user_page/dash_board_page.php html/user_page/houses_page.php html/user_page/houses_for_sale.php \
            html/user_page/houses_for_rent.php html/user_page/notification_page.php html/user_page/post_page.php \
            html/user_page/profile_page.php html/user_page/update_page.php html/user_page/upload_page.php \
            "html/view_page/view_page.php?house_id=40" "html/view_page/profile_view_page.php?user_id=3" \
            "html/view_page/chat_page.php?to_user_id=3"; do
  check "$page" "200"
done

echo "== users cannot delete someone else's listing"
# House 40 belongs to seed user 3; the smoke user is seed user 1.
curl -s -o /dev/null -b "$JAR" "$BASE/php/user_page/delete_buy_house.php?house_id=40"
left=$(docker compose exec -T db mysql -uroot -N ethiohomes_data_base -e "SELECT COUNT(*) FROM house_table WHERE house_id=40" 2>/dev/null | tr -d '[:space:]')
if [[ "$left" == "1" ]]; then echo "ok   foreign listing untouched"; else echo "FAIL foreign listing deleted (count=$left)"; fail=1; fi

echo "== payments and sign-up cannot be skipped"
before=$(docker compose exec -T db mysql -uroot -N ethiohomes_data_base -e "SELECT COUNT(*) FROM transaction_table" 2>/dev/null | tr -d '[:space:]')
body=$(curl -s -b "$JAR" "$BASE/html/view_page/successfull_payment_page.php?tx_ref=eh-forged")
after=$(docker compose exec -T db mysql -uroot -N ethiohomes_data_base -e "SELECT COUNT(*) FROM transaction_table" 2>/dev/null | tr -d '[:space:]')
if [[ "$body" == *"Payment not confirmed"* && "$before" == "$after" ]]; then echo "ok   forged payment rejected"; else echo "FAIL forged payment accepted"; fail=1; fi
loc=$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/php/sign_up_page/user_recording.php")
if [[ "$loc" == *first_and_last_name.php ]]; then echo "ok   sign-up steps required"; else echo "FAIL sign-up skipped -> $loc"; fail=1; fi

if docker compose logs --since "$START" app 2>/dev/null | grep -E "PHP Fatal error|PHP Parse error"; then
  echo "FAIL: PHP fatal errors in app log"
  fail=1
fi

rm -f "$JAR"
exit $fail
