# Validation

- The form request checks the input: required, format, size, existence. `authorize()` asks the policy.
- A record of someone else or that does not exist answers 404, not a field error.
- Limits come from constants of the domain (`Product::MAX_IMAGES`), never repeated as numbers.
- Ids are UUIDs: validate with `uuid`, and constrain the route with `whereUuid`.
- `toDto()` turns the validated input into the action's DTO. Money arrives in cents.
- Messages come from `lang/pt_BR/validation.php`, which covers every rule of the framework. They say what to do and do not
  name the field, since they appear under it.
