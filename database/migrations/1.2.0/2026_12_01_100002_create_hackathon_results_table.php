<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hackathon_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('hackathon_id');
            $table->uuid('hackathon_group_id')->nullable();
            $table->uuid('squad_id')->nullable();
            $table->uuid('project_id')->nullable();
            $table->uuid('user_id')->nullable();
            $table->unsignedInteger('placement');
            $table->decimal('final_score', 8, 2)->default(0);
            $table->string('award_title')->nullable();
            $table->boolean('is_podium')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->foreign('hackathon_id')->references('id')->on('hackathons')->onDelete('cascade');
            $table->foreign('hackathon_group_id')->references('id')->on('hackathon_groups')->onDelete('set null');
            $table->foreign('squad_id')->references('id')->on('squads')->onDelete('set null');
            $table->foreign('project_id')->references('id')->on('projects')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

            $table->index(['hackathon_id', 'placement']);
            $table->index(['squad_id', 'placement']);
            $table->index(['is_podium', 'placement']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hackathon_results');
    }
};
