# Repository Guidelines

## Project Structure

Use `http://192.168.178.5:9999/` for frontend examples and `http://192.168.178.5:9999/api.php` for API examples.

`index.php` renders the controls using the CSS and JavaScript includes `css.php` and `js.php`. The browser’s `send()` posts form fields `action` and `value` to `api.php`, which validates requests and returns JSON. `config.php` defines `$lampIP` and `$lampPort`. `functions.php` loads that configuration and contains UDP commands, state persistence and snapshot functions.

The API also accepts GET for `power`, `profile` and `list`. Power and profile URLs send real commands when opened.

There are no separate asset, dependency, or test directories.

## Local Development

Run these commands from the repository root with PHP CLI installed.

- `php -l *.php` checks PHP syntax without sending lamp commands.
- `php -S 127.0.0.1:8000` starts the development server. Open `http://127.0.0.1:8000/` in a browser.

No build step is required. Keep the server on loopback because the controls have no authentication. Before testing hardware, check `$lampIP` and `$lampPort` (UDP port 4003). The frontend displays the configured lamp IP. Keep local address changes out of commits.

## Coding Style

Use four spaces for PHP and JavaScript indentation, same-line opening braces, and camelCase names such as `sendCommand`. Match lowercase action names across browser calls and PHP switch cases. Keep input validation on the server. No formatter or style linter is configured.

## Testing

There is no automated test suite or coverage threshold. Run the syntax check and test invalid input with the server running.

```sh
curl -sS -d 'action=color&value=invalid' http://127.0.0.1:8000/api.php
```

Expect `{"success":false}` without a UDP write. With a test lamp, verify power, brightness (1–100%), preset and custom colors, and white temperature (2000–9000 K). Confirm the physical change because a successful UDP write only indicates that the command was sent.

## Commits and Pull Requests

Git history is unavailable in this checkout. Use short imperative subjects such as `Validate custom colors before sending`. Describe the behavior change, link related issues, and list checks performed. Include a screenshot for visible changes and state whether you tested with hardware.
