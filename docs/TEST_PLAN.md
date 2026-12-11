# FeeTrack — Test Plan

**Project:** Online School Fees Management · **Student:** Deng Mayen Deng Akol (224015587)

**Environment:** PHP 8.2.12, MariaDB 10.4.32 (XAMPP), Chrome/Edge (latest). Start each test run from a freshly imported `schema.sql` + `seed.sql`.

**Automation:** every case below is also run by [`tests/e2e_test.sh`](../tests/e2e_test.sh). Last result: **37 passed, 0 failed** (36 cases; TC21 has two assertions).

| ID | Area | Type | Steps | Expected result | Result |
|---|---|---|---|---|---|
| TC01 | Auth | Happy | Open `index.php?r=login` | Login form is shown | Pass |
| TC02 | Auth | Failure | Log in as `admin` with password `wrong123` | "Invalid username/email or password." No hint about which part was wrong | Pass |
| TC03 | Security | Failure | POST to `login` without `csrf_token` | HTTP 403 "Session expired" (invalid CSRF token) page; request not processed | Pass |
| TC04 | Auth | Failure | Register with password `short` and a different confirmation | Server error: "Password must be 8-72 characters…" | Pass |
| TC05 | Auth | Happy | Register `newbie` / `newbie@test.local` / `Secret123` | "Account created"; password stored as bcrypt hash | Pass |
| TC06 | Auth | Failure | Register `newbie` again with another email | "That username is already taken." | Pass |
| TC07 | Auth | Happy | Log in as `newbie` | Dashboard shown | Pass |
| TC08 | Authorisation | Failure | As `newbie` (viewer), open `students/create` | HTTP 403 Access denied | Pass |
| TC09 | API | Failure | Call `api/stats` without a session | HTTP 401 JSON `{"ok":false,"error":"Unauthenticated"}` | Pass |
| TC10 | API / Async | Happy | As bursar, GET `api/students/search&q=achol` | JSON containing "Achol Deng Garang" | Pass |
| TC11 | API / Async | Happy | GET `api/students/fees&student_id=1` | JSON listing "2026 Term 1" and "2026 Term 2" with balances | Pass |
| TC12 | Students (C) | Happy | Add student `stu-2026-0099`, "Test Learner", S2 | Created; reg. number saved as `STU-2026-0099`; profile shown | Pass |
| TC13 | Students | Failure | Add another student with `STU-2026-0099` | "This registration number already exists." | Pass |
| TC14 | Security / XSS | Failure | Add student named `<script>alert(1)</script>` | Rejected by validation; nothing saved | Pass |
| TC15 | Security / XSS | Failure | Open `students&q=<script>alert(1)</script>` | Search term is HTML-escaped in the page; no script runs | Pass |
| TC16 | Students (U) | Happy | Edit the student's name and class | "Student updated"; new values shown | Pass |
| TC17 | Fees (C) | Happy | Add fee "2026 Term 3", RWF 200,000 for the new student | "Fee record created" | Pass |
| TC18 | Fees | Failure | Add "2026 Term 3" again for the same student | "This student already has a fee record for 2026 Term 3." | Pass |
| TC19 | Payments | Failure | Pay RWF 250,000 against a RWF 200,000 balance | "Amount exceeds the outstanding balance…"; nothing saved | Pass |
| TC20 | Payments | Failure | Pay with date 2099-01-01 | "Payment date cannot be in the future." | Pass |
| TC21 | Payments (C) | Happy | Pay RWF 80,000 by Mobile Money today | Receipt page with `RCT-…` number; balance RWF 120,000.00 | Pass |
| TC22 | Payments (U) | Happy | Edit that payment to RWF 100,000, Card | Receipt shows balance RWF 100,000.00 | Pass |
| TC23 | Fees (U) | Failure | Edit the fee's amount due to RWF 50,000 (less than paid) | "Amount due cannot be less than the amount already paid" | Pass |
| TC24 | Students (D) | Failure | Delete the student while fees exist | "Cannot delete … remove their fee records first." | Pass |
| TC25 | Fees (D) | Failure | Delete the fee while payments exist | "Cannot delete a fee that has payments." | Pass |
| TC26 | Payments (D) | Happy | Delete the payment | "…deleted and balance restored"; fee balance back to RWF 200,000 | Pass |
| TC27 | Fees (D) | Happy | Delete the fee | "Fee record … deleted." | Pass |
| TC28 | Students (D) | Happy | Delete the student | "Student … deleted." | Pass |
| TC29 | Authorisation | Failure | As bursar, open `users` | HTTP 403 | Pass |
| TC30 | Users (R) | Happy | As admin, open `users` | List includes `newbie` | Pass |
| TC31 | Users (U) | Happy | Change `newbie`'s role to bursar | "User updated." | Pass |
| TC32 | Users (D) | Failure | Admin tries to delete their own account | "You cannot delete your own account while logged in." | Pass |
| TC33 | Users (D) | Happy | Admin deletes `newbie` | "User \"newbie\" deleted." | Pass |
| TC34 | API / Async | Happy | GET `api/stats` as admin | JSON with `total_due`, `total_paid`, `total_balance`, `collection_pct` | Pass |
| TC35 | Auth | Happy | Click **Log out** (POST + CSRF) | "You have been logged out." | Pass |
| TC36 | Session | Failure | Open `payments` after logout | Redirected to login with "Please log in to continue." | Pass |

## Manual front-end checks (browser)

| ID | Check | Expected |
|---|---|---|
| UI1 | Submit an empty Add Student form | JS shows a message under each field; no request is sent |
| UI2 | Register with mismatched passwords | "Passwords do not match." shown before submit; strength meter changes colour as you type |
| UI3 | Type in the Students search box | Table updates after ~300 ms without a page reload (DevTools → Network shows `api/students/search` JSON) |
| UI4 | Payment form: type "Uw", pick *Uwase Aline* | Fee dropdown reloads with her outstanding terms; the balance box shows the amount and caps the amount field |
| UI5 | Click **Delete** on any row | Browser confirmation dialog; Cancel keeps the record |
| UI6 | Resize the window to under 720 px | Hamburger menu appears; tables become stacked cards; no horizontal scroll |
| UI7 | Open a receipt → **Print receipt** | Print preview shows only the receipt (nav and footer hidden) |
| UI8 | Leave the app idle for more than 30 minutes, then click a link | Redirected to login with "Your session expired." |
