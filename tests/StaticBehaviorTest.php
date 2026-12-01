<?php

declare(strict_types=1);

namespace Horat1us\Yii\Tests;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Horat1us\Yii\StaticBehavior;
use yii\base;

/**
 * Class StaticBehaviorTest
 * @package Horat1us\Yii\Tests
 */
#[CoversMethod(StaticBehavior::class, 'init')]
#[CoversMethod(StaticBehavior::class, 'items')]
#[CoversMethod(StaticBehavior::class, 'handle')]
#[CoversMethod(StaticBehavior::class, 'detach')]
#[CoversMethod(StaticBehavior::class, 'attach')]
#[CoversMethod(StaticBehavior::class, 'on')]
#[CoversMethod(StaticBehavior::class, 'off')]
class StaticBehaviorTest extends TestCase
{
    use MockMethodsTrait;

    #[AllowMockObjectsWithoutExpectations]
    public function testInvalidTarget(): void
    {
        /** @var MockObject|StaticBehavior $behavior */
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(static::methodsExcept(StaticBehavior::class, ['init',]))
            ->getMock();

        $behavior->target = null;

        $this->expectExceptionMessage('Class name have to be specified as string, NULL given.');
        $this->expectExceptionCode(1);
        $this->expectException(base\InvalidConfigException::class);

        /** @noinspection PhpUnhandledExceptionInspection  we expects this exception */
        $behavior->init();
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testInvalidItemReference(): void
    {
        /** @var MockObject|StaticBehavior $behavior */
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(static::methodsExcept(StaticBehavior::class, ['init',]))
            ->getMock();

        $behavior->target = base\Component::class;
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior->items = [
            'closure' => function (): void {
            },
            'array-reference' => [
                'class' => base\Component::class,
            ],
            'string-reference' => base\Component::class,
            'object-reference' => $this->createStub(StaticBehavior\ItemInterface::class),
            'invalid-class-name' => 'SomeInvalidClassName',
        ];

        $this->expectExceptionMessage('Invalid reference for item invalid-class-name');
        $this->expectExceptionCode(2);
        $this->expectException(base\InvalidConfigException::class);

        /** @noinspection PhpUnhandledExceptionInspection we expects this exception */
        $behavior->init();
    }

    public function testItems(): void
    {
        $items = [\stdClass::class,];
        $behavior = new StaticBehavior([
            'target' => \stdClass::class,
            'items' => $items,
        ]);

        $this->assertEquals(
            $items,
            $behavior->items()
        );
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testHandleUnsupportedEvent(): void
    {
        /** @var MockObject|StaticBehavior $behavior */
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(static::methodsExcept(StaticBehavior::class, ['handle', 'init',]))
            ->getMock();

        $behavior->target = base\Component::class;

        $event = new base\Event([
            'name' => 'unsupported-event',
        ]);

        $this->expectExceptionMessage(
            get_class($behavior) . " can not handle yii\base\Component unsupported-event event."
        );
        $this->expectException(\InvalidArgumentException::class);

        /** @noinspection PhpUnhandledExceptionInspection will fail before container */
        $behavior->handle($event);
    }

    public function testHandlingEventCallable(): void
    {
        $event = new base\Event([
            'name' => 'closure-event',
        ]);

        /** @var MockObject|StaticBehavior $behavior */
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['items',])
            ->getMock();

        $handledEvents = [];
        $handleEvent = function (base\Event $event) use (&$handledEvents): void {
            $handledEvents[] = $event;
        };

        $behavior->target = base\Component::class;
        $behavior->expects($this->once())
            ->method('items')
            ->with()
            ->willReturn([
                $event->name => $handleEvent,
            ]);

        /** @noinspection PhpUnhandledExceptionInspection everything should be ok */
        $behavior->handle($event);

        $this->assertSame([$event,], $handledEvents);
    }

    public function testHandlingEventItem(): void
    {
        $event = new base\Event([
            'name' => 'item-event',
        ]);

        /** @var MockObject|StaticBehavior $behavior */
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['items',])
            ->getMock();

        /** @var StaticBehavior\ItemInterface|MockObject $item */
        /** @noinspection PhpUnhandledExceptionInspection */
        $item = $this->createMock(StaticBehavior\ItemInterface::class);
        $item->expects($this->once())
            ->method('__invoke')
            ->with($event);

        $behavior->target = base\Component::class;
        $behavior->expects($this->once())
            ->method('items')
            ->with()
            ->willReturn([
                $event->name => $item,
            ]);

        /** @noinspection PhpUnhandledExceptionInspection everything should be ok */
        $behavior->handle($event);
    }

    public function testDetach(): void
    {
        /** @var MockObject|StaticBehavior $behavior */
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['items', 'off',])
            ->getMock();

        $behavior->expects($this->once())
            ->method('items')
            ->with()
            ->willReturn([
                'closure' => $closure = function (): void {
                },
                'method' => $methodName = 'items',
            ]);

        $calls = [];
        $behavior->expects($this->exactly(2))
            ->method('off')
            ->willReturnCallback(function (string $event, callable $handler) use (&$calls): void {
                $calls[] = [$event, $handler,];
            });

        $behavior->detach();

        $this->assertSame(
            [
                ['closure', $closure,],
                ['method', [$behavior, 'handle',],],
            ],
            $calls
        );
    }

    public function testAttach(): void
    {
        /** @var MockObject|StaticBehavior $behavior */
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['items', 'on',])
            ->getMock();

        $behavior->expects($this->once())
            ->method('items')
            ->with()
            ->willReturn([
                'closure' => $closure = function (): void {
                },
                'method' => $methodName = 'items',
            ]);

        $calls = [];
        $behavior->expects($this->exactly(2))
            ->method('on')
            ->willReturnCallback(function (string $event, callable $handler) use (&$calls): void {
                $calls[] = [$event, $handler,];
            });

        $behavior->attach();

        $this->assertSame(
            [
                ['closure', $closure,],
                ['method', [$behavior, 'handle',],],
            ],
            $calls
        );
    }

    public function testStoringStaticEvents(): void
    {
        $event = new base\Event([
            'name' => 'some-event'
        ]);

        /** @var MockObject|StaticBehavior $behavior */
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['items',])
            ->getMock();

        /** @noinspection PhpUnhandledExceptionInspection */
        /** @var MockObject|StaticBehavior\ItemInterface $item */
        $item = $this->createMock(StaticBehavior\ItemInterface::class);
        $item->expects($this->once())
            ->method('__invoke')
            ->with($event);

        $behavior->target = base\Component::class;
        $behavior->expects($this->exactly(3))
            ->method('items')
            ->with()
            ->willReturn([
                $event->name => $item,
            ]);

        $behavior->attach();
        base\Event::trigger($behavior->target, $event->name, $event);

        $behavior->detach();
        base\Event::trigger($behavior->target, $event->name, $event);
    }
}
