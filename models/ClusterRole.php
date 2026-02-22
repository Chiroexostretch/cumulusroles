<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Models;

use Model;
use RainLab\User\Models\User;
use Initbiz\CumulusCore\Models\Cluster;

/**
 * ClusterRole Model
 */
class ClusterRole extends Model
{
    use \October\Rain\Database\Traits\Nullable;
    use \October\Rain\Database\Traits\Sluggable;
    use \October\Rain\Database\Traits\Validation;

    public const ADMIN = 'ADMIN';

    /**
     * @var string The database table used by the model.
     */
    public $table = 'initbiz_cumulusroles_cluster_roles';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Generate slugs for these attributes.
     */
    protected $slugs = [
        'code' => 'name',
    ];

    /**
     * Fields to be set as null when left empty
     * @var array
     */
    protected $nullable = [
        'features',
    ];

    /**
     * @var array Validation rules for attributes
     */
    public $rules = [
        'name' => 'required',
        'features' => 'required',
    ];

    /**
     * @var array Attributes to be cast to JSON
     */
    protected $jsonable = ['features'];

    /**
     * @var array Attributes to be cast to Argon (Carbon) instances
     */
    protected $dates = [
        'created_at',
        'updated_at'
    ];

    public $belongsToMany = [
        'clusters' => [
            Cluster::class,
            'table' => 'initbiz_cumulusroles_clusters_cluster_roles',
            'timestamps' => true,
        ],
        'users' => [
            User::class,
            'table' => 'initbiz_cumuluscore_cluster_user',
            'key' => 'role_id',
            'otherKey' => 'user_id',
        ]
    ];

    public function beforeSave()
    {
        // It has to be reset to null if none feature selected
        // Return false to stop saving as well
        if ($this->features === '0') {
            $this->features = null;
            return false;
        }
    }

    /**
     * Check if role has access to the feature using
     * feature code or regex with asterisk
     *
     * @param string $featureCode
     * @return boolean
     */
    public function hasFeature(string $featureCode): bool
    {
        if (in_array($featureCode, $this->features, true)) {
            return true;
        }

        if ((strlen($featureCode) > 1) && ends_with($featureCode, '*')) {
            $featureCodeWithoutAsterisk = substr($featureCode, 0, -1);
            foreach ($this->features as $feature) {
                if (starts_with($feature, $featureCodeWithoutAsterisk)) {
                    return true;
                }
            }
        }

        return false;
    }
}
