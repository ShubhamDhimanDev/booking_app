<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Uploaded product videos (list of public URLs), shown next to the images on the product page. Store-only. */
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('videos')->nullable()->after('images');
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('videos');
        });
    }
};
