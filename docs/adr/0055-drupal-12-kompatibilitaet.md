# ADR-0055: Kompatibilität mit Drupal 12 (und 11.5)

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Drupal 12.0.1 ist erschienen (PHP 8.5, PHPUnit 12, Symfony 8). Vor weiteren Funktionen sollte der eigene Code auf Drupal 12 geprüft und die Lücken benannt werden. Der ausführliche Bericht steht in [docs/drupal-12-bericht.md](../drupal-12-bericht.md).

## Entscheidung
- Alle eigenen Module und das Theme deklarieren `core_version_requirement: ^11.5 || ^12`. Die Untergrenze 11.5 ist der Dev-Stand; sie erlaubt die ab 11.2 bis 11.5 verfügbaren Ersatz-APIs (`getOriginal()`, `FetchAs`, `CommentingStatus`, `Role::grantPermissions()`).
- Das Theme hängt nicht mehr an `stable9` (`base theme: false`), weil Drupal 12 dieses Theme nicht mehr mitbringt.
- Tests nutzen PHPUnit-Attribute (`#[Group]`, `#[CoversClass]`, `#[RunTestsInSeparateProcesses]`) statt Kommentar-Annotationen.
- Geprüft wurde mit Upgrade Status 5.1, Drupal Rector 1.3, PHPStan-Drupal und echten Testläufen auf Drupal 12.0.1 in einer getrennten Kopie. Der Dev-Stack bleibt auf Drupal 11.5 und PHP 8.3, bis die fremden Module freigegeben sind.
- Die Composer-Anhebung auf Drupal 12 wird **nicht** in die Haupt-`composer.json` übernommen, solange `simple_oauth`/`consumers`, `votingapi`, `ckeditor5_fullscreen`, `honeypot`, `comment_mover` und Drush keine Drupal-12-Version haben.

## Folgen
- Unser Code läuft auf Drupal 11.5.1 und 12.0.1. Tests: alle grün auf 11.5; auf 12 alle bis auf zwei OIDC-Tests, die an `consumers` scheitern.
- Offene Punkte stehen im Bericht (fremde Module, PHP 8.5 in den Images, Drush-Befehl, Browser-Durchlauf unter 12, Update einer bestehenden Datenbank).

## Nachtrag: PHP 8.5 in den Images (2026-12-19)
- Basis-Image jetzt `drupal:11-php8.5-fpm-alpine` (Dockerfile, `.env.example`, `compose/drupal.yaml`); `Dockerfile.release` erbt es über `BASE_IMAGE`. Drupal 11.5.1 läuft darauf, phpredis lässt sich mit PHP 8.5 bauen und wird geladen.
- Geprüft: Container neu gebaut und gestartet, Drush meldet Drupal 11.5.1 und „Bootstrap successful“, zehn Seiten antworten mit 200, alle Tests aller Module grün (wie zuvor).
- Der Wechsel auf `drupal:12-php8.5-fpm-alpine` bleibt von den fremden Modulen abhängig (siehe Bericht).

