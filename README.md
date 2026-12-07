# Blinkit Clone

## Run locally with XAMPP

The account, OTP, and order features require PHP and MySQL. GitHub Pages only serves static files and cannot execute the PHP endpoints, so those features will not work at the `github.io` URL.

1. Copy this project folder into `C:\xampp\htdocs\blinkit`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`, import `setup.sql`, and confirm it creates the `blinkit_db` database.
4. Create `config/local.php` with your local database and privacy-notice settings. For the default XAMPP database credentials, use:

   ```php
   <?php
   return [
       'app_env' => 'local',
       'app_base_url' => '/blinkit',
       'db_host' => '127.0.0.1',
       'db_name' => 'blinkit_db',
       'db_user' => 'root',
       'db_password' => '',
       'local_dev_otp' => '123456',
       'privacy_policy_ready' => false,
       'owner_name' => 'YOUR BUSINESS OR OWNER NAME',
       'privacy_contact' => 'YOUR PRIVACY CONTACT EMAIL',
       'data_retention' => 'YOUR DATA RETENTION PERIOD',
   ];
   ```

   Replace the privacy placeholders with accurate details and review the privacy notice. Only then change `privacy_policy_ready` to `true`; otherwise account verification stays disabled.
5. Open the app through Apache at `http://localhost/blinkit/` (not by opening the HTML file directly).

In local mode the configured OTP does not send an SMS. To enable real SMS or accept public orders, deploy to a PHP host with HTTPS and configure its database and SMS provider credentials. Keep `config/local.php` private and never commit credentials.

The GitHub Pages version supports browsing the sample catalog, using the cart, and trying a simulated checkout. It does not collect account details or save orders; those backend features require PHP hosting.
