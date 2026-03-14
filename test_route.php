<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    $request = Illuminate\Http\Request::create('/test-parameters', 'GET');
    $response = $app->handle($request);

    echo "Status: " . $response->getStatusCode() . "\n";
    echo "Content-Type: " . $response->headers->get('Content-Type') . "\n";

    if ($response->getStatusCode() !== 200) {
        $content = $response->getContent();
        echo "Content preview: " . substr($content, 0, 500) . "\n";

        // Try to extract error
        if (preg_match('/<title>(.*?)<\/title>/s', $content, $matches)) {
            echo "Title: " . $matches[1] . "\n";
        }
    } else {
        echo "SUCCESS!\n";
    }

} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
}
