<?php

namespace Tests\Feature;

use App\Models\Factory;
use App\Models\Role;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** A factory's head count is the real number of its workers, never a number typed in. */
class FactoryWorkerCountTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        // The factory has one worker (the fixture employee); add two more, one of them in the other factory.
        $this->makeUser(Role::EMPLOYEE, ['factory_id' => $this->factory->id, 'email' => 'second@test.test']);
        $this->makeUser(Role::EMPLOYEE, ['factory_id' => $this->otherFactory->id, 'email' => 'third@test.test']);
    }

    public function test_a_factory_is_created_without_a_worker_number(): void
    {
        $payload = ['id' => -1, 'name' => 'New Mill', 'location' => 'Gazipur', 'time_zone' => 'Asia/Dhaka', 'ticketAccess' => '1'];

        $this->actingAs($this->superAdmin)->postJson('/factory-list', $payload)->assertExactJson(['Created']);

        $this->assertDatabaseHas('factorys', ['name' => 'New Mill', 'number_of_workers' => 0]);
    }

    public function test_the_factory_list_shows_the_real_number_of_workers(): void
    {
        $rows = collect($this->actingAs($this->superAdmin)->getJson('/factory-list?draw=1&start=0&length=50')->assertOk()->json('data'))
            ->keyBy('id');

        // Workers only: the factory admin of the fixtures is staff and is not counted.
        $this->assertSame(2, $rows[$this->factory->id]['workers_count']);
        $this->assertSame(1, $rows[$this->otherFactory->id]['workers_count']);
        $this->assertArrayNotHasKey('number_of_workers', $rows[$this->factory->id]);
    }

    public function test_the_factory_list_sorts_by_the_real_count(): void
    {
        $query = http_build_query([
            'draw' => 1, 'start' => 0, 'length' => 50,
            'columns' => [['data' => 'workers_count']], 'order' => [['column' => 0, 'dir' => 'desc']],
        ]);

        $ids = collect($this->actingAs($this->superAdmin)->getJson('/factory-list?'.$query)->json('data'))->pluck('id')->all();

        $this->assertSame([$this->factory->id, $this->otherFactory->id], $ids);
    }

    public function test_the_chooser_shows_each_factorys_real_count_and_follows_changes(): void
    {
        $count = fn () => $this->actingAs($this->superAdmin)->get('/choose-factory')->assertOk()->viewData('factories')->keyBy('id');

        $this->assertSame([2, 1], [(int) $count()[$this->factory->id]->workers_count, (int) $count()[$this->otherFactory->id]->workers_count]);

        $this->makeUser(Role::EMPLOYEE, ['factory_id' => $this->otherFactory->id, 'email' => 'fourth@test.test']);
        DB::table('factorys')->where('id', $this->factory->id)->update(['number_of_workers' => 99999]);   // a stale typed number is ignored

        $this->assertSame([2, 2], [(int) $count()[$this->factory->id]->workers_count, (int) $count()[$this->otherFactory->id]->workers_count]);
        $this->actingAs($this->superAdmin)->get('/choose-factory')->assertSee('2 workers')->assertDontSee('99,999');
    }

    public function test_a_factory_admin_sees_their_own_factory_with_its_count(): void
    {
        $this->actingAs($this->factoryAdmin);

        $factories = app(FactoryContext::class)->accessibleFactories();

        $this->assertSame([$this->factory->id], $factories->pluck('id')->all());
        $this->assertSame(2, (int) $factories->first()->workers_count);
        $this->assertSame(2, (int) Factory::query()->withWorkerCount()->find($this->factory->id)->workers_count);
    }
}
