<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Test\Unit\Plugin;

use InvalidArgumentException;
use Magento\Checkout\CustomerData\DirectoryData;
use Magento\Framework\App\Cache\StateInterface;
use Magento\Framework\App\Cache\Type\Config as ConfigCacheType;
use Magento\Framework\App\Cache\Type\Translate as TranslateCacheType;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\DirectoryDataCache\Cache\Type as DirectoryDataCacheType;
use Yireo\DirectoryDataCache\Plugin\CacheDirectoryDataOutput;

class CacheDirectoryDataOutputTest extends TestCase
{
    private const SECTION_DATA = ['NL' => ['name' => 'Netherlands']];

    private DirectoryDataCacheType&MockObject $cacheType;
    private StateInterface&MockObject $cacheState;
    private int $proceedCalls = 0;

    protected function setUp(): void
    {
        $this->cacheType = $this->createMock(DirectoryDataCacheType::class);
        $this->cacheState = $this->createMock(StateInterface::class);
        $this->proceedCalls = 0;
    }

    public function testProceedsWithoutCacheWhenCacheTypeIsDisabled(): void
    {
        $this->cacheState->method('isEnabled')->with(DirectoryDataCacheType::TYPE_IDENTIFIER)->willReturn(false);
        $this->cacheType->expects($this->never())->method('load');
        $this->cacheType->expects($this->never())->method('save');

        $this->assertSame(self::SECTION_DATA, $this->execute());
        $this->assertSame(1, $this->proceedCalls);
    }

    public function testReturnsCachedDataWithoutProceeding(): void
    {
        $this->enableCache();
        $cachedData = ['BE' => ['name' => 'Belgium']];
        $this->cacheType->method('load')->with('directory_data_1_en_US')->willReturn(json_encode($cachedData));
        $this->cacheType->expects($this->never())->method('save');

        $this->assertSame($cachedData, $this->execute());
        $this->assertSame(0, $this->proceedCalls);
    }

    public function testSavesDataWithConfigAndTranslateTagsOnCacheMiss(): void
    {
        $this->enableCache();
        $this->cacheType->method('load')->willReturn(false);
        $this->cacheType->expects($this->once())->method('save')->with(
            json_encode(self::SECTION_DATA),
            'directory_data_1_en_US',
            [ConfigCacheType::CACHE_TAG, TranslateCacheType::CACHE_TAG]
        );

        $this->assertSame(self::SECTION_DATA, $this->execute());
        $this->assertSame(1, $this->proceedCalls);
    }

    /**
     * @dataProvider provideCacheKeys
     */
    #[DataProvider('provideCacheKeys')]
    public function testCacheKeyContainsStoreAndLocale(int $storeId, string $locale, string $expectedKey): void
    {
        $this->enableCache();
        $this->cacheType->expects($this->once())->method('load')->with($expectedKey)->willReturn(false);
        $this->cacheType->expects($this->once())->method('save')->with($this->anything(), $expectedKey);

        $this->execute($storeId, $locale);
    }

    public static function provideCacheKeys(): array
    {
        return [
            'default store' => [1, 'en_US', 'directory_data_1_en_US'],
            'other store' => [2, 'en_US', 'directory_data_2_en_US'],
            'other locale' => [1, 'nl_NL', 'directory_data_1_nl_NL'],
            'admin store' => [0, 'de_DE', 'directory_data_0_de_DE'],
        ];
    }

    public function testCorruptCacheEntryIsRemovedAndRebuilt(): void
    {
        $this->enableCache();
        $this->cacheType->method('load')->willReturn('{corrupt');
        $this->cacheType->expects($this->once())->method('remove')->with('directory_data_1_en_US');
        $this->cacheType->expects($this->once())->method('save')
            ->with(json_encode(self::SECTION_DATA), 'directory_data_1_en_US');

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->method('unserialize')->willThrowException(new InvalidArgumentException('Corrupt'));
        $serializer->method('serialize')->willReturnCallback(fn ($data) => json_encode($data));

        $this->assertSame(self::SECTION_DATA, $this->execute(1, 'en_US', $serializer));
        $this->assertSame(1, $this->proceedCalls);
    }

    /**
     * @dataProvider provideUnusableCacheValues
     */
    #[DataProvider('provideUnusableCacheValues')]
    public function testUnusableCacheValueFallsBackToOriginalData(string $cachedValue): void
    {
        $this->enableCache();
        $this->cacheType->method('load')->willReturn($cachedValue);
        $this->cacheType->expects($this->never())->method('remove');
        $this->cacheType->expects($this->once())->method('save');

        $this->assertSame(self::SECTION_DATA, $this->execute());
        $this->assertSame(1, $this->proceedCalls);
    }

    public static function provideUnusableCacheValues(): array
    {
        return [
            'empty array' => ['[]'],
            'boolean' => ['true'],
            'string' => ['"foobar"'],
            'number' => ['42'],
        ];
    }

    private function enableCache(): void
    {
        $this->cacheState->method('isEnabled')->with(DirectoryDataCacheType::TYPE_IDENTIFIER)->willReturn(true);
    }

    private function execute(
        int $storeId = 1,
        string $locale = 'en_US',
        ?SerializerInterface $serializer = null
    ): array {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn($storeId);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $localeResolver = $this->createMock(ResolverInterface::class);
        $localeResolver->method('getLocale')->willReturn($locale);

        $plugin = new CacheDirectoryDataOutput(
            $this->cacheType,
            $serializer ?? new Json(),
            $this->cacheState,
            $storeManager,
            $localeResolver
        );

        return $plugin->aroundGetSectionData(
            $this->createMock(DirectoryData::class),
            function (): array {
                $this->proceedCalls++;
                return self::SECTION_DATA;
            }
        );
    }
}
