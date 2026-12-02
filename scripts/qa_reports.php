<?php

// Generate synthetic report fixtures inside the isolated QA directory, without browser downloads.
use App\Http\Controllers\ReportController;
use Illuminate\Http\Request;

ob_start();
require __DIR__.'/qa_pressure.php';
ob_end_clean();
$format = $argv[1] ?? 'excel';
$type = $argv[2] ?? 'monthly';
$methods = ['excel' => 'exportExcel', 'word' => 'exportWord', 'pdf' => 'exportPdf'];
$periods = ['daily' => ['date' => '2026-12-02'], 'weekly' => ['week' => '2026-W49'], 'monthly' => ['month' => '2026-12']];
if (! isset($methods[$format], $periods[$type])) {
    throw new InvalidArgumentException('Expected excel|word|pdf and daily|weekly|monthly.');
}
$started = microtime(true);
$request = Request::create('/internal-qa', 'GET', $periods[$type]);
$response = app(ReportController::class)->{$methods[$format]}($request, $type);
$extensions = ['excel' => 'xlsx', 'word' => 'docx', 'pdf' => 'pdf'];
$path = $directory.'/'.$type.'.'.$extensions[$format];
if ($format === 'pdf') {
    file_put_contents($path, $response->getContent());
} else {
    ob_start();
    $response->sendContent();
    file_put_contents($path, ob_get_clean());
}
echo json_encode(['file' => $path, 'seconds' => round(microtime(true) - $started, 2), 'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1), 'bytes' => filesize($path)], JSON_UNESCAPED_UNICODE).PHP_EOL;
