<?php

namespace RavenDB\Documents\Operations;

use RavenDB\Documents\Indexes\IndexState;

use Symfony\Component\Serializer\Attribute\SerializedName;

class IndexInformation extends EssentialIndexInformation
{
    #[SerializedName("IsStale")]
    private bool $stale = false;

    #[SerializedName("State")]
    private ?IndexState $state = null;

    #[SerializedName("LastIndexingTime")]
    private ?\DateTimeInterface $lastIndexingTime = null;

    public function isStale(): bool
    {
        return $this->stale;
    }

    public function setStale(bool $stale): void
    {
        $this->stale = $stale;
    }

    public function getState(): ?IndexState
    {
        return $this->state;
    }

    public function setState(?IndexState $state): void
    {
        $this->state = $state;
    }

    public function getLastIndexingTime(): ?\DateTimeInterface
    {
        return $this->lastIndexingTime;
    }

    public function setLastIndexingTime(?\DateTimeInterface $lastIndexingTime): void
    {
        $this->lastIndexingTime = $lastIndexingTime;
    }
}
