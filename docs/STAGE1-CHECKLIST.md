# Stage 1 – Verification Checklist

- [x] Config loader podporuje profile env (`config_profile`) a validuje template paths.
- [x] CLI pokrývá `template`, `questions`, `schema`, `validate`, `install`, `config:show`, `telemetry:tail`, `checks:run`.
- [x] Security validator hlídá allow list, požadované integrace, minimální security controls a `metadata.integrity`.
- [x] Telemetry zapisuje události + Prometheus metriky; CLI umí log tail.
- [x] Tests (`tests/ConfigTest.php`, `tests/ValidatorTest.php`, `tests/CliSmokeTest.php`).
- [x] Docs/README aktualizované, prompt template popisuje nové povinné fields.
