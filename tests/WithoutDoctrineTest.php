<?php

namespace Base\Legal\Tests;

use Base\Admin\AdminBundle;
use Base\Database\Repository\Repositories;
use Base\Legal\LegalBundle;
use Base\Legal\Practice\Entity\Area;
use Base\Office\OfficeBundle;
use Base\Testing\PackageKernel;
use Base\Testing\WithoutPackages;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/legal 3.0 requires no Doctrine package: Doctrine's namespaces made absent from the process
 * (Base\Testing\WithoutPackages), a lawyer's site on the core alone and omnibridge/eloquent on SQLite
 * (Base\Testing\PackageKernel). The practice's entities and the lawyer's own (src/Practice/Entity,
 * src/Lawyer/Entity) are given through base.entity_folders for that profession alone, omnibridge:schema:create
 * makes their tables - none of the notary's - and a field of practice is written and read back through its
 * repository.
 */
final class WithoutDoctrineTest extends TestCase
{
    use NeedsOffice;

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testALawyersPracticeRunsWithoutDoctrine(): void
    {
        if (!class_exists(PackageKernel::class) || !class_exists('Omnibridge\\Eloquent\\Omnibase\\EloquentPersistence') || !\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Needs omnisense/omnibase 7.2, omnibridge/eloquent and pdo_sqlite.');
        }
        ini_set('memory_limit', '1G');
        WithoutPackages::install();
        self::assertFalse(class_exists(\Doctrine\ORM\EntityManager::class));

        $bundles = [AdminBundle::class];
        if (class_exists(\Omnimeet\Bridge\Symfony\OmnimeetBundle::class)) {
            $bundles[] = \Omnimeet\Bridge\Symfony\OmnimeetBundle::class;
        }
        // The office's document vault keeps its files on a Flysystem storage (local.share, which office declares).
        $bundles[] = \League\FlysystemBundle\FlysystemBundle::class;
        array_push($bundles, OfficeBundle::class, LegalBundle::class);
        $kernel = new PackageKernel($bundles, ['framework' => ['http_client' => true, 'lock' => true], 'office' => ['recipient' => 'contact@example.org', 'sender' => 'noreply@example.org'], 'flysystem' => ['storages' => ['local.cache' => ['adapter' => 'local', 'options' => ['directory' => sys_get_temp_dir().'/flysystem-cache']]]], 'legal' => ['profession' => 'lawyer']], name: 'legal-without-doctrine');
        $kernel->clean();
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->createSchema();
        } finally {
            ob_end_clean();
        }
        $container = $kernel->getContainer();
        self::assertSame('eloquent', $container->getParameter('base.persistence'));

        $pdo = $container->get('omnibridge.eloquent.connection')->getPdo();
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
        foreach (['legal_area', 'legal_area_member', 'legal_attorney'] as $table) {
            self::assertContains($table, $tables, $table.': the lawyer\'s practice and profile');
        }
        self::assertSame([], array_values(array_filter($tables, static fn (string $table): bool => str_starts_with($table, 'notary') || str_starts_with($table, 'legal_notary'))), 'no table of another profession');

        $unitOfWork = $container->get(\Base\Contract\UnitOfWork::class);
        $unitOfWork->persist((new Area('Droit du travail'))->setItems(['Licenciement']));
        $unitOfWork->flush();
        $unitOfWork->clear();
        $area = $container->get(Repositories::class)->of(Area::class)->findOneBy(['name' => 'Droit du travail']);
        self::assertInstanceOf(Area::class, $area);
        self::assertSame(['Licenciement'], $area->getItems());

        self::assertSame([], array_values(array_filter(get_declared_classes(), static fn (string $class): bool => str_starts_with($class, 'Doctrine\\ORM\\') || str_starts_with($class, 'Symfony\\Bridge\\Doctrine\\'))));
        $kernel->shutdown();
        $kernel->clean();
    }
}
