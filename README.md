# TravelTrip

Roamwell is a travel booking demo built with PHP 8.1+, PDO, MySQL, and Bootstrap 5. It also supports the MariaDB server bundled with XAMPP.

## Run locally with XAMPP

1. Copy the project, including `.htaccess`, to `C:\xampp\htdocs\roamwell`.
2. Start Apache and MySQL in the XAMPP Control Panel. Open `http://localhost/phpmyadmin/` and import `schema.sql` from the server-level **Import** tab. The schema creates the `roamwell` database and adds sample trips.
3. The default configuration uses the local database on port 3306 with XAMPP’s default root login. If your settings differ, copy `config.example.php` to `config.local.php` and enter your connection details. Leave the PDO MySQL extension enabled.
4. Open PowerShell and create an administrator. Save the generated password displayed in the terminal.

   ```powershell
   cd C:\xampp\htdocs\roamwell
   & C:\xampp\php\php.exe .\create-admin.php admin@example.com
   ```

5. Open `http://localhost/roamwell/` in Chrome. Use the registration form to create a separate customer account. Bootstrap, the demo photos, and live weather require internet access.

## Demo walkthrough

1. Filter trips by type or maximum price per person, then open a package. The package page displays included services and the destination’s current temperature, humidity, wind, and five-day forecast.
2. Sign in as a customer and choose a future departure date and traveler count. Submit the booking and see it marked **Pending** under **My bookings**.
3. In a separate browser profile or incognito window, sign in as the administrator. Confirm or decline the booking. Refresh the customer’s **My bookings** page to see the new status. The admin dashboard also supports creating, editing, publishing, and hiding packages.
4. Open the package’s packing checklist, choose the expected weather, check a few items, and save. Reopen the list to see the saved selections. The suggested items depend on trip type, duration, and the selected conditions.
5. Open **Surprise Destination**, choose a trip type and maximum budget, and reveal a published package. Try a very small budget to see the no-match state.

The demo uses Indian destinations, INR prices, and departures in the Asia/Kolkata timezone. Travel-agent management, membership plans, payment records, and reports are outside this build’s scope.

## References

- Booking and package-management flows drew on [High-trip](https://github.com/Tarun-yadav355/High-trip). Roamwell uses its own source code and schema.
- Forecasts come from [Open-Meteo](https://open-meteo.com/en/docs).
- Sample travel photography is from [Unsplash](https://unsplash.com/).
