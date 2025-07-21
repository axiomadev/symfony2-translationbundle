<?php

namespace Axioma\TranslationBundle\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Axioma\TranslationBundle\Context\Catalogue\Repository\TranslationEntityRepository;

/**
 * @UniqueEntity(fields={"domain", "locale", "key"})
 * @ORM\Entity(repositoryClass=TranslationEntityRepository::class)
 * @ORM\Table(name="translations", uniqueConstraints={
 *     @ORM\UniqueConstraint(name="domain_locale_key_unique",columns={"domain", "locale", "key"})
 * })
 * @ORM\HasLifecycleCallbacks()
 */
#[ORM\Entity(repositoryClass: TranslationEntityRepository::class)]
#[ORM\Table(name: 'translations')]
#[ORM\UniqueConstraint(name: 'domain_locale_key_unique', columns: ['domain', 'locale', 'key'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['domain', 'locale', 'key'])]
class TranslationEntity
{
    /**
     * @ORM\Id
     * @ORM\Column(type="integer")
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    /**
     * @ORM\Column(name="created", type="datetime", nullable=false)
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: false)]
    private \DateTimeInterface $created;

    /**
     * @ORM\Column(name="updated", type="datetime", nullable=false)
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: false)]
    private \DateTimeInterface $updated;

    /**
     * @ORM\Column(name="domain", type="string", nullable=false)
     */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: false)]
    private string $domain;

    /**
     * @ORM\Column(name="locale", type="string", nullable=false)
     */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: false)]
    private string $locale;

    /**
     * @ORM\Column(name="`key`", type="string", nullable=false)
     */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: false)]
    private string $key;

    /**
     * @ORM\Column(name="value", type="string", nullable=false)
     */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: false)]
    private string $value;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreated(): \DateTimeInterface
    {
        return $this->created;
    }

    public function setCreated(\DateTimeInterface $created): TranslationEntity
    {
        $this->created = $created;

        return $this;
    }

    public function getUpdated(): \DateTimeInterface
    {
        return $this->updated;
    }

    public function setUpdated(\DateTimeInterface $updated): TranslationEntity
    {
        $this->updated = $updated;

        return $this;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function setDomain(string $domain): TranslationEntity
    {
        $this->domain = $domain;

        return $this;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): TranslationEntity
    {
        $this->locale = $locale;

        return $this;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function setKey(string $key): TranslationEntity
    {
        $this->key = $key;

        return $this;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): TranslationEntity
    {
        $this->value = $value;

        return $this;
    }

    /**
     * @internal
     * @ORM\PrePersist()
     */
    #[ORM\PrePersist]
    public function prePersist(): void
    {
        $now = new \DateTime('now');
        $this->created = $now;
        $this->updated = $now;
    }

    /**
     * @internal
     * @ORM\PreUpdate()
     */
    #[ORM\PreUpdate]
    public function preUpdate(): void
    {
        $this->updated = new \DateTime("now");
    }
}
