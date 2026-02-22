<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class AddRoleToClusterUserTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('initbiz_cumuluscore_cluster_user')) {
            Schema::table('initbiz_cumuluscore_cluster_user', function ($table) {
                $table->integer('role_id')->unsigned()->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('initbiz_cumuluscore_cluster_user', 'role_id')) {
            Schema::table('initbiz_cumuluscore_cluster_user', function ($table) {
                $table->dropColumn('role_id');
            });
        };
    }
}
