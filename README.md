# Govee lamp API

Open [the lamp controls](http://192.168.178.5:9999/) or send commands to `http://192.168.178.5:9999/api.php`. The app has no authentication. Limit access to trusted devices.

For local development, run `php -S 127.0.0.1:8000` in this directory and use `http://127.0.0.1:8000/api.php` instead.

## Direct URLs (GET)

Paste a URL into your browser or save it as a bookmark. Profiles are the snapshots saved in the web interface.

- On — `http://192.168.178.5:9999/api.php?action=power&value=1`
- Off — `http://192.168.178.5:9999/api.php?action=power&value=0`
- Office mid — `http://192.168.178.5:9999/api.php?action=profile&value=office%20mid`
- Office hell — `http://192.168.178.5:9999/api.php?action=profile&value=office%20hell`
- List profiles — `http://192.168.178.5:9999/api.php?action=list`

Power and profile URLs act immediately. Avoid sharing them in apps that automatically preview links. All other actions require POST.

## Form-encoded POST requests

```sh
lamp=http://192.168.178.5:9999/api.php

# Turn on
curl -sS -d 'action=power&value=1' "$lamp"

# List profiles with their IDs, names and head settings
curl -sS -d 'action=list' "$lamp"

# Apply a profile by name
curl -sS -d 'action=profile' --data-urlencode 'value=office mid' "$lamp"

# Or use its ID, which stays the same when renamed
curl -sS -d 'action=profile&value=3f43915d660f37c4' "$lamp"

# Turn off
curl -sS -d 'action=power&value=0' "$lamp"
```

Profile selection checks exact IDs first, then names ignoring ASCII case. It sends settings for all three heads without sending a power command. To wake the lamp and select a profile, turn it on first.

Check the JSON `success` field even on HTTP 200. For lamp commands, `{"success":true}` means the UDP writes succeeded. The lamp does not confirm the physical change. A `warning` means the app could not save the last settings. A missing profile value returns HTTP 400 and an unknown profile returns HTTP 404. Both return `success: false` with an error message and send no lamp commands.
