# Panels, server side

Screens are Inertia + React. Filament and Livewire do not come back (`tests/Feature/PanelEndpointsTest.php`).

- One slice per feature, `src/Features/{Group}/{Feature}/{Http/Controllers,Http/Requests,Queries,Data}`. Its routes, React
  files and tests use the same group and feature: `routes/admin/{group}/{feature}.php`,
  `resources/js/features/{group}/{feature}`, `tests/Feature/{Group}/{Feature}`.
- Controllers are `final readonly`, with resource methods or `__invoke()`. They neither authorize nor validate: they call a
  query or a domain action and answer.
- Every endpoint has its own `final` form request, even when it has no input, because that is where access is checked.
- The panel never writes to a model. Every write goes through a domain action.
- A domain exception becomes a field error (`withErrors`) or a toast (`FlashesToast`). The text comes from
  `lang/{pt_BR,en}` of the panel, never from the exception message.
- No model reaches a page. Props are `Data` classes that list each field. Money goes in cents, dates in ISO 8601, enums as
  `OptionData`.
- Lists keep search, filters, sort and page in the URL, read by a query class over spatie/laravel-query-builder.
- Relations between modules are registered in `PanelAdminServiceProvider`, never on the domain model.
- After changing a `Data` class run `npm run types`; after changing a route run `npm run routes`.
