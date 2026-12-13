<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProfileFieldsToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_code')->nullable()->unique()->after('email');
            $table->string('department')->nullable()->after('employee_code');
            $table->string('designation')->nullable()->after('department');
            $table->string('role')->default('employee')->after('designation');
            $table->unsignedBigInteger('manager_id')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('manager_id');

            $table->index('role');
            $table->index('manager_id');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['manager_id']);
            $table->dropIndex(['is_active']);
            $table->dropColumn([
                'employee_code',
                'department',
                'designation',
                'role',
                'manager_id',
                'is_active',
            ]);
        });
    }
}
