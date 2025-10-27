<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applications', function(Blueprint $table){
            if(!Schema::hasColumn('applications','public_application_code')) {
                $table->string('public_application_code')->unique()->nullable()->after('application_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('applications', function(Blueprint $table){
            if(Schema::hasColumn('applications','public_application_code')) {
                $table->dropUnique(['public_application_code']);
                $table->dropColumn('public_application_code');
            }
        });
    }
};
