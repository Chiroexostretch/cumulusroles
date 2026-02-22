<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use Initbiz\CumulusRoles\Models\ClusterRole;
use October\Rain\Database\Updates\Migration;

class CreateClustersClusterRolesTable extends Migration
{
    public function up()
    {
        Schema::create('initbiz_cumulusroles_clusters_cluster_roles', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('cluster_role_id')->unsigned();
            $table->integer('cluster_id')->unsigned();
            $table->primary(['cluster_role_id', 'cluster_id'], 'initbiz_cumulusroles_clusters_cluster_roles_primary');
            $table->foreign('cluster_id', 'initbiz_cumulusroles_clusters_cluster_roles_cluster_id')
                  ->references('id')->on('initbiz_cumuluscore_clusters');
            $table->foreign('cluster_role_id', 'initbiz_cumulusroles_clusters_cluster_roles_cluster_role_id')
                  ->references('id')->on('initbiz_cumulusroles_cluster_roles');
            $table->timestamps();
        });

        $clusterRoles = ClusterRole::all();
        foreach ($clusterRoles as $role) {
            $role->clusters()->sync([$role->cluster_id]);
        }

        Schema::table('initbiz_cumulusroles_cluster_roles', function ($table) {
            $table->dropForeign('initbiz_cumulusroles_cluster_roles_cluster_id');
        });

        Schema::table('initbiz_cumulusroles_cluster_roles', function ($table) {
            $table->dropColumn('cluster_id');
        });
    }

    public function down()
    {
        if (Schema::hasTable('initbiz_cumulusroles_clusters_cluster_roles')) {
            Schema::table('initbiz_cumulusroles_clusters_cluster_roles', function ($table) {
                $table->dropForeign('initbiz_cumulusroles_clusters_cluster_roles_cluster_id');
            });

            Schema::table('initbiz_cumulusroles_clusters_cluster_roles', function ($table) {
                $table->dropForeign('initbiz_cumulusroles_clusters_cluster_roles_cluster_role_id');
            });

            Schema::drop('initbiz_cumulusroles_clusters_cluster_roles');
        }

        if (!Schema::hasColumn('initbiz_cumulusroles_cluster_roles', 'cluster_id')) {
            Schema::table('initbiz_cumulusroles_cluster_roles', function ($table) {
                $table->integer('cluster_id')->unsigned();
                $table->foreign('cluster_id', 'initbiz_cumulusroles_cluster_roles_cluster_id')
                      ->references('id')->on('initbiz_cumuluscore_clusters');
            });
        }
    }
}
