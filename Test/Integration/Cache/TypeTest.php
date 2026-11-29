<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Test\Integration\Cache;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\DirectoryDataCache\Cache\Type;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;

class TypeTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;

    public function testModuleIsEnabled(): void
    {
        $this->assertModuleIsRegistered('Yireo_DirectoryDataCache');
        $this->assertModuleIsEnabled('Yireo_DirectoryDataCache');
    }

    public function testCacheTypeIsListed(): void
    {
        $types = Bootstrap::getObjectManager()->get(TypeListInterface::class)->getTypes();

        $this->assertArrayHasKey(Type::TYPE_IDENTIFIER, $types);
        $this->assertSame('Directory Data', (string)$types[Type::TYPE_IDENTIFIER]->getData('cache_type'));
        $this->assertSame(Type::CACHE_TAG, $types[Type::TYPE_IDENTIFIER]->getData('tags'));
    }

    /**
     * @magentoCache directory_data enabled
     */
    public function testCacheTypeCanBeUsed(): void
    {
        $type = Bootstrap::getObjectManager()->get(Type::class);
        $type->save('foobar', 'yireo_directory_data_cache_test');

        try {
            $this->assertSame('foobar', $type->load('yireo_directory_data_cache_test'));
        } finally {
            $type->remove('yireo_directory_data_cache_test');
        }
    }
}
