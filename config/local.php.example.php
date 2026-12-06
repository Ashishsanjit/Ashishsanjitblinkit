<?php
declare(strict_types=1);

return [
    // Copy this file to config/local.php and set your own hosting values.
    'app_env' => 'production',
    'app_base_url' => '',
    'db_host' => 'YOUR_INFINITYFREE_MYSQL_HOST',
    'db_name' => 'YOUR_INFINITYFREE_DATABASE_NAME',
    'db_user' => 'YOUR_INFINITYFREE_DATABASE_USER',
    'db_password' => 'YOUR_INFINITYFREE_DATABASE_PASSWORD',

    'msg91_auth_key' => 'YOUR_MSG91_AUTH_KEY',
    'msg91_template_id' => 'YOUR_MSG91_OTP_TEMPLATE_ID',
    'msg91_country_code' => '91',

    'privacy_policy_ready' => false,
    'owner_name' => 'REPLACE WITH YOUR BUSINESS OR OWNER NAME',
    'privacy_contact' => 'REPLACE WITH YOUR PRIVACY CONTACT EMAIL',
    'data_retention' => 'REPLACE WITH YOUR DATA RETENTION PERIOD',
    'privacy_notice_version' => 'v1',
    'upi_id' => 'YOUR_UPI_ID',
    'upi_payee_name' => 'YOUR_PUBLIC_PAYEE_NAME',
];
