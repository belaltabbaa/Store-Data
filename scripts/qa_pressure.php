<?php

// Reproducible QA dataset. This script never selects the application's real database.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$directory = storage_path('framework/testing/pressure');
if (! is_dir($directory)) {
    mkdir($directory, 0755, true);
}
$database = $directory.'/database.sqlite';
if (! is_file($database)) {
    touch($database);
}
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $database]);
DB::purge('sqlite');
if (realpath(DB::connection()->getDatabaseName()) !== realpath($database)) {
    throw new RuntimeException('QA database isolation check failed.');
}
Artisan::call('migrate', ['--force' => true]);
$password = 'QaPressureOnly2026';
if (! User::where('username', 'qa_admin')->exists()) {
    $hash = Hash::make($password);
    DB::transaction(function () use ($hash) {
        for ($i = 0; $i < 36; $i++) {
            DB::table('users')->insert([
                'id' => $i + 1, 'username' => $i === 0 ? 'qa_admin' : 'qa_staff_'.$i,
                'name' => $i === 0 ? 'مدير الاختبار' : mb_substr('موظف تجريبي '.$i.' '.str_repeat('اسم طويل للاختبار ', 7), 0, 200),
                'password' => $hash, 'role' => $i === 0 ? 'admin' : 'user', 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $rows = [];
        for ($i = 1; $i <= 10200; $i++) {
            $month = $i <= 10000 ? 3 + intdiv($i - 1, 1000) : 12;
            $day = 1 + (($i - 1) % 28);
            $sender = 'جهة تجريبية '.$i.' - قسم تسجيل المركبات';
            if ($i % 29 === 0) {
                $sender = mb_substr($sender.' '.str_repeat('جهة مرسلة طويلة جداً للاختبار ', 12), 0, 255);
            }
            $note = 'ملاحظات المعاملة التجريبية رقم '.$i.'. تمّت مراجعة المستندات الخاصة بالمركبة. ';
            $note = str_repeat($note, $i % 173 === 0 ? 60 : ($i % 17 === 0 ? 10 : 1));
            if ($i === 9900) {
                $note = mb_substr(str_repeat('ملاحظة طويلة لاختبار التصدير والتفاف النص ', 350), 0, 9900).' END-NOTE-9900';
            }
            if ($i === 9002) {
                $sender = '=1+1';
            }
            $rows[] = [
                'id' => $i, 'sender' => $sender, 'user_id' => 2 + (($i - 1) % 35),
                'plate_number' => $i % 13 === 0 ? str_pad('QA-'.$i, 50, '0') : str_pad((string) $i, 9, '0', STR_PAD_LEFT),
                'reference_number' => 'QA-REF-'.$i,
                'request_type' => ['كشف اطلاع', 'حادث سير', 'حالة خطف', 'حالة سرقة', 'بيان مركبات'][($i - 1) % 5],
                'status' => $i % 3 === 0 ? 'غير موجودة' : 'تم التسليم',
                'category' => ['مدنية', 'عسكرية', 'امنية', 'دبلوماسية'][($i - 1) % 4],
                'date' => $i === 10000 ? '2026-12-31' : sprintf('2026-%02d-%02d', $month, $day),
                'notes' => $note, 'created_at' => '2026-12-02 10:00:00', 'updated_at' => '2026-12-02 10:00:00',
                'deleted_at' => $i > 10000 ? '2026-12-02 11:00:00' : null,
            ];
            if (count($rows) === 100) {
                DB::table('details')->insert($rows);
                $rows = [];
            }
        }
        for ($i = 1; $i <= 150; $i++) {
            DB::table('activities')->insert(['user_id' => 1, 'detail_id' => $i, 'action' => 'created', 'description' => 'تسجيل عائدية تجريبية #'.$i, 'created_at' => now()]);
        }
    });
}
$manifest = [
    'database' => $database, 'username' => 'qa_admin', 'password' => $password,
    'active_records' => DB::table('details')->whereNull('deleted_at')->count(),
    'archived_records' => DB::table('details')->whereNotNull('deleted_at')->count(),
    'users' => DB::table('users')->count(), 'month' => '2026-12',
    'monthly_records' => DB::table('details')->whereNull('deleted_at')->where('date', 'like', '2026-12-%')->count(),
];
file_put_contents($directory.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
