<?php

declare(strict_types=1);

namespace Horat1us\Yii\Tests\StaticBehavior;

use Horat1us\Yii\StaticBehavior;
use yii\base;

/**
 * Item with additional handler methods to be doubled in tests
 * (replacement for MockBuilder::addMethods() removed in PHPUnit 12).
 */
abstract class ItemFixture extends StaticBehavior\Item
{
    public function handleEvent(base\Event $event): void
    {
    }

    public function handleEventCallable(base\Event $event): void
    {
    }
}
