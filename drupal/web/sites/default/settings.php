<?php

/**
 * @file
 * Drupal-Center-Settings. Enthält keine Secrets: Zugangsdaten kommen aus
 * Docker-Secrets (/run/secrets), Hosts aus Umgebungsvariablen (ADR-0005).
 */

use Drupal\Core\Installer\InstallerKernel;

/** Liest ein Docker-Secret; leere Zeichenkette, falls nicht vorhanden. */
$dc_secret = static function (string $name): string {
  $file = "/run/secrets/$name";
  return is_readable($file) ? trim((string) file_get_contents($file)) : '';
};

$databases['default']['default'] = [
  'driver' => getenv('DRUPAL_DB_DRIVER') ?: 'mysql',
  'host' => getenv('DRUPAL_DB_HOST') ?: 'drupal-db',
  'port' => getenv('DRUPAL_DB_PORT') ?: '3306',
  'database' => getenv('DRUPAL_DB_NAME') ?: 'drupal',
  'username' => getenv('DRUPAL_DB_USER') ?: 'drupal',
  'password' => $dc_secret('drupal_db_password'),
  'prefix' => '',
  'namespace' => 'Drupal\\mysql\\Driver\\Database\\mysql',
  'autoload' => 'core/modules/mysql/src/Driver/Database/mysql/',
  'init_commands' => ['isolation_level' => 'SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED'],
];

$settings['hash_salt'] = $dc_secret('drupal_hash_salt');
$settings['config_sync_directory'] = '../config/sync';
$settings['file_private_path'] = '/opt/drupal/private';
$settings['update_free_access'] = FALSE;
$settings['file_scan_ignore_directories'] = ['node_modules', 'bower_components'];
$settings['entity_update_batch_size'] = 50;

// Hinter Caddy/nginx: Client-IP und Schema aus Forwarded-Headern (nginx setzt sie, ADR-0003).
$settings['reverse_proxy'] = TRUE;
$settings['reverse_proxy_addresses'] = array_filter(explode(',', getenv('REVERSE_PROXY_ADDRESSES') ?: ''));
$settings['reverse_proxy_trusted_headers'] = \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_FOR | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PROTO | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_HOST;

if ($host = getenv('DRUPAL_HOST')) {
  $settings['trusted_host_patterns'] = ['^' . preg_quote($host, '/') . '$'];
}

// Matrix-Brücke (Schritt 3): interne URL, nie öffentlich.
$settings['dc_matrix_api_url'] = getenv('MATRIX_API_URL') ?: '';
$settings['dc_public_base_url'] = getenv('DRUPAL_HOST') ? 'https://' . getenv('DRUPAL_HOST') : '';
$settings['dc_matrix_server_name'] = getenv('MATRIX_SERVER_NAME') ?: '';
$settings['dc_matrix_as_token'] = $dc_secret('synapse_as_token');

// Telegram und Discord (ADR-0069); leere Datei = ausgeschaltet.
// Zugang zum Objektspeicher für Forenbilder (s3fs, ADR-0081). Leer = nicht eingerichtet.
$settings['s3fs.access_key'] = $dc_secret('s3_access_key');
$settings['s3fs.secret_key'] = $dc_secret('s3_secret_key');
// Bildstile dürfen auch für Dateien im Objektspeicher (Schema s3) erzeugt werden.
$settings['file_sa_core_2023_005_schemes'] = ['s3'];
$settings['dc_telegram_bot_token'] = $dc_secret('telegram_bot_token');
$settings['dc_discord_webhook'] = $dc_secret('discord_webhook_url');

// Redis als Cache-Backend (reiner Cache, ADR-0006). Nicht während der Installation
// und nur, wenn die PHP-Erweiterung geladen ist.
if (extension_loaded('redis')
  && getenv('REDIS_HOST')
  && !(class_exists(InstallerKernel::class) && InstallerKernel::installationAttempted())
  && is_dir(DRUPAL_ROOT . '/modules/contrib/redis')) {
  $settings['redis.connection']['interface'] = 'PhpRedis';
  $settings['redis.connection']['host'] = getenv('REDIS_HOST');
  $settings['redis.connection']['port'] = 6379;
  $settings['redis.connection']['password'] = $dc_secret('redis_password');
  $settings['cache']['default'] = 'cache.backend.redis';
  $settings['cache']['bins']['bootstrap'] = 'cache.backend.chainedfast';
  $settings['cache']['bins']['discovery'] = 'cache.backend.chainedfast';
  $settings['cache']['bins']['config'] = 'cache.backend.chainedfast';
  $settings['container_yamls'][] = DRUPAL_ROOT . '/modules/contrib/redis/example.services.yml';
  $settings['container_yamls'][] = DRUPAL_ROOT . '/modules/contrib/redis/redis.services.yml';
  $class_loader->addPsr4('Drupal\\redis\\', DRUPAL_ROOT . '/modules/contrib/redis/src');
}

// Betrieb mit zwei Slots (ADR-0038): Alte und neue Version laufen kurz gleichzeitig auf derselben Datenbank.
// Damit sie sich nicht gegenseitig den Cache (kompilierter Container, Plugin-Erkennung) oder die
// kompilierten Vorlagen überschreiben, bekommt jedes Release einen eigenen Namensraum im Redis-Cache
// und einen eigenen PHP-Speicher im Container (nicht auf dem gemeinsamen Dateien-Volume).
if (($dc_release = getenv('DC_RELEASE')) !== FALSE && $dc_release !== '') {
  $settings['cache_prefix'] = 'r' . preg_replace('/[^a-z0-9]/i', '', $dc_release);
  $settings['php_storage']['default']['directory'] = '/tmp/dc-php-storage';
}
