<?php

namespace App\Models;

use App\Models\Module;
use App\Models\Feature;
use Spatie\Permission\Models\Permission;

class Permissions extends Permission
{
    /**
     * Get the module associated with the permission.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function module()
    {
        return $this->belongsTo(Module::class)->orderBy('module_name', 'ASC');
    }

    /**
     * Get the features associated with the permission.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function features()
    {
        return $this->hasOne(Feature::class, 'permission_id');
    }
}
