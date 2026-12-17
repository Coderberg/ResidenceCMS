<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Menu;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Menu>
 */
final class MenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Menu::class);
    }

    /**
     * @return list<Menu>
     */
    public function findItems(): array
    {
        return $this->findBy([], ['sort_order' => 'ASC']);
    }

    /**
     * @param list<int|string> $items
     */
    public function reorderItems(array $items): void
    {
        $i = 1;

        foreach ($items as $item) {
            $this->createQueryBuilder('i')
                ->update(Menu::class, 'm')
                ->set('m.sort_order', $i)
                ->where('m.id = ?1')
                ->setParameter(1, $item)
                ->getQuery()
                ->execute();

            ++$i;
        }
    }
}
