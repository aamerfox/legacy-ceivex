<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('user_drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('user_drivers', 'company_id')) {
                $table->integer('company_id')->nullable()->unsigned()->index();
                $table->foreign('company_id')->references('id')->on('companies')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('user_drivers', 'branch_id')) {
                $table->integer('branch_id')->nullable()->unsigned()->index();
                $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('user_drivers', 'employee_number')) {
                $table->string('employee_number')->nullable();
            }
            
            if (!Schema::hasColumn('user_drivers', 'start_shift')) {
                $table->time('start_shift')->nullable();
            }
            
            if (!Schema::hasColumn('user_drivers', 'end_shift')) {
                $table->time('end_shift')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('user_drivers', function (Blueprint $table) {
            if (Schema::hasColumn('user_drivers', 'company_id')) {
                $table->dropForeign(['company_id']);
                $table->dropColumn('company_id');
            }
            
            if (Schema::hasColumn('user_drivers', 'branch_id')) {
                $table->dropForeign(['branch_id']);
                $table->dropColumn('branch_id');
            }
            
            if (Schema::hasColumn('user_drivers', 'employee_number')) {
                $table->dropColumn('employee_number');
            }
            
            if (Schema::hasColumn('user_drivers', 'start_shift')) {
                $table->dropColumn('start_shift');
            }
            
            if (Schema::hasColumn('user_drivers', 'end_shift')) {
                $table->dropColumn('end_shift');
            }
        });
    }
};
