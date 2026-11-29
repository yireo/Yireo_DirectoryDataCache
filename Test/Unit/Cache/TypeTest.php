<?php declare(strict_types=1);

namespace Yireo\DirectoryDataCache\Test\Unit\Cache;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\FrontendInterface;
use PHPUnit\Framework\TestCase;
use Yireo\DirectoryDataCache\Cache\Type;

class TypeTest extends TestCase
{
    public function testConstants(): void
    {
        $this->assertSame('directory_data', Type::TYPE_IDENTIFIER);
        $this->assertSame('DIRECTORY_DATA', Type::CACHE_TAG);
    }

    public function testUsesFrontendOfOwnCacheTypeWithOwnTag(): void
    {
        $frontend = $this->createMock(FrontendInterface::class);
        $frontend->expects($this->once())->method('load')->with('key')->willReturn('data');
        $frontendPool = $this->createMock(FrontendPool::class);
        $frontendPool->expects($this->once())->method('get')->with('directory_data')->willReturn($frontend);

        $type = new Type($frontendPool);

        $this->assertSame('DIRECTORY_DATA', $type->getTag());
        $this->assertSame('data', $type->load('key'));
    }

    public function testSaveAddsCacheTag(): void
    {
        $frontend = $this->createMock(FrontendInterface::class);
        $frontend->expects($this->once())->method('save')
            ->with('data', 'key', ['CONFIG', 'DIRECTORY_DATA'])
            ->willReturn(true);
        $frontendPool = $this->createMock(FrontendPool::class);
        $frontendPool->method('get')->willReturn($frontend);

        $this->assertTrue((new Type($frontendPool))->save('data', 'key', ['CONFIG']));
    }
}
