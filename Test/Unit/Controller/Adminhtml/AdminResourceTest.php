<?php

namespace Yotpo\Core\Test\Unit\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yotpo\Core\Controller\Adminhtml\Index\DownloadLogs;
use Yotpo\Core\Controller\Adminhtml\ResetOrdersSync\Index as ResetOrdersSync;

class AdminResourceTest extends TestCase
{
    /**
     * @return array
     */
    public static function controllerProvider()
    {
        return [
            'download logs' => [DownloadLogs::class, 'Yotpo_Core::config_sync_reviews'],
            'reset orders sync' => [ResetOrdersSync::class, 'Yotpo_Core::config_sync_reviews'],
        ];
    }

    /**
     * @dataProvider controllerProvider
     * @param string $class
     * @param string $resource
     */
    public function testControllerAsksForItsOwnPermission($class, $resource)
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->expects($this->once())->method('isAllowed')->with($resource)->willReturn(false);
        $context = $this->createMock(Context::class);
        $context->method('getAuthorization')->willReturn($authorization);
        $controller = (new ObjectManager($this))->getObject($class, ['context' => $context]);

        $isAllowed = new \ReflectionMethod($controller, '_isAllowed');
        $isAllowed->setAccessible(true);
        $this->assertFalse($isAllowed->invoke($controller));
    }

    public function testEveryAdminControllerDeclaresAPermission()
    {
        $root = dirname(__DIR__, 4) . '/Controller/Adminhtml';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        $checked = 0;
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($root) + 1, -4);
            $class = 'Yotpo\\Core\\Controller\\Adminhtml\\' . str_replace('/', '\\', $relative);
            $reflection = new \ReflectionClass($class);
            if ($reflection->isAbstract() || !$reflection->isSubclassOf(Action::class)) {
                continue;
            }
            $this->assertNotSame('Magento_Backend::admin', $class::ADMIN_RESOURCE, $class);
            $checked++;
        }
        $this->assertGreaterThan(0, $checked);
    }
}
