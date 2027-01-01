# Domain actions

- An action also runs from jobs, commands, listeners and other actions, so it refuses whatever breaks a business rule, no
  matter what the form request already checked.
- The refusal is an exception in the module's `Exceptions/`, extends `DomainException`, is named after the rule without a
  suffix (`PriceChanged`, `InsufficientStock`) and carries the data a screen needs to explain it.
- A rule checked in two places has one source: a method of the model or enum, or a normalizer.
- Races are checked inside the transaction with the row locked. The `CHECK` or unique index is the last barrier, not the
  message a person reads. There are no database triggers.
- An action does not authorize. The form request does, through the policies.
- Each refusal has a test that calls the action directly.
