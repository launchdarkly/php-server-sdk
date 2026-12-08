<?php

namespace LaunchDarkly\Tests\Impl\BigSegments;

use LaunchDarkly\Impl\BigSegments;
use LaunchDarkly\Subsystems\BigSegmentStatusListener;
use LaunchDarkly\Types;
use LaunchDarkly\Types\BigSegmentsStoreStatus;

class StoreStatusProviderTest extends \PHPUnit\Framework\TestCase
{
    public function testStatusDelegatesToStatusFn(): void
    {
        $statuses = [
            new Types\BigSegmentsStoreStatus(true, true),
            new Types\BigSegmentsStoreStatus(true, false),
            new Types\BigSegmentsStoreStatus(false, true),
            new Types\BigSegmentsStoreStatus(false, false),
        ];

        $provider = new BigSegments\StoreStatusProvider(
            function () use (&$statuses): Types\BigSegmentsStoreStatus {
                return array_shift($statuses);
            },
            new \Psr\Log\NullLogger()
        );

        $status = $provider->status();
        $this->assertTrue($status->isAvailable());
        $this->assertTrue($status->isStale());

        $status = $provider->status();
        $this->assertTrue($status->isAvailable());
        $this->assertFalse($status->isStale());

        $status = $provider->status();
        $this->assertFalse($status->isAvailable());
        $this->assertTrue($status->isStale());

        $status = $provider->status();
        $this->assertFalse($status->isAvailable());
        $this->assertFalse($status->isStale());
    }

    public function testListenersAreNotifiedWhenStatusIsChanged(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        $firstListener = new SimpleListener();
        $secondListener = new SimpleListener();

        $provider->attach($firstListener);
        $provider->attach($secondListener);

        $provider->detach($firstListener);
        $provider->updateStatus(new Types\BigSegmentsStoreStatus(true, true));

        $this->assertNull($firstListener->old);
        $this->assertEquals(0, $firstListener->callCount);

        $this->assertNull($secondListener->old);
        $this->assertTrue($secondListener->new->isAvailable());
        $this->assertTrue($secondListener->new->isStale());
        $this->assertEquals(1, $secondListener->callCount);
    }

    public function testListenersIgnoredIfStatusDoesNotChange(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        $listener = new SimpleListener();
        $provider->attach($listener);

        $provider->updateStatus(new Types\BigSegmentsStoreStatus(true, false));
        $this->assertEquals(1, $listener->callCount);

        $provider->updateStatus(new Types\BigSegmentsStoreStatus(true, false));
        $this->assertEquals(1, $listener->callCount);
    }

    public function testExceptionsInListenersDoNotHaltExecution(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        $firstListener = new ExceptionListener();
        $secondListener = new SimpleListener();
        $provider->attach($firstListener);
        $provider->attach($secondListener);

        $provider->updateStatus(new Types\BigSegmentsStoreStatus(true, false));

        $this->assertEquals(1, $firstListener->callCount);

        $this->assertNull($secondListener->old);
        $this->assertTrue($secondListener->new->isAvailable());
        $this->assertFalse($secondListener->new->isStale());
        $this->assertEquals(1, $secondListener->callCount);
    }

    public function testAttachingSameListenerTwiceNotifiesItOnce(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        $listener = new SimpleListener();
        $provider->attach($listener);
        $provider->attach($listener);

        $provider->updateStatus(new Types\BigSegmentsStoreStatus(true, true));
        $this->assertEquals(1, $listener->callCount);
    }

    public function testDetachingListenerThatIsNotAttachedDoesNothing(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        $attached = new SimpleListener();
        $provider->attach($attached);
        $provider->detach(new SimpleListener());

        $provider->updateStatus(new Types\BigSegmentsStoreStatus(true, true));
        $this->assertEquals(1, $attached->callCount);
    }

    public function testAttachAndDetachDoNotRaiseDeprecations(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        // PHP 8.5 deprecates SplObjectStorage::attach() and detach().
        $deprecations = [];
        set_error_handler(function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_DEPRECATED);
        try {
            $listener = new SimpleListener();
            $provider->attach($listener);
            $provider->detach($listener);
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $deprecations);
    }

    public function testListenerDetachingItselfDoesNotSkipOtherListeners(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        $selfDetaching = new SelfDetachingListener($provider);
        $second = new SimpleListener();
        $third = new SimpleListener();
        $provider->attach($selfDetaching);
        $provider->attach($second);
        $provider->attach($third);

        $provider->updateStatus(new Types\BigSegmentsStoreStatus(true, false));
        $this->assertEquals(1, $selfDetaching->callCount);
        $this->assertEquals(1, $second->callCount);
        $this->assertEquals(1, $third->callCount);

        $provider->updateStatus(new Types\BigSegmentsStoreStatus(false, false));
        $this->assertEquals(1, $selfDetaching->callCount);
        $this->assertEquals(2, $second->callCount);
        $this->assertEquals(2, $third->callCount);
    }

    public function testStatusChangesDuringNotificationAreDeliveredInOrder(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        $available = new Types\BigSegmentsStoreStatus(true, false);
        $unavailable = new Types\BigSegmentsStoreStatus(false, false);

        // The first listener causes a second status change while it handles
        // the first one.
        $first = new RecordingListener(function () use ($provider, $unavailable): void {
            $provider->updateStatus($unavailable);
        });
        $second = new RecordingListener();
        $provider->attach($first);
        $provider->attach($second);

        $provider->updateStatus($available);

        $expected = [[null, $available], [$available, $unavailable]];
        $this->assertSame($expected, $first->changes);
        $this->assertSame($expected, $second->changes);
        $this->assertSame($unavailable, $provider->lastStatus());
    }

    public function testErrorInListenerDoesNotStopQueuedStatusChanges(): void
    {
        $provider = new BigSegments\StoreStatusProvider(
            function (): Types\BigSegmentsStoreStatus {
                return new Types\BigSegmentsStoreStatus(true, false);
            },
            new \Psr\Log\NullLogger()
        );

        $available = new Types\BigSegmentsStoreStatus(true, false);
        $unavailable = new Types\BigSegmentsStoreStatus(false, false);

        // The first listener queues a second status change, then throws an
        // Error, which is not an Exception.
        $first = new RecordingListener(function () use ($provider, $unavailable): void {
            $provider->updateStatus($unavailable);
            throw new \Error("test error");
        });
        $second = new RecordingListener();
        $provider->attach($first);
        $provider->attach($second);

        $provider->updateStatus($available);

        $expected = [[null, $available], [$available, $unavailable]];
        $this->assertSame($expected, $first->changes);
        $this->assertSame($expected, $second->changes);
    }
}

class SimpleListener implements BigSegmentStatusListener
{
    public ?BigSegmentsStoreStatus $old = null;
    public ?BigSegmentsStoreStatus $new = null;
    public int $callCount = 0;

    public function statusChanged(?BigSegmentsStoreStatus $old, BigSegmentsStoreStatus $new): void
    {
        $this->callCount++;
        $this->old = $old;
        $this->new = $new;
    }
}

class ExceptionListener implements BigSegmentStatusListener
{
    public int $callCount = 0;

    public function statusChanged(?BigSegmentsStoreStatus $old, BigSegmentsStoreStatus $new): void
    {
        $this->callCount++;
        throw new \Exception("test exception");
    }
}

class SelfDetachingListener implements BigSegmentStatusListener
{
    public int $callCount = 0;

    public function __construct(private BigSegments\StoreStatusProvider $provider)
    {
    }

    public function statusChanged(?BigSegmentsStoreStatus $old, BigSegmentsStoreStatus $new): void
    {
        $this->callCount++;
        $this->provider->detach($this);
    }
}


class RecordingListener implements BigSegmentStatusListener
{
    /**
     * @var list<array{?BigSegmentsStoreStatus, BigSegmentsStoreStatus}>
     */
    public array $changes = [];
    /**
     * @var ?callable(): void
     */
    private $onFirstCall;

    public function __construct(?callable $onFirstCall = null)
    {
        $this->onFirstCall = $onFirstCall;
    }

    public function statusChanged(?BigSegmentsStoreStatus $old, BigSegmentsStoreStatus $new): void
    {
        $this->changes[] = [$old, $new];
        if ($this->onFirstCall !== null) {
            $callback = $this->onFirstCall;
            $this->onFirstCall = null;
            $callback();
        }
    }
}
