<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Test\Integration;

use Magento\Checkout\CustomerData\DirectoryData;
use Magento\Config\Model\ResourceModel\Config\Data as ConfigDataResource;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Directory\Model\ResourceModel\Country\Collection as CountryCollection;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Cache\Type\Config as ConfigCacheType;
use Magento\Framework\App\Config\Value as ConfigValue;
use Magento\Framework\App\Cache\Type\Translate as TranslateCacheType;
use Magento\Framework\Interception\PluginListInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\DirectoryDataCache\Cache\Type as DirectoryDataCacheType;
use Yireo\DirectoryDataCache\Plugin\CacheDirectoryDataOutput;

/**
 * @magentoAppArea frontend
 */
class CacheDirectoryDataOutputTest extends TestCase
{
    protected function setUp(): void
    {
        $this->getCacheType()->clean();
    }

    protected function tearDown(): void
    {
        $this->getCacheType()->clean();
    }

    public function testPluginIsRegistered(): void
    {
        $pluginList = Bootstrap::getObjectManager()->get(PluginListInterface::class);
        $pluginList->getNext(DirectoryData::class, 'getSectionData');
        $plugin = $pluginList->getPlugin(DirectoryData::class, 'Yireo_DirectoryDataCache::saveCache');

        $this->assertInstanceOf(CacheDirectoryDataOutput::class, $plugin);
    }

    /**
     * @magentoCache directory_data enabled
     */
    public function testSectionDataIsCachedPerStoreAndLocale(): void
    {
        $data = $this->getSectionData();
        $this->assertNotEmpty($data);

        $cached = $this->getCacheType()->load($this->getExpectedCacheKey());
        $this->assertIsString($cached);
        $this->assertSame($data, $this->getSerializer()->unserialize($cached));
        $this->assertFalse($this->getCacheType()->load(CacheDirectoryDataOutput::CACHE_KEY));
    }

    /**
     * @magentoCache directory_data enabled
     */
    public function testDifferentLocaleUsesDifferentCacheEntry(): void
    {
        $this->getSectionData();
        $defaultKey = $this->getExpectedCacheKey();

        $localeResolver = Bootstrap::getObjectManager()->get(ResolverInterface::class);
        $originalLocale = $localeResolver->getLocale();
        $localeResolver->setLocale('nl_NL');

        try {
            $this->getSectionData();
            $otherKey = $this->getExpectedCacheKey();
        } finally {
            $localeResolver->setLocale($originalLocale);
        }

        $this->assertNotSame($defaultKey, $otherKey);
        $this->assertIsString($this->getCacheType()->load($defaultKey));
        $this->assertIsString($this->getCacheType()->load($otherKey));
    }

    /**
     * @magentoCache directory_data enabled
     * @dataProvider getCleaningCacheTypes
     */
    public function testCacheEntryIsRemovedWhenCleaningCacheType(string $cacheTypeClass): void
    {
        $this->getSectionData();
        $this->assertIsString($this->getCacheType()->load($this->getExpectedCacheKey()));

        Bootstrap::getObjectManager()->get($cacheTypeClass)->clean();

        $this->assertFalse($this->getCacheType()->load($this->getExpectedCacheKey()));
    }

    public static function getCleaningCacheTypes(): array
    {
        return [
            [ConfigCacheType::class],
            [TranslateCacheType::class],
        ];
    }

    /**
     * @magentoCache directory_data enabled
     */
    public function testCorruptCacheEntryFallsBackToOriginalData(): void
    {
        $cacheKey = $this->getExpectedCacheKey();
        $this->getCacheType()->save('{corrupt', $cacheKey);

        $data = $this->getSectionData();
        $this->assertNotEmpty($data);

        $cached = $this->getCacheType()->load($cacheKey);
        $this->assertIsString($cached);
        $this->assertSame($data, $this->getSerializer()->unserialize($cached));
    }

    /**
     * @magentoCache directory_data disabled
     */
    public function testNothingIsCachedWhenCacheTypeIsDisabled(): void
    {
        $this->assertNotEmpty($this->getSectionData());
        $this->assertFalse($this->getCacheType()->load($this->getExpectedCacheKey()));
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testPluginIsNotRegisteredInAdminhtml(): void
    {
        $pluginList = Bootstrap::getObjectManager()->get(PluginListInterface::class);
        $plugins = (string)json_encode($pluginList->getNext(DirectoryData::class, 'getSectionData'));

        $this->assertStringNotContainsString('Yireo_DirectoryDataCache::saveCache', $plugins);
    }

    /**
     * @magentoCache directory_data enabled
     */
    public function testCachedDataIsReturnedInsteadOfOriginalData(): void
    {
        $cachedData = ['XX' => ['name' => 'Cached Country']];
        $this->getCacheType()->save(
            (string)$this->getSerializer()->serialize($cachedData),
            $this->getExpectedCacheKey()
        );

        $this->assertSame($cachedData, $this->getSectionData());
    }

    /**
     * @magentoCache directory_data enabled
     * @magentoDataFixture Magento/Store/_files/second_store.php
     */
    public function testDifferentStoreUsesDifferentCacheEntry(): void
    {
        $this->getSectionData();
        $defaultKey = $this->getExpectedCacheKey();

        $storeManager = Bootstrap::getObjectManager()->get(StoreManagerInterface::class);
        $originalStore = $storeManager->getStore();
        $storeManager->setCurrentStore('fixture_second_store');

        try {
            $this->getSectionData();
            $otherKey = $this->getExpectedCacheKey();
        } finally {
            $storeManager->setCurrentStore($originalStore);
        }

        $this->assertNotSame($defaultKey, $otherKey);
        $this->assertIsString($this->getCacheType()->load($defaultKey));
        $this->assertIsString($this->getCacheType()->load($otherKey));
    }

    /**
     * @magentoCache directory_data enabled
     */
    public function testCacheEntryIsRemovedWhenCleaningOwnCacheType(): void
    {
        $this->getSectionData();
        $cacheTypeList = Bootstrap::getObjectManager()->get(TypeListInterface::class);

        $cacheTypeList->cleanType('layout');
        $this->assertIsString($this->getCacheType()->load($this->getExpectedCacheKey()));

        $cacheTypeList->cleanType(DirectoryDataCacheType::TYPE_IDENTIFIER);
        $this->assertFalse($this->getCacheType()->load($this->getExpectedCacheKey()));
    }

    /**
     * @magentoCache directory_data enabled
     * @magentoConfigFixture current_store general/country/allow NL,BE
     */
    public function testOnlyAllowedCountriesAreCached(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $directoryHelper = $objectManager->create(DirectoryHelper::class, [
            'countryCollection' => $objectManager->create(CountryCollection::class),
        ]);
        $data = $objectManager->create(DirectoryData::class, ['directoryHelper' => $directoryHelper])->getSectionData();
        $this->assertSame(['BE', 'NL'], $this->getSortedKeys($data));

        $cached = $this->getSerializer()->unserialize((string)$this->getCacheType()->load($this->getExpectedCacheKey()));
        $this->assertSame(['BE', 'NL'], $this->getSortedKeys($cached));
    }

    /**
     * Saving configuration only invalidates the config cache, so the cache entry stays until that cache is refreshed
     *
     * @magentoDbIsolation enabled
     * @magentoCache directory_data enabled
     */
    public function testConfigSaveOnlyInvalidatesDirectoryData(): void
    {
        $this->getSectionData();
        $cacheKey = $this->getExpectedCacheKey();
        $objectManager = Bootstrap::getObjectManager();
        $cacheTypeList = $objectManager->get(TypeListInterface::class);

        try {
            $configValue = $objectManager->create(ConfigValue::class);
            $configValue->setPath('general/country/allow')->setValue('NL,BE')->setScope('default')->setScopeId(0);
            $objectManager->get(ConfigDataResource::class)->save($configValue);

            $this->assertArrayHasKey(ConfigCacheType::TYPE_IDENTIFIER, $cacheTypeList->getInvalidated());
            $this->assertIsString($this->getCacheType()->load($cacheKey));
        } finally {
            $cacheTypeList->cleanType(ConfigCacheType::TYPE_IDENTIFIER);
        }

        $this->assertFalse($this->getCacheType()->load($cacheKey));
    }

    private function getSortedKeys(array $data): array
    {
        $keys = array_keys($data);
        sort($keys);

        return $keys;
    }

    private function getSectionData(): array
    {
        return Bootstrap::getObjectManager()->create(DirectoryData::class)->getSectionData();
    }

    private function getExpectedCacheKey(): string
    {
        $objectManager = Bootstrap::getObjectManager();
        $storeId = (int)$objectManager->get(StoreManagerInterface::class)->getStore()->getId();
        $locale = $objectManager->get(ResolverInterface::class)->getLocale();

        return CacheDirectoryDataOutput::CACHE_KEY . '_' . $storeId . '_' . $locale;
    }

    private function getCacheType(): DirectoryDataCacheType
    {
        return Bootstrap::getObjectManager()->get(DirectoryDataCacheType::class);
    }

    private function getSerializer(): SerializerInterface
    {
        return Bootstrap::getObjectManager()->get(SerializerInterface::class);
    }
}
