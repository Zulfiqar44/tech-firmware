<?php

namespace App\Repository;

use App\Entity\SoftwareVersion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SoftwareVersion>
 */
class SoftwareVersionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SoftwareVersion::class);
    }

    /**
     * Find all versions matching the given system_version_alt (case-insensitive).
     *
     * @return SoftwareVersion[]
     */
    public function findBySystemVersionAlt(string $versionAlt): array
    {
        return $this->createQueryBuilder('sv')
            ->where('LOWER(sv.systemVersionAlt) = LOWER(:version)')
            ->setParameter('version', $versionAlt)
            ->getQuery()
            ->getResult();
    }

    /**
     * Returns all distinct product family names for admin filtering.
     *
     * @return string[]
     */
    public function findAllNames(): array
    {
        $rows = $this->createQueryBuilder('sv')
            ->select('DISTINCT sv.name')
            ->orderBy('sv.name', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'name');
    }

    /**
     * Clears isLatest on all entries in the same product family (used before marking a new one as latest).
     */
    public function clearLatestForFamily(string $name, ?int $excludeId = null): void
    {
        $qb = $this->getEntityManager()->createQueryBuilder()
            ->update(SoftwareVersion::class, 'sv')
            ->set('sv.isLatest', ':false')
            ->where('sv.name = :name')
            ->setParameter('false', false)
            ->setParameter('name', $name);

        if ($excludeId !== null) {
            $qb->andWhere('sv.id != :excludeId')->setParameter('excludeId', $excludeId);
        }

        $qb->getQuery()->execute();
    }
}
