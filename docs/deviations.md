# RMS Deviation Registry (snapshot for A0 at Phase 0)

Live registry lives at `.opencode/progress/DEVIATIONS.md` — append there, then refresh this snapshot.

`D<n>: <phase> — <what deviated> | <reason> | <impact>`

- D1: project | Laravel 13.23 used instead of plan's Laravel 12 | composer.json ^13.8, all plan features supported | user-approved; agents target Laravel 13 APIs
- D2: project | Pest was not installed in the skeleton; PHPUnit 12 present | plan §9 mandates Pest | A0 installs Pest (composer require pestphp/pest --dev + pest:install)
- D3: environment | `npm` blocked by PowerShell execution policy | security default | always use `npm.cmd` for all npm operations
- D4: environment | PHP 8.3.30 had gd/imagick disabled | simple-qrcode + intervention/image require it | orchestrator enabled `extension=gd` in php.ini (validated: extension_loaded('gd') === true)
- D5: testing | plan §9.1: SQLite unit / MySQL feature | phpunit.xml default is sqlite :memory: for the whole suite | A0 sets DB to MySQL `rms_test` for the suite; unit tests keep repositories mocked (no DB) per §9.2, so parity concerns are nil
- D6: phase 0 | simple-qrcode (simplesoftwareio) could not install: requires bacon/bacon-qr-code ^2.0 which conflicts with laravel/fortify v1.37.3's bacon/bacon-qr-code ^3.0 (2FA) | version conflict, `--with-all-dependencies` also blocked | fell back to `endroid/qr-code ^6.0` (resolved 6.0.9 for PHP 8.3); A2's QrCodeGeneratorService should target the endroid API
- D7: phase 0 | none — Pest installed and initialized successfully (tests/Pest.php created); PHPUnit kept as runner underneath | n/a | no deviation recorded
