#!/usr/bin/env bash
# End-to-end HTTP tests for FeeTrack (uses curl + a cookie jar).
# Usage: BASE=http://127.0.0.1:8088/index.php bash tests/e2e_test.sh
# Run against a FRESHLY SEEDED database (schema.sql + seed.sql).
BASE="${BASE:-http://localhost/BIT-Y3-G1-224015587-SchoolFees/public/index.php}"
TMP="$(mktemp -d)"
PASS=0; FAIL=0

ok()   { PASS=$((PASS+1)); printf '  PASS  %s\n' "$1"; }
bad()  { FAIL=$((FAIL+1)); printf '  FAIL  %s\n' "$1"; }
check(){ if grep -q -- "$2" "$TMP/body"; then ok "$1"; else bad "$1 (expected: $2)"; fi; }

jar()  { echo "$TMP/$1.jar"; }
get()  { curl -s -L -b "$(jar "$1")" -c "$(jar "$1")" -o "$TMP/body" -w '%{http_code}' "$BASE?$2"; }
post() { local who=$1 route=$2; shift 2
         curl -s -L -b "$(jar "$who")" -c "$(jar "$who")" -o "$TMP/body" -w '%{http_code}' "$BASE?r=$route" "$@"; }
token(){ get "$1" "r=$2" >/dev/null; grep -o 'name="csrf_token" value="[a-f0-9]*"' "$TMP/body" | head -1 | sed 's/.*value="//;s/"//'; }
login(){ local t; t=$(token "$1" login); post "$1" login --data-urlencode "csrf_token=$t" --data-urlencode "login=$2" --data-urlencode "password=$3" >/dev/null; }

echo "== FeeTrack E2E tests against $BASE"

# TC01 login page loads
code=$(get anon "r=login"); [ "$code" = 200 ] && check "TC01 login page renders" "Log in" || bad "TC01 HTTP $code"

# TC02 wrong password rejected (generic message)
t=$(token anon login)
post anon login --data-urlencode "csrf_token=$t" -d "login=admin&password=wrong123" >/dev/null
check "TC02 wrong password rejected" "Invalid username/email or password"

# TC03 POST without CSRF token -> 403 "Session expired" page
code=$(post anon login -d "login=admin&password=Admin@123")
if [ "$code" = 403 ] && grep -q "security token (CSRF)" "$TMP/body"; then ok "TC03 missing CSRF token blocked (403)"; else bad "TC03 got HTTP $code"; fi

# TC04 registration: weak password + mismatch rejected server-side
t=$(token anon register)
post anon register --data-urlencode "csrf_token=$t" -d "username=newbie&email=newbie@test.local&password=short&password_confirm=other" >/dev/null
check "TC04 weak password rejected" "Password must be 8-72 characters"

# TC05 registration success -> viewer, then login works
t=$(token anon register)
post anon register --data-urlencode "csrf_token=$t" -d "username=newbie&email=newbie@test.local&password=Secret123&password_confirm=Secret123" >/dev/null
check "TC05 registration succeeds" "Account created"
t=$(token anon register)
post anon register --data-urlencode "csrf_token=$t" -d "username=newbie&email=other@test.local&password=Secret123&password_confirm=Secret123" >/dev/null
check "TC06 duplicate username rejected" "already taken"

login viewer newbie Secret123
get viewer "r=dashboard" >/dev/null; check "TC07 new user can log in (dashboard)" "Recent payments"
code=$(get viewer "r=students/create")
[ "$code" = 403 ] && ok "TC08 viewer role cannot open create form (403)" || bad "TC08 got HTTP $code"

# API requires auth
code=$(curl -s -o "$TMP/body" -w '%{http_code}' "$BASE?r=api/stats")
[ "$code" = 401 ] && ok "TC09 API rejects unauthenticated request (401)" || bad "TC09 got HTTP $code"

# ---- Bursar flows ----
login bursar bursar Bursar@123
get bursar "r=api/students/search&q=achol" >/dev/null
check "TC10 JSON live search returns match" '"full_name":"Achol Deng Garang"'
get bursar "r=api/students/fees&student_id=1" >/dev/null
check "TC11 JSON student fees endpoint" '"term":"2026 Term 2"'

t=$(token bursar students/create)
post bursar students/store --data-urlencode "csrf_token=$t" -d "reg_number=stu-2026-0099&full_name=Test Learner&class_level=S2" >/dev/null
check "TC12 create student (reg uppercased)" "STU-2026-0099"
SID=$(grep -o 'name="id" value="[0-9]*"' "$TMP/body" | head -1 | grep -o '[0-9]*')

t=$(token bursar students/create)
post bursar students/store --data-urlencode "csrf_token=$t" -d "reg_number=STU-2026-0099&full_name=Dup Person&class_level=S2" >/dev/null
check "TC13 duplicate reg_number rejected" "already exists"

t=$(token bursar students/create)
post bursar students/store --data-urlencode "csrf_token=$t" --data-urlencode "reg_number=STU-XSS-1" --data-urlencode "full_name=<script>alert(1)</script>" -d "class_level=S1" >/dev/null
check "TC14 script tag in name rejected by validation" "Full name may contain letters"

get bursar "r=students&q=%3Cscript%3Ealert(1)%3C%2Fscript%3E" >/dev/null
if grep -q '<script>alert(1)</script>' "$TMP/body"; then bad "TC15 reflected XSS"; else ok "TC15 search term is HTML-escaped (no XSS)"; fi

t=$(token bursar students/edit\&id=$SID)
post bursar students/update --data-urlencode "csrf_token=$t" -d "id=$SID&reg_number=STU-2026-0099&full_name=Test Learner Edited&class_level=S3" >/dev/null
check "TC16 update student" "Test Learner Edited"

t=$(token bursar fees/create)
post bursar fees/store --data-urlencode "csrf_token=$t" -d "student_id=$SID&term=2026 Term 3&amount_due=200000" >/dev/null
check "TC17 create fee record" "Fee record created"
FID=$(curl -s -b "$(jar bursar)" "$BASE?r=api/students/fees&student_id=$SID" | grep -o '"fee_id":[0-9]*' | head -1 | grep -o '[0-9]*')

t=$(token bursar fees/create)
post bursar fees/store --data-urlencode "csrf_token=$t" -d "student_id=$SID&term=2026 Term 3&amount_due=100" >/dev/null
check "TC18 duplicate term for same student rejected" "already has a fee record"

t=$(token bursar payments/create)
post bursar payments/store --data-urlencode "csrf_token=$t" -d "fee_id=$FID&amount=250000&payment_date=$(date +%F)&method=Cash" >/dev/null
check "TC19 overpayment rejected" "exceeds the outstanding balance"

t=$(token bursar payments/create)
post bursar payments/store --data-urlencode "csrf_token=$t" -d "fee_id=$FID&amount=80000&payment_date=2099-01-01&method=Cash" >/dev/null
check "TC20 future payment date rejected" "cannot be in the future"

t=$(token bursar payments/create)
post bursar payments/store --data-urlencode "csrf_token=$t" -d "fee_id=$FID&amount=80000&payment_date=$(date +%F)&method=Mobile Money" >/dev/null
check "TC21 valid payment -> receipt generated" "RCT-"
check "TC21b receipt shows new balance 120,000" "RWF 120,000.00"
PID=$(grep -o 'name="id" value="[0-9]*"' "$TMP/body" | head -1 | grep -o '[0-9]*')
[ -z "$PID" ] && PID=$(curl -s -b "$(jar bursar)" "$BASE?r=payments&q=Test+Learner" | grep -o 'payments/edit&amp;id=[0-9]*' | head -1 | grep -o '[0-9]*$')

t=$(token bursar "payments/edit&id=$PID")
post bursar payments/update --data-urlencode "csrf_token=$t" -d "id=$PID&amount=100000&payment_date=$(date +%F)&method=Card" >/dev/null
check "TC22 edit payment recalculates balance (100,000 left)" "RWF 100,000.00"

t=$(token bursar fees)
post bursar fees/update --data-urlencode "csrf_token=$t" -d "id=$FID&term=2026 Term 3&amount_due=50000" >/dev/null
check "TC23 amount_due below amount paid rejected" "cannot be less than the amount already paid"

t=$(token bursar students)
post bursar students/delete --data-urlencode "csrf_token=$t" -d "id=$SID" >/dev/null
check "TC24 delete student with fees blocked" "remove their fee records first"

t=$(token bursar payments)
post bursar fees/delete --data-urlencode "csrf_token=$t" -d "id=$FID" >/dev/null
check "TC25 delete fee with payments blocked" "Delete its payments first"

t=$(token bursar payments)
post bursar payments/delete --data-urlencode "csrf_token=$t" -d "id=$PID" >/dev/null
check "TC26 delete payment" "deleted and balance restored"
post bursar fees/delete --data-urlencode "csrf_token=$t" -d "id=$FID" >/dev/null
check "TC27 delete fee" "deleted"
post bursar students/delete --data-urlencode "csrf_token=$t" -d "id=$SID" >/dev/null
check "TC28 delete student" "deleted"

code=$(get bursar "r=users")
[ "$code" = 403 ] && ok "TC29 bursar cannot manage users (403)" || bad "TC29 got HTTP $code"

# ---- Admin: users CRUD ----
login admin admin Admin@123
get admin "r=users" >/dev/null; check "TC30 admin sees user list" "newbie"
UID_NEW=$(grep -o 'users/edit&amp;id=[0-9]*' "$TMP/body" | grep -o '[0-9]*$' | sort -n | tail -1)
t=$(token admin users)
post admin users/update --data-urlencode "csrf_token=$t" -d "id=$UID_NEW&username=newbie&email=newbie@test.local&role=bursar" >/dev/null
check "TC31 admin promotes user to bursar" "User updated"
post admin users/delete --data-urlencode "csrf_token=$t" -d "id=1" >/dev/null
check "TC32 admin cannot delete own account" "cannot delete your own account"
post admin users/delete --data-urlencode "csrf_token=$t" -d "id=$UID_NEW" >/dev/null
check "TC33 admin deletes user" "deleted"
get admin "r=api/stats" >/dev/null; check "TC34 stats API returns JSON totals" '"total_balance":'

t=$(token admin dashboard)
post admin logout --data-urlencode "csrf_token=$t" >/dev/null
check "TC35 logout" "logged out"
code=$(get admin "r=payments"); check "TC36 protected page after logout redirects to login" "Please log in"

echo "== Result: $PASS passed, $FAIL failed"
rm -rf "$TMP"
[ "$FAIL" -eq 0 ]
