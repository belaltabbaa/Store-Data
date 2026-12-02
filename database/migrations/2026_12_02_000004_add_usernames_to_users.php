<?php

use App\Support\Username;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $this->alterSafely(function () {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 64)->nullable()->unique();
                $table->string('email')->nullable()->change();
            });
            $used = [];
            foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $user) {
                do {
                    $username = Username::legacy($user->email, $user->id, $used);
                } while (DB::table('users')->where('username', $username)->exists());
                DB::table('users')->where('id', $user->id)->update(['username' => $username]);
            }
        });
    }

    public function down(): void
    {
        $this->alterSafely(function () {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
                // Keep email nullable so accounts created without email are preserved.
            });
        });
    }

    private function alterSafely(callable $change): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $change();

            return;
        }
        // SQLite rebuilds users to change nullability. Disable cascades before
        // the transaction so rebuilding the parent cannot delete vehicle records.
        if (DB::transactionLevel() !== 0) {
            throw new RuntimeException('Run the username migration outside an existing transaction.');
        }
        Schema::withoutForeignKeyConstraints(function () use ($change) {
            DB::transaction(function () use ($change) {
                $change();
                if (DB::select('PRAGMA foreign_key_check') !== []) {
                    throw new RuntimeException('Foreign key validation failed during the username migration.');
                }
            });
        });
    }
};
