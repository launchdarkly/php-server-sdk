<?php

declare(strict_types=1);

namespace LaunchDarkly\Impl\BigSegments;

use LaunchDarkly\Subsystems;
use LaunchDarkly\Types;
use Psr\Log\LoggerInterface;
use SplObjectStorage;
use Throwable;

class StoreStatusProvider implements Subsystems\BigSegmentStatusProvider
{
    private SplObjectStorage $listeners;
    /**
     * @var callable(): Types\BigSegmentsStoreStatus
     */
    private $statusFn;
    private ?Types\BigSegmentsStoreStatus $lastStatus;
    private LoggerInterface $logger;
    /**
     * @var list<array{?Types\BigSegmentsStoreStatus, Types\BigSegmentsStoreStatus}>
     */
    private array $pendingChanges = [];
    private bool $notifying = false;

    /**
     * @param callable(): Types\BigSegmentsStoreStatus $statusFn
     */
    public function __construct(callable $statusFn, LoggerInterface $logger)
    {
        $this->listeners = new SplObjectStorage();
        $this->statusFn = $statusFn;
        $this->lastStatus = null;
        $this->logger = $logger;
    }

    public function attach(Subsystems\BigSegmentStatusListener $listener): void
    {
        $this->listeners->offsetSet($listener);
    }

    public function detach(Subsystems\BigSegmentStatusListener $listener): void
    {
        $this->listeners->offsetUnset($listener);
    }

    /**
    * @internal
    */
    public function updateStatus(Types\BigSegmentsStoreStatus $status): void
    {
        if ($this->lastStatus == $status) {
            return;
        }

        $this->pendingChanges[] = [$this->lastStatus, $status];
        $this->lastStatus = $status;

        // A listener can cause another status update while it runs. That
        // update only adds to the queue. The outer call delivers each change
        // to all listeners in order, so no listener gets an older status last.
        if ($this->notifying) {
            return;
        }

        $this->notifying = true;
        try {
            while ($this->pendingChanges) {
                [$old, $new] = array_shift($this->pendingChanges);
                $this->notify(old: $old, new: $new);
            }
        } finally {
            $this->notifying = false;
        }
    }

    private function notify(?Types\BigSegmentsStoreStatus $old, Types\BigSegmentsStoreStatus $new): void
    {
        // Iterate over a copy. A listener can detach itself during the loop.
        // If the loop uses the live storage, that skips the next listener.
        /** @var Subsystems\BigSegmentStatusListener $listener */
        foreach (clone $this->listeners as $listener) {
            try {
                $listener->statusChanged($old, $new);
            } catch (Throwable $e) {
                $this->logger->warning('A big segments status listener threw an exception', ['exception' => $e->getMessage()]);
            }
        }
    }

    public function lastStatus(): ?Types\BigSegmentsStoreStatus
    {
        return $this->lastStatus;
    }

    public function status(): Types\BigSegmentsStoreStatus
    {
        return ($this->statusFn)();
    }
}
