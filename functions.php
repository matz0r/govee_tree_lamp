<?php
require_once __DIR__ . '/config.php';

// Swatches are previews only. The lamp receives the actual Kelvin value.
const WHITE_PRESETS = [2700 => '#ffad62', 3000 => '#ffbc80', 4000 => '#ffdab3', 6500 => '#f4f8ff'];
function sendCommand($cmd, $data) {
    global $lampIP, $lampPort;
    $message = json_encode(['msg'=>['cmd'=>$cmd,'data'=>$data]]);
    $socket = @stream_socket_client("udp://$lampIP:$lampPort", $errno, $errstr, 2);
    if (!$socket) return false;
    $result = fwrite($socket, $message);
    fclose($socket);
    return $result === strlen($message);
}

function validHead($head) {
    return is_array($head) && is_string($head['color'] ?? null)
        && preg_match('/^#[0-9a-f]{6}$/iD', $head['color'])
        && (in_array($head['temperature'] ?? 0, [0, ...array_keys(WHITE_PRESETS)], true))
        && is_int($head['brightness'] ?? null)
        && $head['brightness'] >= 0 && $head['brightness'] <= 100;
}

function validHeads($heads) {
    return is_array($heads) && array_keys($heads) === [0, 1, 2]
        && count(array_filter($heads, 'validHead')) === 3;
}

// One shared record per lamp, independent of named snapshots and browser storage.
const STATE_FILE = __DIR__ . '/lamp-state.json';
function lastState() {
    global $lampIP;
    $state = json_decode((string) @file_get_contents(STATE_FILE), true);
    $heads = [null, null, null];
    $power = null;
    if (($state['lamp'] ?? null) === $lampIP) {
        if (in_array($state['power'] ?? null, [0, 1], true)) $power = $state['power'];
        foreach ($heads as $i => $_) {
            $head = $state['heads'][$i] ?? null;
            if (validHead($head)) $heads[$i] = $head;
        }
    }
    return ['lamp' => $lampIP, 'heads' => $heads, 'power' => $power];
}

function rememberState($index, $value) {
    $lock = @fopen(STATE_FILE . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) return false;
    try {
        $state = lastState();
        if ($index === 'power') {
            $state['power'] = $value;
        } else {
            $state['heads'][$index] = array_intersect_key($value, array_flip(['brightness', 'color', 'temperature']));
        }
        $json = json_encode($state);
        return @file_put_contents(STATE_FILE . '.tmp', $json) === strlen($json)
            && @rename(STATE_FILE . '.tmp', STATE_FILE);
    } finally {
        fclose($lock);
    }
}

function encodeFrame($bytes) {
    $packet = str_pad($bytes, 19, "\0");
    $checksum = 0;
    for ($i = 0; $i < strlen($packet); $i++) {
        $checksum ^= ord($packet[$i]);
    }
    return base64_encode($packet . chr($checksum));
}

function sendHead($index, $head) {
    $mask = [4, 2, 1][$index];
    $kelvin = $head['temperature'] ?? 0;
    $brightness = $head['brightness'];
    // Zero brightness alone may leave a faint glow. Send black instead.
    $rgb = $kelvin || !$brightness ? "\0\0\0" : hex2bin(substr($head['color'], 1));
    $color = "\x33\x05\x15\x01" . $rgb . pack('nx3v', $brightness ? $kelvin : 0, $mask);
    $frames = [encodeFrame($color)];
    if ($brightness) {
        // Native brightness applies to both RGB and white, without scaling Kelvin.
        $frames[] = encodeFrame("\x33\x05\x15\x02" . pack('Cv', $brightness, $mask));
    }
    return sendCommand('ptReal', ['command' => $frames]);
}

function snapshots($action, $input) {
    $path = __DIR__ . '/snapshots.json';
    $lock = @fopen($path . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Cannot lock snapshot storage. Check directory permissions.');
    }
    try {
        $raw = file_exists($path) ? (string) @file_get_contents($path) : '[]';
        $items = json_decode($raw, true);
        if (!is_array($items) || substr(ltrim($raw), 0, 1) !== '[') {
            throw new RuntimeException('Cannot read snapshots.json. Check the file contents.');
        }
        foreach ($items as $item) {
            if (!is_string($item['id'] ?? null) || !is_string($item['name'] ?? null)
                || !validHeads($item['heads'] ?? null)) {
                throw new RuntimeException('Invalid entry in snapshots.json.');
            }
        }
        if ($action === 'list') return $items;

        $id = $input['id'] ?? null;
        $index = array_search($id, array_column($items, 'id'), true);
        if ($action !== 'create' && $index === false) {
            throw new RuntimeException('Snapshot missing. Refresh the page.');
        }
        if ($action === 'delete') {
            array_splice($items, $index, 1);
        } else {
            $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
            if (!preg_match('/^[^\x00-\x1f]{1,60}$/uD', $name) || !validHeads($input['heads'] ?? null)) {
                throw new RuntimeException('Enter a name and valid settings for all three heads.');
            }
            if ($action === 'create') {
                $id = bin2hex(random_bytes(8));
                $index = count($items);
            }
            foreach ($items as $item) {
                if ($item['id'] !== $id && strcasecmp($item['name'], $name) === 0) {
                    throw new RuntimeException('That name is already in use.');
                }
            }
            $items[$index] = ['id' => $id, 'name' => $name, 'heads' => $input['heads']];
        }
        // Replace atomically so an interrupted save leaves the previous file intact.
        $json = json_encode($items, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
        $temp = $path . '.tmp';
        if (@file_put_contents($temp, $json) !== strlen($json) || !@rename($temp, $path)) {
            @unlink($temp);
            throw new RuntimeException('Could not write snapshots.json.');
        }
        return $items;
    } finally {
        fclose($lock);
    }
}

function profileHeads($value) {
    $items = snapshots('list', null);
    $index = array_search($value, array_column($items, 'id'), true);
    if ($index !== false) return $items[$index]['heads'];

    foreach ($items as $item) {
        if (strcasecmp($item['name'], $value) === 0) return $item['heads'];
    }
    return null;
}
