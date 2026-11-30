<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Test\Integration\Setup\Patch\Data;

use Magento\Framework\App\Cache\Manager;
use Magento\Framework\App\Cache\StateInterface;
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

    /**
     * @magentoCache directory_data disabled
     */
    public function testApplyEnablesCacheType(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $cacheState = $objectManager->get(StateInterface::class);
        $this->assertFalse($cacheState->isEnabled(DirectoryDataCacheType::TYPE_IDENTIFIER));

        $objectManager->create(EnableDirectoryDataCache::class, [
            'cacheManager' => $objectManager->get(Manager::class),
        ])->apply();

        $this->assertTrue($cacheState->isEnabled(DirectoryDataCacheType::TYPE_IDENTIFIER));
    }
}
