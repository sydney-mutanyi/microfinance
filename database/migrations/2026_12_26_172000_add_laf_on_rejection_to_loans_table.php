<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            // What the admin did with the LAF when rejecting: 'return' or 'keep'
            $table->string('laf_on_rejection', 10)->nullable()->after('laf_balance_due');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn('laf_on_rejection');
        });
    }
};
