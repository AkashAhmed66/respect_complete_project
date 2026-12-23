<?php

namespace Tests\Unit;

use App\Services\Push\PushTopics;
use PHPUnit\Framework\TestCase;

class PushTopicsTest extends TestCase
{
    public function test_topic_names_only_use_characters_firebase_allows(): void
    {
        foreach (['Quality Control', 'ঢাকা বিভাগ', "Finishing\t&/Packing!", str_repeat('x', 400)] as $department) {
            $this->assertMatchesRegularExpression('/^[a-zA-Z0-9-_.~%]+$/', PushTopics::department(12, $department));
        }
    }

    public function test_a_department_is_the_same_topic_whatever_its_case_or_surrounding_spaces(): void
    {
        $this->assertSame(PushTopics::department(3, 'Production'), PushTopics::department(3, '  production '));
        $this->assertNotSame(PushTopics::department(3, 'Production'), PushTopics::department(4, 'Production'));
        $this->assertNotSame(PushTopics::department(3, 'Production'), PushTopics::department(3, 'Quality'));
    }

    public function test_a_person_is_subscribed_to_everyone_their_factory_and_their_department(): void
    {
        $this->assertSame(['all', 'f3', PushTopics::department(3, 'Production')], PushTopics::forUser(3, ' Production '));
        $this->assertSame(['all', 'f3'], PushTopics::forUser(3, null));
        $this->assertSame(['all', 'f3'], PushTopics::forUser(3, '   '));
        $this->assertSame(['all'], PushTopics::forUser(null, 'Production'));
        $this->assertSame(['all'], PushTopics::forUser(0, 'Production'));
    }

    public function test_content_for_chosen_departments_goes_to_those_department_topics(): void
    {
        $item = (object) ['factory_id' => 3, 'departments' => 'Production,       Finishing , production'];

        $this->assertSame(
            [PushTopics::department(3, 'Production'), PushTopics::department(3, 'Finishing')],
            PushTopics::forAudience($item),
        );
    }

    public function test_content_with_no_departments_goes_nowhere(): void
    {
        $this->assertSame([], PushTopics::forAudience((object) ['factory_id' => 3, 'departments' => '']));
        $this->assertSame([], PushTopics::forAudience((object) ['factory_id' => 3, 'departments' => null]));
    }

    public function test_platform_wide_content_goes_to_everyone(): void
    {
        $this->assertSame(['all'], PushTopics::forAudience((object) ['factory_id' => 0, 'departments' => null]));
    }

    public function test_content_sent_to_chosen_factories_uses_a_whole_factory_or_its_departments(): void
    {
        $item = (object) ['factory_id' => -1, 'departments' => null, 'audience' => [
            ['factory_id' => 1, 'departments' => null, 'all' => true],
            ['factory_id' => 2, 'departments' => 'Quality', 'all' => false],
        ]];

        $this->assertSame(['f1', PushTopics::department(2, 'Quality')], PushTopics::forAudience($item));
    }

    public function test_a_wider_topic_replaces_the_narrower_ones_so_nobody_is_notified_twice(): void
    {
        $factoryAndItsDepartment = (object) ['factory_id' => -1, 'departments' => null, 'audience' => [
            ['factory_id' => 1, 'departments' => 'Quality', 'all' => false],
            ['factory_id' => 1, 'departments' => null, 'all' => true],
        ]];
        $this->assertSame(['f1'], PushTopics::forAudience($factoryAndItsDepartment));

        $everyoneAndMore = (object) ['factory_id' => -1, 'departments' => null, 'audience' => [
            ['factory_id' => 1, 'departments' => null, 'all' => true],
            ['factory_id' => 0, 'departments' => null, 'all' => true],
        ]];
        $this->assertSame(['all'], PushTopics::forAudience($everyoneAndMore));
    }
}
