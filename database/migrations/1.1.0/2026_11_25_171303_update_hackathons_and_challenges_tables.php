<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('hackathons', function (Blueprint $table) {
            $table->string('total_prize_pool')->nullable()->after('rules');
            $table->json('prizes')->nullable()->after('total_prize_pool');
            $table->text('prize_details')->nullable()->after('prizes');
        });

        Schema::table('hackathon_challenges', function (Blueprint $table) {
            $table->text('problem')->nullable()->after('title');
            $table->text('objective')->nullable()->after('problem');
            $table->text('context')->nullable()->after('objective');
            $table->text('expected_results')->nullable()->after('context');
            $table->json('technologies')->nullable()->after('requirements');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hackathon_challenges', function (Blueprint $table) {
            $table->dropColumn(['problem', 'objective', 'context', 'expected_results', 'technologies']);
        });

        Schema::table('hackathons', function (Blueprint $table) {
            $table->dropColumn(['total_prize_pool', 'prizes', 'prize_details']);
        });
    }
};
