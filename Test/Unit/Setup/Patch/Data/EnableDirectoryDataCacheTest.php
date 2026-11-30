<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Test\Unit\Setup\Patch\Data;

use Magento\Framework\App\Cache\Manager;
use PHPUnit\Framework\TestCase;
use Yireo\DirectoryDataCache\Setup\Patch\Data\EnableDirectoryDataCache;

class EnableDirectoryDataCacheTest extends TestCase
{
    public function testApplyEnablesAndCleansDirectoryDataCacheType(): void
    {
        $cacheManager = $this->createMock(Manager::class);
        $cacheManager->expects($this->once())->method('setEnabled')
            ->with(['directory_data'], true)
            ->willReturn(['directory_data']);
        $cacheManager->expects($this->once())->method('clean')->with(['directory_data']);

        $patch = new EnableDirectoryDataCache($cacheManager);

        $this->assertSame($patch, $patch->apply());
    }

    public function testApplyDoesNotCleanWhenAlreadyEnabled(): void
    {
        $cacheManager = $this->createMock(Manager::class);
        $cacheManager->method('setEnabled')->willReturn([]);
        $cacheManager->expects($this->never())->method('clean');

        (new EnableDirectoryDataCache($cacheManager))->apply();
    }

    public function testHasNoDependenciesOrAliases(): void
    {
        $this->assertSame([], EnableDirectoryDataCache::getDependencies());
        $this->assertSame([], (new EnableDirectoryDataCache($this->createMock(Manager::class)))->getAliases());
    }
}
