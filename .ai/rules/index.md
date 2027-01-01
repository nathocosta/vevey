# Project rules

Read every file whose globs match what you are about to change.

| Rule | Globs |
|---|---|
| [panels](panels.md) | `app-modules/panel-*/src/**`, `app-modules/panel-*/routes/**`, `app-modules/panel-*/tests/**` |
| [panels-js](panels-js.md) | `app-modules/panel-*/resources/js/**`, `resources/js/**`, `resources/css/**` |
| [actions](actions.md) | `app-modules/*/src/Actions/**`, `app-modules/*/src/Exceptions/**`, `app-modules/*/src/DTOs/**` |
| [validation](validation.md) | `app-modules/panel-*/src/**/Http/Requests/**`, `app-modules/*/src/Actions/**`, `lang/**` |

The reasons are in `docs/MODELAGEM_LARAVEL_ADR.md`: ADR 11 for screens and actions, ADR 8 for module boundaries.
