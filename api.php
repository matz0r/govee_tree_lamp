<?php
require_once __DIR__ . '/functions.php';

header('Cache-Control: no-store');
header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Use GET or POST.']);
    exit;
}

$site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
$directGet = $method === 'GET' && ($site === 'none' || (
    ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') === 'navigate'
    && ($_SERVER['HTTP_SEC_FETCH_USER'] ?? '') === '?1'
));
$purpose = ($_SERVER['HTTP_SEC_PURPOSE'] ?? '') . ' ' . ($_SERVER['HTTP_PURPOSE'] ?? '');
if (($site !== 'same-origin' && !$directGet) || stripos($purpose, 'prefetch') !== false) {
    http_response_code(403);
    echo json_encode(['success' => false]);
    exit;
}
$params = $method === 'GET' ? $_GET : $_POST;
$action = $params['action'] ?? '';
$value = is_string($params['value'] ?? null) ? $params['value'] : '';
if ($method === 'GET' && !in_array($action, ['power', 'profile', 'list'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'GET supports power, profile and list.']);
    exit;
}
$success = false;
$remembered = true;
switch ($action) {
    case 'list':
    case 'create':
    case 'update':
    case 'delete':
        try {
            $items = snapshots($action, json_decode($value, true));
            echo json_encode(['success' => true, 'items' => $items]);
        } catch (RuntimeException $error) {
            echo json_encode(['success' => false, 'error' => $error->getMessage()]);
        }
        exit;
    case 'head':
        $input = json_decode($value, true);
        if (in_array($input['index'] ?? null, [0, 1, 2], true) && validHead($input)) {
            $success = sendHead($input['index'], $input);
            if ($success) $remembered = rememberState($input['index'], $input);
        }
        break;
    case 'profile':
    case 'apply':
        if ($action === 'profile') {
            $value = trim($value);
            if ($value === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Provide a profile name or ID.']);
                exit;
            }
            try {
                $heads = profileHeads($value);
            } catch (RuntimeException $error) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $error->getMessage()]);
                exit;
            }
            if ($heads === null) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Profile not found.']);
                exit;
            }
        } else {
            $heads = json_decode($value, true);
        }
        if (validHeads($heads)) {
            foreach ($heads as $index => $head) {
                if ($index) usleep(100000);
                $success = sendHead($index, $head);
                if (!$success) break;
                if (!rememberState($index, $head)) $remembered = false;
            }
        }
        break;
    case 'power':
        if (in_array($value, ['0', '1'], true)) {
            $success = sendCommand('turn', ['value' => (int) $value]);
            if ($success) $remembered = rememberState('power', (int) $value);
        }
        break;
    case 'brightness':
        $success = sendCommand('brightness', ['value'=>max(1,min(100,(int)$value))]); break;
    case 'color':
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            $success = sendCommand('colorwc', ['color'=>['r'=>hexdec(substr($value,1,2)), 'g'=>hexdec(substr($value,3,2)), 'b'=>hexdec(substr($value,5,2))], 'colorTemInKelvin'=>0]);
        } break;
    case 'temperature':
        $success = sendCommand('colorwc', ['color'=>['r'=>0,'g'=>0,'b'=>0], 'colorTemInKelvin'=>max(2000,min(9000,(int)$value))]); break;
}
$response = ['success' => $success];
if (!$remembered) $response['warning'] = 'Could not save settings for next time.';
echo json_encode($response);
