<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MySQL requires MODIFY COLUMN to change an ENUM — use raw DB statement
        DB::statement("ALTER TABLE `transactions` MODIFY COLUMN `type` ENUM(
            'LAF Payment',
            'Deposit',
            'Fee',
            'Registration Fee',
            'Assessment Fee',
            'Penalty',
            'Chattel',
            'Application Fee'
        ) NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `transactions` MODIFY COLUMN `type` ENUM(
            'LAF Payment',
            'Deposit',
            'Fee',
            'Registration Fee',
            'Assessment Fee',
            'Penalty',
            'Chattel'
        ) NOT NULL");
    }
};
