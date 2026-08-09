<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recebimentos', function (Blueprint $table) {
            $table->unsignedTinyInteger('parcelas')->nullable()->after('valor');
        });
    }

    public function down(): void
    {
        Schema::table('recebimentos', function (Blueprint $table) {
            $table->dropColumn('parcelas');
        });
    }
};
