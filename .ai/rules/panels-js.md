# Panels, React side

- The page `orders/show` is `features/{group}/orders/pages/show.tsx`. Pieces of one feature stay in its `components/`.
- `resources/js` holds what any panel can use (`@/…`); `app-modules/panel-admin/resources/js` is the staff panel
  (`@admin/…`) and `app-modules/panel-site/resources/js` the store (`@site/…`). A panel never imports another.
- `resources/js/components/ui` is the shadcn kit over Base UI: compose with the `render` prop, and add a component there
  only through its CLI. Look in `resources/js/components` before writing a new one.
- Types of props come from `resources/js/generated` and URLs from `@/wayfinder`. Never type a URL or repeat a PHP shape by hand.
- Interface texts are written in Portuguese in the TSX. What depends on a rule comes translated from the server.
- Money and dates are formatted only by `@/lib/format`. Colors of a state come from its `tone`, through `ToneBadge`.
  In the store an order is a whole band in the color of its tone, mapped only in `orders/pages/index.tsx`.
- Lists of the staff panel use `DataTable` and `useTableQuery`; those of the store are links that change the address. Dialogs over a row use `useDialogSubject`.
- A write that cannot happen twice (sale, stock receipt, refund) sends an id made in the browser with `@/lib/uuid`.
- A new screen of the staff panel has a tour: its steps in the feature's `tour.ts`, `useTour` in the page and `data-tour` on
  what they explain. A step whose target is missing is left out without an error, so rename both together. Titles and
  descriptions are fixed texts, never data: driver.js writes them with `innerHTML`.
- Check before finishing: `npm run typecheck`, `npm run format:check`, `npm run build`.
