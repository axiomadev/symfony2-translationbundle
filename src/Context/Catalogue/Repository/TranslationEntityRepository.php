<?php

namespace Axioma\TranslationBundle\Context\Catalogue\Repository;

use Axioma\TranslationBundle\Entity\TranslationEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method TranslationEntity|null find($id, $lockMode = null, $lockVersion = null)
 * @method TranslationEntity|null findOneBy(array $criteria, array $orderBy = null)
 * @method TranslationEntity[]    findAll()
 * @method TranslationEntity[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TranslationEntityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TranslationEntity::class);
    }

    public function getLastUpdated(): ?\DateTimeInterface
    {
        try {
            $result = $this
                ->createQueryBuilder('t')
                ->select('t.updated')
                ->orderBy('t.updated', 'DESC')
                ->setMaxResults(1)
                ->getQuery()
                ->getSingleResult();
        } catch (NoResultException|NonUniqueResultException $e) {
            return null;
        }

        return $result['updated'] ?? null;
    }

    public function getAllDomainsByLocale(): array
    {
        return $this->createQueryBuilder('t')
            ->select('t.locale, t.domain')
            ->addGroupBy('t.locale')
            ->addGroupBy('t.domain')
            ->getQuery()
            ->getArrayResult();
    }

    public function getAllLocales(): array
    {
        $result = $this->createQueryBuilder('t')
            ->select('t.locale')
            ->addGroupBy('t.locale')
            ->getQuery()
            ->getArrayResult();

        return array_unique(array_column($result, 'locale'));
    }
}
