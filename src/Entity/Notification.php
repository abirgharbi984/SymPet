<?php

namespace App\Entity;

use App\Enum\TypeNotification;
use App\Repository\NotificationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationRepository::class)]
class Notification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: TypeNotification::class)]
    private TypeNotification $type;

    #[ORM\Column(length: 255)]
    private string $message;

    #[ORM\Column]
    private bool $lu = false;

    #[ORM\Column]
    private \DateTime $createdAt;

    /** Données contextuelles optionnelles (ex: id commande, id produit) */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $contexte = null;

    public function __construct(TypeNotification $type, string $message, ?array $contexte = null)
    {
        $this->type      = $type;
        $this->message   = $message;
        $this->contexte  = $contexte;
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getType(): TypeNotification { return $this->type; }

    public function getMessage(): string { return $this->message; }

    public function isLu(): bool { return $this->lu; }

    public function setLu(bool $lu): static { $this->lu = $lu; return $this; }

    public function getCreatedAt(): \DateTime { return $this->createdAt; }

    public function getContexte(): ?array { return $this->contexte; }
}