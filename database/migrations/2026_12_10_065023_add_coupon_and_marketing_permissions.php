<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * New permissions are added and handed to their default roles without
     * touching any role changes staff already made.
     */
    public function up(): void
    {
        $grants = [
            'coupons.manage' => ['কুপন কোড', [Role::Manager, Role::Marketing]],
            'marketing.settings' => ['চ্যাট বাটন, অ্যানালিটিক্স ও SEO', [Role::Marketing]],
        ];

        foreach ($grants as $name => [$label, $roles]) {
            $permission = Permission::firstOrCreate(['name' => $name], ['label' => $label]);
            $permission->roles()->syncWithoutDetaching(Role::whereIn('name', $roles)->pluck('id'));
        }
    }

    public function down(): void
    {
        Permission::whereIn('name', ['coupons.manage', 'marketing.settings'])->delete();
    }
};
