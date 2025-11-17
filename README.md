# BlackCat Agent (AI Orchestrator)

Repo pro definici AI agenta (OpenAI GPT Premium) který prochází GitHub, čte katalogy a sestavuje "nákupní seznam" modulů + generuje instalaci/návody. Obsahuje prompt templates, JSON schema pro odpovědi, konfigurační loader, bezpečnostní validátor a CLI, které před spuštěním `blackcat-installer`u provede všechny Stage 1 kontroly.

## Hlavní koncepty
- **Prompty** – instrukce pro GPT jak procházet GitHub (popisy repo + obrázky) a jak sbírat požadavky uživatele.
- **Shopping list** – AI vytvoří JSON se seznamem modulů (backend/front-end) + poznámky na instalaci.
- **Installer integration** – agent pošle shopping list `blackcat-installer`u, který spustí composer/npm/dockery.
- **Guided Q&A** – agent se ptá zákazníka na use-case, bezpečnostní požadavky, target platformu atd., dokud má dost dat.
- **Docs linking** – agent odkazuje na existující návody (aby se kurečně neptal zbytečně znovu).

## Stage 1 foundation

Stage 1 znamená, že agent má:

- **Konfigurační loader** (`config/example.agent.php`) s profilem z `blackcat-config` + šablony (prompty, schema, otázky).
- **CLI** (`bin/agent`) pokrývající `template`, `questions`, `schema`, `validate`, `install --dry-run`, `config:show`, `telemetry:tail`, `checks:run`.
- **Security & integration validator** – kontroluje allow-list, povinné integrace a minimální bezpečnostní controls + metadata integrity před spuštěním installeru.
- **Telemetry** – události se logují do `var/telemetry.ndjson` + Prometheus metrics `var/metrics.prom`, CLI umí tailnout poslední záznamy.
- **Tests** (`tests/AgentStage1Test.php`) pokrývají loader, validator, CLI dry-run i telemetry bootstrap.

## CLI pomocník

```bash
# Nastav config (nebo použij --config=...)
export BLACKCAT_AGENT_CONFIG=blackcat-agent/config/example.agent.php

# Prompt + schema + otázky
php blackcat-agent/bin/agent template shopping-list
php blackcat-agent/bin/agent template json
php blackcat-agent/bin/agent questions
php blackcat-agent/bin/agent schema

# Validace a diagnostika
php blackcat-agent/bin/agent validate blackcat-agent/tests/fixtures/shopping-list.valid.json
php blackcat-agent/bin/agent install blackcat-agent/tests/fixtures/shopping-list.valid.json --dry-run
php blackcat-agent/bin/agent config:show | jq '.security'
php blackcat-agent/bin/agent telemetry:tail 5
php blackcat-agent/bin/agent checks:run
```

Tyto výstupy konzumuje orchestrátor (OpenAI Assistants / GitHub Actions), který následně volá `blackcat-installer`. Instalace mimo dry-run očekává dostupný `installer_bin` – CLI před spuštěním provede validaci (allow list, integrace, security controls).

## Telemetry, bezpečnost, testy

- **Telemetry** – cesty v configu (`telemetry.log_file`, `telemetry.metrics_file`). Každé volání CLI zapisuje eventy, které lze tailnout přes `telemetry:tail`.
- **Security/integration** – pravidla v `config/example.agent.php` (`allowed_modules`, `require_integrations`, `min_controls`). `ShoppingListValidator` projde moduly proti katalogu (`templates/catalog.modules.json`) a hlídá `metadata.integrity`.
- **Testing** – spusť `php blackcat-agent/tests/AgentStage1Test.php` (obsahuje config/validator/CLI smoke test). Test používá `--dry-run`, takže nepotřebuje reálný `blackcat-installer`.
