<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('squads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->json('technologies')->nullable();
            $table->string('area_of_focus')->nullable();
            $table->uuid('creator_id')->nullable();
            $table->uuid('leader_id');
            $table->boolean('created_by_organization')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('creator_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('leader_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('squad_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('squad_id');
            $table->uuid('user_id');
            $table->string('role', 32)->default('member'); // 'leader', 'member'
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['squad_id', 'user_id']);
            $table->foreign('squad_id')->references('id')->on('squads')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('squad_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('squad_id');
            $table->uuid('inviter_id');
            $table->uuid('invitee_id')->nullable();
            $table->string('email')->nullable();
            $table->string('type', 32)->default('invite'); // 'invite', 'request'
            $table->string('status', 32)->default('pending'); // 'pending', 'accepted', 'declined', 'cancelled'
            $table->string('token', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('squad_id')->references('id')->on('squads')->onDelete('cascade');
            $table->foreign('inviter_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('invitee_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['squad_id', 'email', 'status']);
        });

        Schema::table('hackathon_groups', function (Blueprint $table) {
            $table->uuid('origin_squad_id')->nullable()->after('leader_id');
            $table->foreign('origin_squad_id')->references('id')->on('squads')->onDelete('set null');
            $table->index(['hackathon_id', 'origin_squad_id']);
        });

        Schema::table('hackathon_registrations', function (Blueprint $table) {
            $table->uuid('squad_id')->nullable()->after('hackathon_group_id');
            $table->foreign('squad_id')->references('id')->on('squads')->onDelete('set null');
            $table->index(['hackathon_id', 'squad_id']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->uuid('squad_id')->nullable()->after('hackathon_group_id');
            $table->foreign('squad_id')->references('id')->on('squads')->onDelete('set null');
            $table->index(['hackathon_id', 'squad_id']);
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['squad_id']);
            $table->dropIndex(['hackathon_id', 'squad_id']);
            $table->dropColumn('squad_id');
        });

        Schema::table('hackathon_registrations', function (Blueprint $table) {
            $table->dropForeign(['squad_id']);
            $table->dropIndex(['hackathon_id', 'squad_id']);
            $table->dropColumn('squad_id');
        });

        Schema::table('hackathon_groups', function (Blueprint $table) {
            $table->dropForeign(['origin_squad_id']);
            $table->dropIndex(['hackathon_id', 'origin_squad_id']);
            $table->dropColumn('origin_squad_id');
        });

        Schema::dropIfExists('squad_invitations');
        Schema::dropIfExists('squad_members');
        Schema::dropIfExists('squads');
    }
};
