<?php

namespace Tests\Support;

use App\Models\Factory;
use App\Models\User;
use App\Services\FirebaseService;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Mockery;

/**
 * Shared test data: built-in roles, two factories and one user per role.
 * Push notifications are faked so tests never reach Firebase.
 */
trait DashboardFixtures
{
    protected Factory $factory;

    protected Factory $otherFactory;

    protected User $superAdmin;

    protected User $factoryAdmin;

    protected User $brand;

    protected User $employee;

    protected $push;

    protected function setUpFixtures(): void
    {
        $this->seed(RoleSeeder::class);

        $this->push = Mockery::mock(FirebaseService::class)->shouldIgnoreMissing();
        $this->app->instance(FirebaseService::class, $this->push);

        $this->factory = $this->makeFactory('Demo Garments Ltd');
        $this->otherFactory = $this->makeFactory('Other Textiles Ltd');

        $this->superAdmin = $this->makeUser(1, ['factory_id' => 0, 'email' => 'super@test.test']);
        $this->factoryAdmin = $this->makeUser(2, ['factory_id' => $this->factory->id, 'email' => 'admin@test.test']);
        $this->brand = $this->makeUser(4, ['factory_id' => null, 'factories' => (string) $this->factory->id, 'email' => 'brand@test.test']);
        $this->employee = $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Production', 'email' => 'worker@test.test']);
    }

    protected function makeFactory(string $name, array $attributes = []): Factory
    {
        $id = DB::table('factorys')->insertGetId($attributes + [
            'name' => $name, 'location' => 'Dhaka', 'number_of_workers' => 10,
            'suspand' => 0, 'time_zone' => 'Asia/Dhaka', 'ticketAccess' => '1',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return Factory::query()->findOrFail($id);
    }

    protected function makeUser(int $roleId, array $attributes = []): User
    {
        $id = DB::table('users')->insertGetId($attributes + [
            'name' => 'User '.uniqid(), 'email' => uniqid().'@test.test',
            'password' => bcrypt('Secret@123'), 'roleId' => $roleId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }

    /** Puts a super admin / brand "inside" a factory, as the factory chooser does. */
    protected function inFactory(User $user, Factory|int $factory): User
    {
        $user->forceFill(['factory_id' => $factory instanceof Factory ? $factory->id : $factory])->save();

        return $user->fresh();
    }

    protected function dataTable(array $extra = []): array
    {
        return $extra + ['draw' => 1, 'start' => 0, 'length' => 10, 'search' => ['value' => ''], 'order' => [['column' => 1, 'dir' => 'asc']]];
    }

    protected function insertRow(string $table, array $attributes): int
    {
        return DB::table($table)->insertGetId($attributes);
    }
}
