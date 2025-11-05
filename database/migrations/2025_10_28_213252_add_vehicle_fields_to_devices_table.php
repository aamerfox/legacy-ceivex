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
        Schema::table('devices', function (Blueprint $table) {
            $table->string('vehicle_type')->nullable()->after('device_model');
            $table->string('vehicle_brand')->nullable()->after('vehicle_type');
            $table->string('vehicle_model')->nullable()->after('vehicle_brand');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['vehicle_type', 'vehicle_brand', 'vehicle_model']);
        });
    }
};
