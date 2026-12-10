<?php

namespace RavenDB\ServerWide\Operations\OngoingTasks;

use RavenDB\Http\ResultInterface;
use Symfony\Component\Serializer\Attribute\SerializedName;

class ServerWideTaskResponse implements ResultInterface
{
    #[SerializedName("Name")]
    private ?string $name = null;

    #[SerializedName("RaftCommandIndex")]
    private ?int $raftCommandIndex = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getRaftCommandIndex(): ?int
    {
        return $this->raftCommandIndex;
    }

    public function setRaftCommandIndex(?int $raftCommandIndex): void
    {
        $this->raftCommandIndex = $raftCommandIndex;
    }
}
