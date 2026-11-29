<?php

declare(strict_types=1);

/*
 * Gives phpstan-doctrine the entity manager, so it can check DQL and repository calls
 * against the mapping. Boots the test kernel; nothing connects to the database.
 */

use App\Kernel;
use Doctrine\ORM\EntityManagerInterface;

require __DIR__.'/bootstrap.php';

$kernel = new Kernel('test', true);
$kernel->boot();

$entityManager = $kernel->getContainer()->get('doctrine')->getManager();
assert($entityManager instanceof EntityManagerInterface);

return $entityManager;
