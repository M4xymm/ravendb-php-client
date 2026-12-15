<?php

namespace tests\RavenDB\Test\Client\Lazy\_LazyTest;

class ContactDto
{
    private ?string $contactId = null;
    private ?string $contactName = null;
    private ?DetailArray $contactDetails = null;

    public function getContactId(): ?string
    {
        return $this->contactId;
    }

    public function setContactId(?string $contactId): void
    {
        $this->contactId = $contactId;
    }

    public function getContactName(): ?string
    {
        return $this->contactName;
    }

    public function setContactName(?string $contactName): void
    {
        $this->contactName = $contactName;
    }

    public function getContactDetails(): ?DetailArray
    {
        return $this->contactDetails;
    }

    public function setContactDetails(?DetailArray $contactDetails): void
    {
        $this->contactDetails = $contactDetails;
    }
}
