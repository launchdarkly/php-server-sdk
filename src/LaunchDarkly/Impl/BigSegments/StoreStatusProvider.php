<?php

declare(strict_types=1);

namespace LaunchDarkly\Impl\BigSegments;

use Exception;
use LaunchDarkly\Subsystems;
use LaunchDarkly\Types;
use Psr\Log\LoggerInterface;
use SplObjectStorage;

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
        if ($this->lastStatus != $status) {
            $old = $this->lastStatus;
            $this->lastStatus = $status;

            $this->notify(old: $old, new: $status);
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
            } catch (Exception $e) {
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
