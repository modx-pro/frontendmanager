<?php
namespace ModxPro\FrontendManager\Tests\Unit;

use frontendManager;
use ModxPro\FrontendManager\Tests\Support\ModxStub;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class OrdersTest extends TestCase
{
    /** @var ModxStub */
    private $modx;
    /** @var frontendManager */
    private $fm;

    protected function setUp(): void
    {
        foreach (['minishop2', 'minishop3'] as $namespace) {
            if (!is_dir(MODX_CORE_PATH . 'components/' . $namespace)) {
                mkdir(MODX_CORE_PATH . 'components/' . $namespace, 0777, true);
            }
        }

        $this->modx = new ModxStub();
        $this->modx->options['manager_url'] = '/manager/';
        $this->modx->resource = new class {
            public function get($key)
            {
                return 5;
            }
        };
        $this->modx->context = (object)['key' => 'web'];

        $this->fm = (new ReflectionClass(frontendManager::class))->newInstanceWithoutConstructor();
        $this->fm->modx = $this->modx;
    }

    /**
     * @param string $method
     * @param array $args
     * @return mixed
     */
    private function invoke($method, array $args = [])
    {
        $reflection = new ReflectionMethod(frontendManager::class, $method);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs($this->fm, $args);
    }

    public function testOrdersUrlUsesMiniShop3OnModx3()
    {
        $this->modx->version = ['full_version' => '3.2.4-pl'];
        $this->modx->namespaces = ['minishop2' => true, 'minishop3' => true];

        $this->assertSame('/manager/?a=mgr/orders&namespace=minishop3', $this->invoke('getOrdersUrl'));
    }

    public function testOrdersUrlIgnoresMiniShop2OnModx3()
    {
        $this->modx->version = ['full_version' => '3.2.4-pl'];
        $this->modx->namespaces = ['minishop2' => true];

        $this->assertSame('', $this->invoke('getOrdersUrl'));
    }

    public function testOrdersUrlUsesMiniShop2OnModx2()
    {
        $this->modx->version = ['full_version' => '2.8.8-pl'];
        $this->modx->namespaces = ['minishop2' => true];

        $this->assertSame('/manager/?a=mgr/orders&namespace=minishop2', $this->invoke('getOrdersUrl'));
    }

    public function testOrdersUrlIsEmptyWithoutAShop()
    {
        $this->modx->namespaces = [];

        $this->assertSame('', $this->invoke('getOrdersUrl'));
    }

    public function testOrdersUrlSettingWins()
    {
        $this->modx->options['frontendmanager_orders_url'] = 'https://example.com/orders';

        $this->assertSame('https://example.com/orders', $this->invoke('getOrdersUrl'));
    }

    public function testPanelItemsIncludeOrdersAndCache()
    {
        $this->modx->namespaces = ['minishop3' => true];
        $this->modx->permissions = ['empty_cache'];

        $items = $this->invoke('getPanelItems', ['/manager/?a=mgr/orders&namespace=minishop3']);

        $this->assertCount(7, $items);
        $this->assertSame('cache', $items[6]['action']);
        $this->assertSame('ms2', $items[2]['icon']);
        $this->assertSame('/manager/?a=resource/update&id=5', $items[0]['url']);
    }

    public function testPanelItemsHideCacheWithoutPermission()
    {
        $items = $this->invoke('getPanelItems', ['']);

        $this->assertCount(5, $items);
        $this->assertSame([], array_filter($items, function ($item) {
            return $item['action'] === 'cache';
        }));
    }
}
