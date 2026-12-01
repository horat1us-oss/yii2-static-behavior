<?php

declare(strict_types=1);

namespace Horat1us\Yii\Tests\StaticBehavior;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Horat1us\Yii\StaticBehavior;
use yii\console;
use yii\base;

/**
 * Class BootstrapTest
 * @package Horat1us\Yii\Tests\StaticBehavior
 */
#[CoversMethod(StaticBehavior\Bootstrap::class, 'init')]
#[CoversMethod(StaticBehavior\Bootstrap::class, 'attach')]
#[CoversMethod(StaticBehavior\Bootstrap::class, 'detach')]
#[CoversMethod(StaticBehavior\Bootstrap::class, 'bootstrap')]
class BootstrapTest extends TestCase
{
    public function testInvalidConfiguration(): void
    {
        $this->expectException(base\InvalidConfigException::class);
        new StaticBehavior\Bootstrap([
            'behaviors' => [
                new \stdClass(),
            ],
        ]);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testInstantiating(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->getMockBuilder(StaticBehavior::class)
            ->disableOriginalConstructor()
            ->getMock();

        $bootstrap = new StaticBehavior\Bootstrap([
            'behaviors' => [
                'mock' => get_class($behavior),
            ],
        ]);


        $this->assertInstanceOf(
            get_class($behavior),
            $bootstrap->behaviors['mock'],
        );
    }

    public function testAttaching(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $firstBehavior = $this->createMock(StaticBehavior::class);
        $firstBehavior->expects($this->once())
            ->method('attach');

        /** @noinspection PhpUnhandledExceptionInspection */
        $secondBehavior = $this->createMock(StaticBehavior::class);
        $secondBehavior->expects($this->once())
            ->method('attach');

        $bootstrap = new StaticBehavior\Bootstrap([
            'behaviors' => [
                $firstBehavior,
                $secondBehavior,
            ],
        ]);

        /** @noinspection PhpUnhandledExceptionInspection behavior mocked */
        $bootstrap->attach();
    }

    public function testDetaching(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $firstBehavior = $this->createMock(StaticBehavior::class);
        $firstBehavior->expects($this->once())
            ->method('detach');

        /** @noinspection PhpUnhandledExceptionInspection */
        $secondBehavior = $this->createMock(StaticBehavior::class);
        $secondBehavior->expects($this->once())
            ->method('detach');

        $bootstrap = new StaticBehavior\Bootstrap([
            'behaviors' => [
                $firstBehavior,
                $secondBehavior,
            ],
        ]);

        /** @noinspection PhpUnhandledExceptionInspection behavior mocked */
        $bootstrap->detach();
    }

    public function testBootstrap(): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $behavior = $this->createStub(StaticBehavior::class);
        $bootstrap = new StaticBehavior\Bootstrap([
            'behaviors' => [$behavior,],
        ]);

        /** @var console\Application|MockObject $application */
        /** @noinspection PhpUnhandledExceptionInspection */
        $application = $this->createMock(console\Application::class);

        $calls = [];
        $application->expects($this->exactly(2))
            ->method('on')
            ->willReturnCallback(function (string $name, $handler) use (&$calls): void {
                $calls[] = [$name, $handler,];
            });

        $bootstrap->bootstrap($application);

        $this->assertSame(
            [
                [base\Application::EVENT_BEFORE_REQUEST, [$bootstrap, 'attach'],],
                [base\Application::EVENT_AFTER_REQUEST, [$bootstrap, 'detach'],],
            ],
            $calls,
        );
    }
}
