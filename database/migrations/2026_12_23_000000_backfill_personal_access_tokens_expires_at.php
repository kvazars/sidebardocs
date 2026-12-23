<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('personal_access_tokens')
            ->whereNull('expires_at')
            ->orderBy('id')
            ->chunkById(500, function ($tokens) use ($now) {
                foreach ($tokens as $token) {
                    try {
                        $base = $token->last_used_at
                            ? Carbon::parse($token->last_used_at)
                            : ($token->created_at ? Carbon::parse($token->created_at) : $now->copy());
                    } catch (\Throwable $e) {
                        $base = $now->copy();
                    }

                    DB::table('personal_access_tokens')
                        ->where('id', $token->id)
                        ->update(['expires_at' => $base->copy()->addWeek()]);
                }
            });
    }

    public function down(): void
    {
        // Возврат к неограниченному сроку не требуется.
    }
};
