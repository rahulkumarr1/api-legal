<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRenewalRemindersSentToAgreementsTable extends Migration
{
    /**
     * Track which renewal reminders (90/60/30 days) were already sent so a
     * daily run — or a manual re-run — never emails the same reminder twice.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('agreements', function (Blueprint $table) {
            $table->json('renewal_reminders_sent')->nullable()->after('tenure_end');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('agreements', function (Blueprint $table) {
            $table->dropColumn('renewal_reminders_sent');
        });
    }
}
