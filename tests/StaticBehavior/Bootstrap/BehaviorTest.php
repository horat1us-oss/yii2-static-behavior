<?php

declare(strict_types=1);

namespace Horat1us\Yii\Tests\StaticBehavior\Bootstrap;

use Horat1us\Yii\Tests\MockMethodsTrait;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Horat1us\Yii\StaticBehavior;
use yii\base;

/**
 * Class BehaviorTest
 * @package Horat1us\Yii\Tests\StaticBehavior\Bootstrap
 */
#[CoversMethod(StaticBehavior\Bootstrap\Behavior::class, 'init')]
#[CoversMethod(StaticBehavior\Bootstrap\Behavior::class, 'beforeAction')]
#[CoversMethod(StaticBehavior\Bootstrap\Behavior::class, 'afterAction')]
#[CoversMethod(StaticBehavior\Bootstrap\Behavior::class, 'events')]
class BehaviorTest extends TestCase
{
    use MockMethodsTrait;

    public function testInvalidConfiguration(): void
    {
        $this->expectException(base\InvalidConfigException::class);
        new StaticBehavior\Bootstrap\Behavior([
            'behaviors' => [
                new \stdClass(),
            ],
        ]);
    }

    public function testInvalidEventsConfiguration(): void
    {
        $this->expectExceptionMessage('Invalid handler for afterAction: only beforeAction and afterAction supported');
        $this->expectExceptionCode(1);
        $this->expectException(base\InvalidConfigException::class);

        new StaticBehavior\Bootstrap\Behavior([
            'behaviors' => [],
            'events' => [
                base\Module::EVENT_AFTER_ACTION => 'invalid-method',
            ],
        ]);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testInstantiating(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $staticBehavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->getMock();

        $behavior = new StaticBehavior\Bootstrap\Behavior([
            'behaviors' => [
                'mock' => get_class($staticBehavior),
            ],
        ]);

        $this->assertInstanceOf(
            get_class($staticBehavior),
            $behavior->behaviors['mock'],
        );
    }

    public function testAttachingBeforeAction(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $firstBehavior = $this->createMock(StaticBehavior::class);
        $firstBehavior->expects($this->once())
            ->method('attach');

        /** @noinspection PhpUnhandledExceptionInspection */
        $secondBehavior = $this->createMock(StaticBehavior::class);
        $secondBehavior->expects($this->once())
            ->method('attach');

        $behavior = new StaticBehavior\Bootstrap\Behavior([
            'behaviors' => [
                $firstBehavior,
                $secondBehavior,
            ],
        ]);

        /** @noinspection PhpUnhandledExceptionInspection behavior mocked */
        $behavior->beforeAction();
    }

    public function testDetachingAfterAction(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $firstBehavior = $this->createMock(StaticBehavior::class);
        $firstBehavior->expects($this->once())
            ->method('detach');

        /** @noinspection PhpUnhandledExceptionInspection */
        $secondBehavior = $this->createMock(StaticBehavior::class);
        $secondBehavior->expects($this->once())
            ->method('detach');

        $behavior = new StaticBehavior\Bootstrap\Behavior([
            'behaviors' => [
                $firstBehavior,
                $secondBehavior,
            ],
        ]);

        /** @noinspection PhpUnhandledExceptionInspection behavior mocked */
        $behavior->afterAction();
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testAttach(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        /** @var MockObject|StaticBehavior\Bootstrap\Behavior $behavior */
        $behavior = $this->getMockBuilder(StaticBehavior\Bootstrap\Behavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(static::methodsExcept(StaticBehavior\Bootstrap\Behavior::class, ['attach', 'events',]))
            ->getMock();

        /** @noinspection PhpUnhandledExceptionInspection */
        /** @var MockObject|base\Component $owner */
        $owner = $this->createMock(base\Component::class);
        $calls = [];
        $owner->expects($this->exactly(2))
            ->method('on')
            ->willReturnCallback(function (string $name, $handler) use (&$calls): void {
                $calls[] = ['on', $name, $handler,];
            });

        $behavior->attach($owner);

        $this->assertSame(
            [
                ['on', base\Module::EVENT_BEFORE_ACTION, [$behavior, 'beforeAction'],],
                ['on', base\Module::EVENT_AFTER_ACTION, [$behavior, 'afterAction'],],
            ],
            $calls,
        );
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testDetach(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        /** @var MockObject|StaticBehavior\Bootstrap\Behavior $behavior */
        $behavior = $this->getMockBuilder(StaticBehavior\Bootstrap\Behavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();

        /** @noinspection PhpUnhandledExceptionInspection */
        /** @var MockObject|base\Component $owner */
        $owner = $this->createMock(base\Component::class);

        $calls = [];
        $owner->expects($this->exactly(2))
            ->method('on')
            ->willReturnCallback(function (string $name, $handler) use (&$calls): void {
                $calls[] = ['on', $name, $handler,];
            });
        $owner->expects($this->exactly(2))
            ->method('off')
            ->willReturnCallback(function (string $name, $handler) use (&$calls): bool {
                $calls[] = ['off', $name, $handler,];
                return true;
            });

        $behavior->attach($owner);
        $behavior->detach();

        $this->assertSame(
            [
                ['on', base\Module::EVENT_BEFORE_ACTION, [$behavior, 'beforeAction'],],
                ['on', base\Module::EVENT_AFTER_ACTION, [$behavior, 'afterAction'],],
                ['off', base\Module::EVENT_BEFORE_ACTION, [$behavior, 'beforeAction'],],
                ['off', base\Module::EVENT_AFTER_ACTION, [$behavior, 'afterAction'],],
            ],
            $calls,
        );
    }

    public function testConfigurableEvents(): void
    {
        $behavior = new StaticBehavior\Bootstrap\Behavior();
        $events = [
            'CUSTOM_AFTER_ACTION' => 'afterAction',
            'CUSTOM_BEFORE_ACTION' => 'beforeAction',
        ];
        $behavior->events = $events;

        $this->assertEquals(
            $events,
            $behavior->events(),
        );
    }
}
