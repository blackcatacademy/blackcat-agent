# BlackCat Agent – Roadmap

## Stage 1 – Foundation ✅
- Prompt template + Q&A flow + JSON schema pro shopping list.
- Konfigurační loader (`config/example.agent.php`) + CLI (`template`, `questions`, `schema`, `validate`, `install --dry-run`, `config:show`, `telemetry:tail`, `checks:run`).
- Security/integration validator (allow-list, povinné integrace, security controls) + telemetry export do `var/telemetry.ndjson`/`var/metrics.prom`.
- Docs/tests (`README`, `docs/ROADMAP.md`, `tests/AgentStage1Test.php`) pro config, validator a CLI dry-run.

## Stage 2 – Automation Hook
- GitHub Action / CLI, který předá agentovi modul katalog, zavolá `blackcat-installer`.

## Stage 3 – Frontend Catalog & Media
- Agent umí zobrazit obrázky z `blackcat-frontend-catalog/assets` a popsat UI komponenty.

## Stage 4 – Conversational Playbooks
- Q&A skript ("co budeš stavět?", "jaký bezpečnostní level?", "jaké FE frameworky?").
- Automatické generování README/setup instructions.

## Stage 5 – Continuous Learning
- Agent loguje rozhodnutí, vylepšuje mapping modulů, umí analyzovat nové repo popisy.
