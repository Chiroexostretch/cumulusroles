<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class AddIndexesToRolesTable extends Migration
{
    public function up()
    {
        Schema::table('initbiz_cumulusroles_cluster_roles', function (Blueprint $table) {
            $table->index('code', 'initbiz_cumulusroles_cluster_roles_code');
            $table->foreign('cluster_id', 'initbiz_cumulusroles_cluster_roles_cluster_id')
                  ->references('id')->on('initbiz_cumuluscore_clusters');
        });
    }

    public function down()
    {
        Schema::table('initbiz_cumulusroles_cluster_roles', function ($table) {
            $table->dropIndex('initbiz_cumulusroles_cluster_roles_code');
            $table->dropForeign('initbiz_cumulusroles_cluster_roles_cluster_id');
        });
    }
}
