<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateClusterUserInvitationsTable extends Migration
{
    public function up()
    {
        Schema::create('initbiz_cumulusroles_cluster_user_invitations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id')->unsigned();
            $table->integer('cluster_id')->unsigned();
            $table->index(['user_id', 'cluster_id'], 'initbiz_cumulusroles_user_cluster_invitations_index');
            $table->integer('role_id')->unsigned()->nullable()->default(0);
            $table->string('code');
            $table->index('code', 'initbiz_cumulusroles_user_cluster_invitations_codes');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }

    public function down()
    {
        if (Schema::hasTable('initbiz_cumulusroles_cluster_user_invitations')) {
            Schema::table('initbiz_cumulusroles_cluster_user_invitations', function ($table) {
                $table->dropIndex('initbiz_cumulusroles_user_cluster_invitations_codes');
            });

            Schema::drop('initbiz_cumulusroles_cluster_user_invitations');
        }
    }
}
