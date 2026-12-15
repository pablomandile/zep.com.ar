<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * El contador perdía clics cuando dos llegaban a la vez. Cada clic sí quedó
     * registrado en link_clicks, así que se recalcula desde ahí.
     */
    public function up(): void
    {
        DB::table('links')->update([
            'clicks_count' => DB::raw('(SELECT COUNT(*) FROM link_clicks WHERE link_clicks.link_id = links.id)'),
        ]);
    }

    /**
     * Nada que revertir: el valor anterior estaba mal.
     */
    public function down(): void
    {
        //
    }
};
