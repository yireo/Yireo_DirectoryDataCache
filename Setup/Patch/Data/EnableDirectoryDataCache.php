<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Setup\Patch\Data;

use Magento\Framework\App\Cache\Manager;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Yireo\DirectoryDataCache\Cache\Type as DirectoryDataCacheType;

class EnableDirectoryDataCache implements DataPatchInterface
{
    public function __construct(
        private Manager $cacheManager
    ) {
    }

    public function apply(): self
    {
        $enabledTypes = $this->cacheManager->setEnabled([DirectoryDataCacheType::TYPE_IDENTIFIER], true);
        if (!empty($enabledTypes)) {
            $this->cacheManager->clean($enabledTypes);
        }

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
