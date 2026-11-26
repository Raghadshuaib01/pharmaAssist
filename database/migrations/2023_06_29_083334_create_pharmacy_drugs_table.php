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
        Schema::create('pharmacy_drugs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id');
            $table->foreignId('drug_id');
            $table->integer('amount');
            $table->date('exp_date');
            //done
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pharmacy_drugs');
    }
};
