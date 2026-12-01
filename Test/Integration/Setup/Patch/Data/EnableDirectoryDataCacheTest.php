<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Test\Integration\Setup\Patch\Data;

use Magento\Framework\App\Cache\Manager;
use Magento\Framework\App\Cache\State;
use Magento\Framework\App\DeploymentConfig\Writer;
use Magento\Framework\Setup\Patch\PatchHistory;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\DirectoryDataCache\Cache\Type as DirectoryDataCacheType;
use Yireo\DirectoryDataCache\Setup\Patch\Data\EnableDirectoryDataCache;

class EnableDirectoryDataCacheTest extends TestCase
{
    public function testPatchIsApplied(): void
    {
        $patchHistory = Bootstrap::getObjectManager()->get(PatchHistory::class);

        $this->assertTrue($patchHistory->isApplied(EnableDirectoryDataCache::class));
    }

    public function testApplyEnablesCacheType(): void
    {
        $objectManager = Bootstrap::getObjectManager();

        $writer = $this->createMock(Writer::class);
        $writer->expects($this->once())->method('saveConfig')
            ->with($this->callback(function (array $data): bool {
                return ($data['app_env']['cache_types'][DirectoryDataCacheType::TYPE_IDENTIFIER] ?? null) === 1;
            }));

        $cacheState = $objectManager->create(State::class, ['writer' => $writer]);
        $cacheState->setEnabled(DirectoryDataCacheType::TYPE_IDENTIFIER, false);
        $this->assertFalse($cacheState->isEnabled(DirectoryDataCacheType::TYPE_IDENTIFIER));

        $cacheManager = $objectManager->create(Manager::class, ['cacheState' => $cacheState]);
        $objectManager->create(EnableDirectoryDataCache::class, ['cacheManager' => $cacheManager])->apply();

        $this->assertTrue($cacheState->isEnabled(DirectoryDataCacheType::TYPE_IDENTIFIER));
    }
}
