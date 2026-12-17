<?php

declare(strict_types=1);

namespace Drupal\dc_community\Drush\Commands;

use Drupal\dc_community\UserDataExporter;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;

/**
 * Datenexport zu einem Konto (Auskunft/Datenübertragbarkeit).
 */
final class UserExportCommands extends DrushCommands {

  use AutowireTrait;

  public function __construct(private readonly UserDataExporter $exporter) {
    parent::__construct();
  }

  /**
   * Gibt alle zu einem Konto gespeicherten personenbezogenen Daten als JSON aus.
   */
  #[CLI\Command(name: 'dc:user-export')]
  #[CLI\Argument(name: 'uid', description: 'Benutzer-ID')]
  #[CLI\Usage(name: 'drush dc:user-export 42 > auskunft-42.json', description: 'Auskunft für Konto 42')]
  public function export(int $uid): int {
    $data = $this->exporter->export($uid);
    if ($data === NULL) {
      $this->logger()->error('Konto nicht gefunden.');
      return self::EXIT_FAILURE;
    }
    $this->output()->writeln(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return self::EXIT_SUCCESS;
  }

}
