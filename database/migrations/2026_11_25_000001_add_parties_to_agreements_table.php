<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPartiesToAgreementsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * The two contracting parties of an agreement: the fixed first party
     * (Misumi India Pvt Ltd) plus the office that signs, and the free-text
     * second party (the counterparty / vendor).
     *
     * @return void
     */
    public function up()
    {
        Schema::table('agreements', function (Blueprint $table) {
            $table->string('first_party_name')->nullable()->after('purpose');
            $table->string('first_party_office')->nullable()->after('first_party_name');
            $table->string('second_party')->nullable()->after('first_party_office');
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
            $table->dropColumn(['first_party_name', 'first_party_office', 'second_party']);
        });
    }
}