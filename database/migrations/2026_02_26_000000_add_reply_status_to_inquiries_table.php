<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            if (! Schema::hasColumn('inquiries', 'reply_sent')) {
                $table->boolean('reply_sent')->default(false)->after('reply_channel');
            }
            if (! Schema::hasColumn('inquiries', 'reply_error')) {
                $table->text('reply_error')->nullable()->after('reply_sent');
            }
        });
    }

    public function down(): void
    {
        // These columns belong to the earlier add_reply_fields migration.
    }
};
