<?php

namespace App\Entity;

use App\Enum\TypeNotificationClient;
use App\Repository\NotificationClientRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationClientRepository::class)]
class NotificationClient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: TypeNotificationClient::class)]
    private TypeNotificationClient $type;

    #[ORM\Column(length: 255)]
    private string $message;

    #[ORM\Column]
    private bool $lu = false;

    #[ORM\Column]
    private \DateTime $createdAt;

    /** Lien optionnel vers la page du produit concerné */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lienProduitSlug = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    public function __construct(
        TypeNotificationClient $type,
        string $message,
        User $user,
        ?string $lienProduitSlug = null,
    ) {
        $this->type            = $type;
        $this->message         = $message;
        $this->user            = $user;
        $this->lienProduitSlug = $lienProduitSlug;
        $this->createdAt       = new \DateTime();
    }

    public function getId(): ?int                        { return $this->id; }
    public function getType(): TypeNotificationClient    { return $this->type; }
    public function getMessage(): string                 { return $this->message; }
    public function isLu(): bool                         { return $this->lu; }
    public function setLu(bool $lu): static              { $this->lu = $lu; return $this; }
    public function getCreatedAt(): \DateTime            { return $this->createdAt; }
    public function getLienProduitSlug(): ?string        { return $this->lienProduitSlug; }
    public function getUser(): User                      { return $this->user; }
}