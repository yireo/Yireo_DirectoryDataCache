<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Test\Integration\Controller;

use Magento\Framework\Locale\ResolverInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Yireo\DirectoryDataCache\Cache\Type as DirectoryDataCacheType;
use Yireo\DirectoryDataCache\Plugin\CacheDirectoryDataOutput;

/**
 * @magentoAppArea frontend
 */
class SectionLoadTest extends AbstractController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->getCacheType()->clean();
    }

    protected function tearDown(): void
    {
        $this->getCacheType()->clean();
        parent::tearDown();
    }

    /**
     * @magentoCache directory_data enabled
     */
    public function testSectionLoadReturnsAndCachesDirectoryData(): void
    {
        $this->dispatch('customer/section/load/?sections=directory-data&force_new_section_timestamp=true');

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $data = json_decode((string)$this->getResponse()->getBody(), true);
        $this->assertIsArray($data);
        $this->assertArrayHasKey('directory-data', $data);
        $this->assertSame('United States', $data['directory-data']['US']['name'] ?? null);
        $this->assertNotEmpty($data['directory-data']['US']['regions'] ?? []);

        $this->assertIsString($this->getCacheType()->load($this->getExpectedCacheKey()));
    }

    private function getExpectedCacheKey(): string
    {
        $storeId = (int)$this->_objectManager->get(StoreManagerInterface::class)->getStore()->getId();
        $locale = $this->_objectManager->get(ResolverInterface::class)->getLocale();

        return CacheDirectoryDataOutput::CACHE_KEY . '_' . $storeId . '_' . $locale;
    }

    private function getCacheType(): DirectoryDataCacheType
    {
        return $this->_objectManager->get(DirectoryDataCacheType::class);
    }
}
