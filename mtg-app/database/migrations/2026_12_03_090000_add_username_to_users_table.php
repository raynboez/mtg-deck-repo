<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 32)->nullable()->unique()->after('name');
        });

        $used = [];
        DB::table('users')->select(['user_id', 'name'])->orderBy('user_id')->each(function ($user) use (&$used) {
            $base = Str::lower(Str::slug($user->name, '-')) ?: 'player';
            $base = substr($base, 0, 32);
            $username = $base;
            $suffix = 2;

            while (isset($used[$username])) {
                $suffixText = (string) $suffix++;
                $username = substr($base, 0, 32 - strlen($suffixText)) . $suffixText;
            }

            $used[$username] = true;
            DB::table('users')->where('user_id', $user->user_id)->update(['username' => $username]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
