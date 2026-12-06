<?php
declare(strict_types=1);

$localConfigPath = __DIR__ . '/local.php';
$localConfig = [];
if (is_file($localConfigPath)) {
    $loadedConfig = require $localConfigPath;
    if (!is_array($loadedConfig)) {
        throw new RuntimeException('The local configuration must return an array.');
    }
    $localConfig = $loadedConfig;
}

$configValue = static function (string $key, string $environmentName, $default) use ($localConfig) {
    if (array_key_exists($key, $localConfig)) {
        return $localConfig[$key];
    }

    $environmentValue = getenv($environmentName);
    return $environmentValue === false ? $default : $environmentValue;
};

define('APP_NAME', 'Blinkit');
define('BASE_URL', rtrim((string) $configValue('app_base_url', 'APP_BASE_URL', '/blinkit'), '/'));
define('DB_HOST', (string) $configValue('db_host', 'DB_HOST', '127.0.0.1'));
define('DB_NAME', (string) $configValue('db_name', 'DB_NAME', 'blinkit_db'));
$defaultDbUser = in_array(strtolower(DB_HOST), ['localhost', '127.0.0.1'], true) ? 'root' : '';
define('DB_USER', (string) $configValue('db_user', 'DB_USER', $defaultDbUser));
define('DB_PASSWORD', (string) $configValue('db_password', 'DB_PASSWORD', ''));
$defaultEnvironment = in_array(strtolower(DB_HOST), ['localhost', '127.0.0.1'], true)
    ? 'local'
    : 'production';
define('APP_ENV', strtolower((string) $configValue('app_env', 'APP_ENV', $defaultEnvironment)));
define('MSG91_AUTH_KEY', (string) $configValue('msg91_auth_key', 'MSG91_AUTH_KEY', ''));
define('MSG91_TEMPLATE_ID', (string) $configValue('msg91_template_id', 'MSG91_TEMPLATE_ID', ''));
define('MSG91_COUNTRY_CODE', (string) $configValue('msg91_country_code', 'MSG91_COUNTRY_CODE', '91'));
define('APP_PRIVACY_POLICY_READY', filter_var(
    $configValue('privacy_policy_ready', 'APP_PRIVACY_POLICY_READY', false),
    FILTER_VALIDATE_BOOLEAN
));
define('APP_OWNER_NAME', trim((string) $configValue(
    'owner_name',
    'APP_OWNER_NAME',
    'REPLACE WITH YOUR BUSINESS OR OWNER NAME'
)));
define('APP_PRIVACY_CONTACT', trim((string) $configValue(
    'privacy_contact',
    'APP_PRIVACY_CONTACT',
    'REPLACE WITH YOUR PRIVACY CONTACT EMAIL'
)));
define('APP_DATA_RETENTION', trim((string) $configValue(
    'data_retention',
    'APP_DATA_RETENTION',
    'REPLACE WITH YOUR DATA RETENTION PERIOD'
)));
define('APP_PRIVACY_NOTICE_VERSION', trim((string) $configValue(
    'privacy_notice_version',
    'APP_PRIVACY_NOTICE_VERSION',
    'v1'
)));
define('APP_LOCAL_DEV_OTP', trim((string) $configValue(
    'local_dev_otp',
    'APP_LOCAL_DEV_OTP',
    '123456'
)));
define('APP_UPI_ID', trim((string) $configValue('upi_id', 'APP_UPI_ID', '')));
define('APP_UPI_PAYEE_NAME', trim((string) $configValue(
    'upi_payee_name',
    'APP_UPI_PAYEE_NAME',
    ''
)));
