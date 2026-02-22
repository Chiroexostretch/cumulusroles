<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateClusterRolesTable extends Migration
{
    public function up()
    {
        Schema::create('initbiz_cumulusroles_cluster_roles', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('cluster_id')->unsigned();
            $table->string('name');
            $table->string('code');
            $table->mediumText('features')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('initbiz_cumulusroles_cluster_roles');
    }
}
