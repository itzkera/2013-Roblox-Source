
<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$routes = dirname(__DIR__) . '/Frontend/vvelo.city';
// routes folder meow
$request = $_SERVER["REQUEST_URI"] ?? '/';
$path = trim(parse_url($request, PHP_URL_PATH), "/");
// removes / from the beginning/end

try {
    $db = Db::connect();
} catch (Throwable $e) {
    error_log("Velocity DB: " . $e->getMessage());
    http_response_code(503);
    header("Content-Type: application/json");
    echo json_encode(["error" => "Database unavailable"]);
    exit;
}

$currentUser = currentUser($db);

function json(array $data, int $status = 200): void {
    http_response_code($status);
    header("Content-Type: application/json");
    echo json_encode($data);
}
// jsonnn for registering?

$root = realpath($routes);
$file = null;
$params = [];

if ($root) {
    $target = $routes . "/" . $path;

    if ($path === "" || is_dir($target)) {
        $dir = $path === "" ? $routes : $target;

        foreach (['index.aspx', 'index.ashx', 'index.html', 'index.htm', 'index.php'] as $indexfile) {
            $pathfile = $dir . '/' . $indexfile;

            if (file_exists($pathfile)) {
                $target = $pathfile;
                break;
            }
        }
    } else if (!file_exists($target)) {
        if (!pathinfo($target, PATHINFO_EXTENSION)) {
            foreach (['.aspx', '.ashx', '.html', '.htm', '.php'] as $ext) {
                if (file_exists($target . $ext)) {
                    $target .= $ext;
                    break;
                }
            }
        }

        if (!file_exists($target)) {
            $segments = explode('/', $path);
            $currentdir = $routes;
            $matched = true;
            $parammatchedtarget = null;

            foreach ($segments as $segment) {
                if (is_dir($currentdir . '/' . $segment)) {
                    $currentdir .= '/' . $segment;
                    continue;
                }

                $segmentfound = false;

                if (is_dir($currentdir)) {
                    $entries = scandir($currentdir);

                    foreach ($entries as $entry) {
                        if ($entry === '.' || $entry === '..') {
                            continue;
                        }

                        if (
                            (str_starts_with($entry, '[') && str_ends_with($entry, ']')) ||
                            (str_starts_with($entry, '{') && str_ends_with($entry, '}'))
                        ) {
                            $paramname = trim($entry, '[]{}');
                            $params[$paramname] = $segment;
                            $currentdir .= '/' . $entry;
                            $segmentfound = true;
                            break;
                        }
                    }
                }

                if (!$segmentfound) {
                    $matched = false;
                    break;
                }
            }

            if ($matched) {
                if (is_dir($currentdir)) {
                    foreach (['index.aspx', 'index.ashx', 'index.html', 'index.htm', 'index.php'] as $indexfile) {
                        if (file_exists($currentdir . '/' . $indexfile)) {
                            $parammatchedtarget = $currentdir . '/' . $indexfile;
                            break;
                        }
                    }
                } elseif (file_exists($currentdir)) {
                    $parammatchedtarget = $currentdir;
                }
            }

            if ($parammatchedtarget) {
                $target = $parammatchedtarget;
            }
        }
    }

    $candidate = file_exists($target) ? realpath($target) : false;

    if ($candidate && str_starts_with($candidate, $root . DIRECTORY_SEPARATOR)) {
        if (is_file($candidate)) {
            $file = $candidate;
        }
    }
}

if (!$file || !$root || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
    json(["error" => "Not found"], 404);
    exit;
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

if ($ext === 'php') {
    $_GET = $params + $_GET;
    require $file;
    exit;
}

$mimetypes = [
    'aspx' => 'text/html',
    'ashx' => 'text/plain',
    'html' => 'text/html',
    'htm' => 'text/html',
    'css' => 'text/css',
    'js' => 'application/javascript',
    'json' => 'application/json',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon'
];

$contenttype = $mimetypes[$ext] ?? (mime_content_type($file) ?: 'application/octet-stream');

header("Content-Type: " . $contenttype);
readfile($file);
