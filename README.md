# TravelTrip

TravelTrip is a travel booking demo with a React and Bootstrap 5 frontend in `frontend/` and a PHP 8.1+ backend using PDO and MySQL. It also supports the MariaDB server bundled with XAMPP.

## Project goal

The Tour and Travels Management System project brings a travel agency's customer, agent, membership, booking, payment, and reporting records into one web app. The current app covers customer registration and sign-in, package discovery and administration, booking requests and decisions, destination weather, packing checklists, and Surprise Destination.

## Implementation order

Each row is a feature that can be reviewed and committed on its own.

| Order | Feature | Status |
| --- | --- | --- |
| 1 | Administrator customer directory with name and email search | Implemented |
| 2 | Administrator customer name editing | Implemented |
| 3 | Administrator customer creation, profile updates, retirement, and restoration | Implemented |
| 4 | Travel agent accounts, assistance requests, and booking assignments | Implemented |
| 5 | Standard and Pro plans, Braintree Sandbox enrollment, and expiry | Implemented |
| 6 | Booking details, status filters, pending-request edits, cancellation, and history | Implemented |
| 7 | Test-only payment records | Braintree Sandbox for Pro memberships and approved tours |
| 8 | Customer and booking reports with departure-date filters | Implemented |
| 9 | Departure readiness with permit and booking deadlines, packing tasks, and a weather contingency plan | Planned |

The presentation also lists mobile apps, AI recommendations, supplier integrations, payment gateways, translation, and loyalty as future enhancements.

The PDF and PowerPoint call for customer add, update, delete, and search, agent records, membership plans and expiry, booking records, payment records, and reports. The admin and agent data-flow diagrams also show destination administration, agent sign-in, service management, and booking changes and cancellation. Verified contact changes, account retirement, agent-to-booking assignment, and detailed booking history are implementation choices. HTTPS, restricted database credentials, account recovery, administrator MFA, and audit logs are deployment and security work beyond the presentation's secure admin login requirement.

## Pending work

| Priority | Work | Status |
| --- | --- | --- |
| 1 | Add agent-owned package and service administration and agent reports from the presentation. | Pending |
| 2 | Add an administrator payment report and refund handling for paid tours. | Pending |
| 3 | Add administration screens for destinations and package services. | Pending |
| 4 | Reconcile the PDF and PowerPoint diagrams and data dictionary with the completed modules. Update the demo walkthrough with the final screens. | Pending |

Departure readiness is an optional follow-up. Public hosting has a separate checklist under [Sign-in security](#sign-in-security).

## PDF and PowerPoint diagram comparison

| Diagram | Implementation and remaining differences |
| --- | --- |
| System flow | Registration, sign-in, tour browsing, booking requests, admin approval, sandbox payment, weather, packing and Surprise Destination are implemented. Cart and save-for-later are pending. |
| Context DFD | Customers, admins and agents interact with the app, and weather comes from an external API. E-tickets, invoices and outbound notifications are pending. |
| Customer DFD | Registration, search, booking history, weather and checklists are implemented with the existing inputs. Surprise Destination uses trip type and budget. The diagram also shows duration, month and departure city filters. |
| Admin DFD | Customer, agent, package and booking management and booking reports are implemented. Destination administration and broader reports are pending. |
| Travel-agent DFD | Admin-created agent accounts, sign-in, assigned requests and linked booking creation, updates and cancellation are implemented. Agent-owned catalog and service edits and agent reports are pending. |
| ER diagram and data dictionary | Customers place bookings for packages, and packages belong to destinations. The schema uses shared user accounts, package-linked services, packing checklists keyed by user and package, and destination-linked Surprise Destination entries. Membership plans, Braintree payments and agent requests extend the diagram. |

## Demo memberships and travel agents

Import the updated schema before running the new code. Standard is free and applies automatically to every customer without an active Pro term. It includes self-service booking, weather, and packing checklists. Pro adds Surprise Destination and travel-agent assistance with bookings, services, and destination planning.

On **Membership**, a signed-in customer can open Braintree Sandbox checkout for a 30-day Pro term. An approved sandbox payment activates Pro. Successful renewals extend the current expiry. The page shows Braintree test payment results and transaction IDs. Earlier simulator records do not grant Pro access.

Run `composer install --working-dir=backend` to install the PHP SDK. Copy the `braintree` section from `backend/config.example.php` to the ignored `backend/config.local.php` and enter your Sandbox API keys there. Set `merchant_account_id` to the ID of the processing account from the Sandbox Control Panel. The checkout defaults to INR 499.00. For a sandbox processing account in another currency, set `currency` to that account's currency and enter the agreed test amount using two decimal places in `amount`. Set `paypal` to `true` after linking a PayPal Sandbox account to Braintree if you want to offer PayPal alongside cards.

To test by card, use Braintree's test Visa number `4111111111111111`, a future expiry, and a three-digit CVV. To review an uncertain result, search the Sandbox Control Panel for the order reference displayed by checkout before accepting another payment.

An administrator opens **Travel agents** to create agent accounts and assign customer requests. Agents use the regular sign-in screen and see their assigned requests. An agent can create a pending booking for a customer from an assigned booking request, edit or cancel a linked booking while the assignment is open, and send a response that resolves the request. Administrators approve or decline bookings. Customers can see responses under **Agent assistance**.

Standard and Pro customers can request a tour. Once an administrator confirms the request, its owner can open **Pay for trip** from **My bookings**. The Braintree Sandbox payment is recorded separately from membership payments. For a USD sandbox processing account, the tour checkout shows the INR booking total, the sandbox USD charge, and the configurable demo rate (`tour_usd_inr_per_dollar`, default ₹100 per USD). For an INR account it uses the original booking total. Paid or processing bookings require administrator support for cancellations because automatic refunds are pending.

While Pro is active, paying for an approved tour requested within a successful Pro term unlocks a Surprise Destination wheel spin. The header and page banner show unclaimed rewards. Each spin selects an active package at a different destination and records it against the source booking. Reserving the prize creates a separate pending booking for one traveler at ₹0. The customer picks a departure date and an administrator confirms availability. The complimentary booking bypasses Braintree.

## Commit and push README updates

Run these commands from the source checkout. Staging `README.md` by name keeps local scratch files out of the commit. Pushing `main` also publishes any earlier local commits on that branch.

```powershell
Set-Location D:\octCoding\sahil
git add -- README.md
if ($LASTEXITCODE -ne 0) { throw 'Git staging failed.' }
git commit -m "Document remaining project scope"
if ($LASTEXITCODE -ne 0) { throw 'Git commit failed.' }
git push origin main
```

## What to build beyond the presentation

ORN already offers bundled journeys, tour managers, on-trip support, and an app with itineraries, documents, and updates. Checkfront offers booking availability, payments, and reporting. These products establish a baseline for the agency tools above. [ORN journeys](https://www.orn.com/tours/about-orn) · [ORN app](https://play.google.com/store/apps/details?hl=en-IN&id=com.orn.app.travel) · [Checkfront](https://www.checkfront.com/industries/tours/)

TravelTrip can build on its weather and packing features by giving travelers and small Indian agencies a shared departure checklist. Start with staff-entered permit and booking deadlines, traveler packing tasks, and a prewritten backup plan for weather-sensitive activities. Show which tasks remain open and flag forecast information when it becomes available near departure. This is a product hypothesis for TravelTrip to validate with agencies.

## Run locally with XAMPP on Windows

These PowerShell commands assume XAMPP is installed at `D:\xammp` and Git is on your PATH. If your installation is elsewhere, replace `D:\xammp` in the commands. Node.js is only needed for the React UI.

### 1. Clone TravelTrip into htdocs

Run this once for a fresh deployment. The working files go into `htdocs\roamwell` while Git metadata stays outside Apache's document root. The project-level `.htaccess` restricts the app to local requests, disables directory listings, and blocks HTTP access to dotfiles.

```powershell
$xampp = 'D:\xammp'
$project = Join-Path $xampp 'htdocs\roamwell'
$repo = 'https://github.com/MaahinVPanchal/TravelTrip.git'

if (Test-Path -LiteralPath $project) {
    throw "The project folder already exists. Use the update command below."
}

git clone --separate-git-dir "$xampp\roamwell.git" $repo $project
if ($LASTEXITCODE -ne 0) { throw "TravelTrip clone failed." }

@'
Options -Indexes
Require local
<FilesMatch "^\.">
    Require all denied
</FilesMatch>
'@ | Set-Content -LiteralPath (Join-Path $project '.htaccess') -Encoding ascii
```

To deploy commits from an existing local checkout, set `$repo = 'D:\octCoding\sahil'` before running the clone. For an existing deployment, run the following to pull commits from the source configured when you cloned it.

```powershell
git -C D:\xammp\htdocs\roamwell pull --ff-only
```

### 2. Start Apache and MySQL from PowerShell

If XAMPP's Apache or MySQL is already running, skip the corresponding command. Open two PowerShell windows and keep both open while the servers run.

**Apache window**

```powershell
& 'D:\xammp\apache_start.bat'
```

**MySQL window** (XAMPP's bundled MariaDB)

```powershell
& 'D:\xammp\mysql_start.bat'
```

Open [the XAMPP dashboard](http://localhost/dashboard/) to check Apache. In a third PowerShell window, check that the database server answers on port 3306.

```powershell
& 'D:\xammp\mysql\bin\mysql.exe' --no-defaults -h 127.0.0.1 -P 3306 -u root -e 'SELECT VERSION();'
```

### 3. Import the database

Run the import for a fresh database or as part of upgrading an existing deployment. For an upgrade, import the new schema from your source checkout before pulling the new PHP code into XAMPP. If the command below still points at the previous deployment, use `source D:/octCoding/sahil/backend/schema.sql` instead. The schema adds customer profiles and booking history, allows cancelled bookings, and preserves existing account and booking IDs. Existing bookings get a starting history snapshot dated at the import.

```powershell
& 'D:\xammp\mysql\bin\mysql.exe' --no-defaults -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 -e 'source D:/xammp/htdocs/roamwell/backend/schema.sql'
& 'D:\xammp\mysql\bin\mysql.exe' --no-defaults -h 127.0.0.1 -P 3306 -u root -D roamwell -e 'SELECT COUNT(*) AS active_trips FROM tour_packages WHERE active = 1;'
```

The schema creates the `roamwell` database and seeds 16 active trips on a new install. The 12 additional itineraries and travel tips are based on Ministry of Tourism destination guides. Prices and inclusions are sample data, and bookings are requests within TravelTrip. [Incredible India itineraries](https://www.incredibleindia.gov.in/en/trips/trip-listing) · [Rajasthan destinations](https://www.incredibleindia.gov.in/en/destinations/rajasthan)

You can also import `D:\xammp\htdocs\roamwell\backend\schema.sql` using the server-level **Import** tab in [phpMyAdmin](http://localhost/phpmyadmin/).

The app defaults to `127.0.0.1:3306`, database `roamwell`, and XAMPP's local `root` account with an empty password. If you changed the database port or credentials, use those settings in the commands above. If root has a password, add `-p` to prompt for it. Copy the PHP config example and edit the local copy to match your settings.

```powershell
Set-Location D:\xammp\htdocs\roamwell
Copy-Item .\backend\config.example.php .\backend\config.local.php
notepad.exe .\backend\config.local.php
```

### 4. Create accounts and check the UI

Generate a local administrator account once. Save the password printed in PowerShell.

```powershell
Set-Location D:\xammp\htdocs\roamwell
& 'D:\xammp\php\php.exe' .\backend\create-admin.php admin@example.com
```

| Page | What to verify |
| --- | --- |
| [Explore trips](http://localhost/roamwell/backend/) | The Roamwell home page loads and displays the sample tours. |
| [Register](http://localhost/roamwell/backend/index.php?page=register) | Create a demo customer in an InPrivate window. |
| [Sign in](http://localhost/roamwell/backend/index.php?page=login) | Sign in with the generated administrator credentials in your regular window. The header displays the signed-in email and the Administrator or Customer role next to **Sign out**. |
| [Admin dashboard](http://localhost/roamwell/backend/index.php?page=admin) | The dashboard opens after admin sign-in. Select **Customers**. |
| [Customers](http://localhost/roamwell/backend/index.php?page=customers) | Add and search for a customer, edit their profile, or retire and restore access. |
| [My bookings](http://localhost/roamwell/backend/index.php?page=trips) | Filter by status and open a booking to edit a pending request, cancel, or review history. |
| [Reports](http://localhost/roamwell/backend/index.php?page=reports) | As an admin, filter by departure dates and view booking counts, status totals, and package summaries. |

### 5. Run the React UI if needed

With Node.js 22.12+ installed and Apache and MySQL running, open another PowerShell window.

```powershell
Set-Location D:\xammp\htdocs\roamwell\frontend
npm.cmd install
npm.cmd run dev
```

Open the URL Vite prints, usually [http://localhost:5173/](http://localhost:5173/). Vite forwards API requests to the PHP backend through Apache. If Apache uses a different port or project path, set `TRAVELTRIP_BACKEND_URL` in `frontend/.env.local` to the full backend directory URL, such as `http://127.0.0.1:8080/roamwell/backend/`, and restart Vite.

To serve a built copy through Apache, run `npm.cmd run build` from `frontend` and open [the built React UI](http://localhost/roamwell/frontend/dist/). Keep `frontend/` and `backend/` as sibling directories. Bootstrap, web fonts, demo photos, and live weather require internet access.

### Troubleshooting

| Symptom | Check |
| --- | --- |
| Browser cannot connect | Confirm the Apache window is still open. If Apache uses a different HTTP port, include it in the browser URL. |
| Apache fails to start | Run `& 'D:\xammp\apache\bin\httpd.exe' -t -f 'D:/xammp/apache/conf/httpd.conf'` and check `D:\xammp\apache\logs\error.log`. |
| Roamwell shows **Database setup** | Verify MySQL responds, confirm the schema was imported, and check the PHP database credentials and `pdo_mysql` extension. |
| **Customers** redirects to sign-in or returns forbidden | Sign in with the administrator account. |
| **Customers** is missing from the Admin dashboard | Run `git -C D:\xammp\htdocs\roamwell log -1 --oneline` to confirm the deployed checkout contains the customer directory change. |

## Demo walkthrough

1. Filter trips by type or maximum price per person, then open a package. The package page displays included services and the destination’s current temperature, humidity, wind, and five-day forecast.
2. Sign in as a customer and choose a future departure date and traveler count. Submit the booking and see it marked **Pending** under **My bookings**.
3. In a separate browser profile or incognito window, sign in as the administrator. Confirm or decline the booking. Refresh the customer’s **My bookings** page to see the new status. The admin dashboard also supports creating, editing, publishing, and hiding packages.
4. Open the package’s packing checklist, choose the expected weather, check a few items, and save. Reopen the list to see the saved selections. The suggested items depend on trip type, duration, and the selected conditions.
5. Open **Surprise Destination**, choose a trip type and maximum budget, and reveal a published package. Try a very small budget to see the no-match state.
6. In the administrator session, open **Admin → Customers**. Search for part of a registered customer's name or email. Clear the search to browse all customers. The directory displays up to 50 customers per page.
7. Book an added package, such as **Udaipur Lakes and Courtyards**. Choose a future departure and traveler count, confirm the request in **Admin**, and verify the new status in **My bookings**.

## Customer administration, bookings, and reports

- **Customers** can be created by an administrator with an initial password. Admins can update name, sign-in email, phone, and address. Confirm a new email with the customer before saving it. Changing the sign-in email ends existing sessions. Retiring an account blocks sign-in and preserves its bookings. Restoring the account allows a fresh sign-in.
- **Bookings** can be filtered by status. Customers can change the date or traveler count on their own future pending requests at the originally quoted per-person price. Admins can do the same for any pending booking and then confirm or decline it. Customers and admins can cancel future pending or confirmed bookings. Each recorded change appears in the booking history.
- **Reports** show customer counts, booking counts by status, and package breakdowns by departure range. Confirmed booking value is the sum of confirmed quotes. No payment provider or payment workflow is enabled.

## Sign-in security

The app uses password hashing, session ID rotation, CSRF tokens for form submissions, and server-side role checks. Signed-in sessions expire after 30 minutes of inactivity. Sign-in accepts up to 30 submissions per client address in a ten-minute window, then returns HTTP 429 with a retry time. Clients sharing the same address share this limit, including requests forwarded by Vite.

Before hosting a public deployment, use HTTPS and a dedicated least-privilege database account, add verified registration and account recovery, add MFA for administrators, and record sign-in and administrative changes in an audit log.

The demo uses Indian destinations, INR prices, and departures in the Asia/Kolkata timezone.

## References

- Booking and package-management flows drew on [High-trip](https://github.com/Tarun-yadav355/High-trip). Roamwell uses its own source code and schema.
- Forecasts come from [Open-Meteo](https://open-meteo.com/en/docs).
- Sample travel photography is from [Unsplash](https://unsplash.com/).

### Destination photo credits

Photos for the 12 added destinations are served from Wikimedia Commons. The app uses resized previews where available and crops them to fit the cards.

| Destination | Photographer | License | Source |
| --- | --- | --- | --- |
| Udaipur | tommy | [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0/) | [Photo](https://commons.wikimedia.org/wiki/File:City_Palace_by_lake_Pichola%2C_Udaipur.jpg) |
| Jaisalmer | Gérard Janot | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) | [Photo](https://commons.wikimedia.org/wiki/File:Jaisalmer_forteresse.jpg) |
| Jodhpur | Icekrish | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) | [Photo](https://commons.wikimedia.org/wiki/File:The_Mehrangarh_fort.jpg) |
| Rishikesh | Jaskirat Singh Bawa | [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0/) | [Photo](https://commons.wikimedia.org/wiki/File:Rishikesh_Ghat_and_Ram_Jhulla.jpg) |
| Varanasi | Vimalinarc | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) | [Photo](https://commons.wikimedia.org/wiki/File:View_of_the_ghats_at_Varanasi.jpg) |
| Hampi | Prakruth Gowda | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | [Photo](https://commons.wikimedia.org/wiki/File:Stone_Chariot_at_Vittala_Temple_Complex%2C_Hampi.jpg) |
| Mysuru | Ramesh NG | [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0/) | [Photo](https://commons.wikimedia.org/wiki/File:Mysore_Palace_-_Front_view.jpg) |
| Darjeeling | Aman8565 | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) | [Photo](https://commons.wikimedia.org/wiki/File:The_tea_garden_of_Darjeeling.jpg) |
| Shillong | ANKAN | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | [Photo](https://commons.wikimedia.org/wiki/File:Ward's_Lake%2C_Shillong.jpg) |
| Puducherry | Devanshi07 | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | [Photo](https://commons.wikimedia.org/wiki/File:Rock_Beach_in_Puducherry.jpg) |
| Amritsar | BENNY GROSS.1 | [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/) | [Photo](https://commons.wikimedia.org/wiki/File:The_Golden_Temple_in_Amritsar.jpg) |
| Srinagar | Ashish Sharma | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | [Photo](https://commons.wikimedia.org/wiki/File:SrinagarLake1.jpg) |
