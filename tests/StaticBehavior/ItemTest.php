<?php

declare(strict_types=1);

namespace Horat1us\Yii\Tests\StaticBehavior;

use Horat1us\Yii\Tests\MockMethodsTrait;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Horat1us\Yii\StaticBehavior;
use yii\base;

/**
 * Class ItemTest
 * @package Horat1us\Yii\Tests\StaticBehavior
 */
#[CoversMethod(StaticBehavior\Item::class, 'init')]
#[CoversMethod(StaticBehavior\Item::class, '__invoke')]
class ItemTest extends TestCase
{
    use MockMethodsTrait;

    public function testInvalidHandlers(): void
    {
        /** @var MockObject|StaticBehavior\Item $item */
        /** @noinspection PhpUnhandledExceptionInspection */
        $item = $this->getMockBuilder(StaticBehavior\Item::class)
            ->disableOriginalConstructor()
            ->onlyMethods(static::methodsExcept(StaticBehavior\Item::class, ['init',]))
            ->getMock();

        $item->expects($this->once())
            ->method('handlers')
            ->with()
            ->willReturn([
                'string-handler' => '__invoke',
                'closure-handler' => function (): void {
                },
                'array-handler' => [$item, '__invoke',],
                'invalidMethodNameHandler' => 'invalid_method_name',
            ]);

        $this->expectExceptionMessage('Invalid handler configured for invalidMethodNameHandler event.');
        $this->expectException(base\InvalidConfigException::class);

        /** @noinspection PhpUnhandledExceptionInspection we expect this exception */
        $item->init();
    }

    public function testInvokeInvalidEvent(): void
    {
        /** @var MockObject|StaticBehavior\Item $item */
        /** @noinspection PhpUnhandledExceptionInspection */
        $item = $this->getMockBuilder(StaticBehavior\Item::class)
            ->disableOriginalConstructor()
            ->onlyMethods(static::methodsExcept(StaticBehavior\Item::class, ['__invoke',]))
            ->getMock();

        $item->expects($this->once())
            ->method('handlers')
            ->with()
            ->willReturn([
                'event' => function () {
                },
            ]);

        $event = $this->mockEvent();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1);
        $this->expectExceptionMessage(get_class($item) . " can not handle event-name");

        $item($event);
    }

    public function testInvokeStringMethod(): void
    {
        $event = $this->mockEvent();

        /** @var MockObject|StaticBehavior\Item $item */
        /** @noinspection PhpUnhandledExceptionInspection */
        $item = $this->getMockBuilder(ItemFixture::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['handlers', 'handleEvent',])
            ->getMock();

        $item->expects($this->once())
            ->method('handlers')
            ->with()
            ->willReturn([
                $event->name => 'handleEvent',
            ]);

        $item->expects($this->once())
            ->method('handleEvent')
            ->with($event);

        $item($event);
    }

    public function testInvokeCallable(): void
    {
        $event = $this->mockEvent();

        /** @var MockObject|StaticBehavior\Item $item */
        /** @noinspection PhpUnhandledExceptionInspection */
        $item = $this->getMockBuilder(ItemFixture::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['handlers', 'handleEventCallable',])
            ->getMock();

        $item->expects($this->once())
            ->method('handlers')
            ->with()
            ->willReturn([
                $event->name => [$item, 'handleEventCallable',],
            ]);

        $item->expects($this->once())
            ->method('handleEventCallable')
            ->with($event);

        $item($event);
    }

    protected function mockEvent(): base\Event
    {
        return new base\Event([
            'name' => 'event-name',
        ]);
    }
}
