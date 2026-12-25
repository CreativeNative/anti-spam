<?php

declare(strict_types=1);

namespace Tmi\AntiSpam\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Kernel;
use Tmi\AntiSpam\HoneypotFields;
use Tmi\AntiSpam\Service\SpamGuard;
use Tmi\AntiSpam\TmiAntiSpamBundle;

/**
 * The bundle in an application: registered in a kernel next to FrameworkBundle and nothing
 * else, the way `config/bundles.php` does it in the projects. The unit tests build the
 * extension by hand; only a booted container shows that `config/services.php` is found, that
 * the extension reaches the form factory and that the detector can be injected.
 */
#[CoversClass(TmiAntiSpamBundle::class)]
final class BundleWiringTest extends TestCase
{
    private AntiSpamTestKernel $kernel;

    #[\Override]
    protected function setUp(): void
    {
        $this->kernel = new AntiSpamTestKernel('test', true);
        $this->kernel->boot();
    }

    #[\Override]
    protected function tearDown(): void
    {
        $dir = $this->kernel->getProjectDir();
        $this->kernel->shutdown();
        new Filesystem()->remove($dir);
    }

    public function testTheFormFactoryOfTheApplicationAddsTheSignalFields(): void
    {
        $factory = $this->probe()->formFactory;

        $form = $factory->create(FormType::class, null, ['honeypot' => true]);

        self::assertTrue($form->has(HoneypotFields::WEBSITE));
        self::assertTrue($form->has(HoneypotFields::LOADED_AT));
        self::assertTrue($form->has(HoneypotFields::JS_TOKEN));
        self::assertFalse($factory->create()->has(HoneypotFields::WEBSITE), 'opt-in: a form that does not ask stays as it is');
    }

    public function testTheDetectorIsInjectedByItsClassName(): void
    {
        // The way every controller in the projects gets it: autowired by type.
        self::assertNull($this->probe()->spamGuard->detect('', (string) (time() - 10), 'token', 'token'));
    }

    private function probe(): WiringProbe
    {
        $probe = $this->kernel->getContainer()->get(WiringProbe::class);
        self::assertInstanceOf(WiringProbe::class, $probe);

        return $probe;
    }
}

/**
 * Stands in for a controller of the application: it asks for the form factory and the detector
 * by type. The container compiles only if both can be autowired.
 *
 * @internal
 */
final readonly class WiringProbe
{
    public function __construct(
        public FormFactoryInterface $formFactory,
        public SpamGuard $spamGuard,
    ) {
    }
}

/**
 * @internal
 */
final class AntiSpamTestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @return iterable<int, FrameworkBundle|TmiAntiSpamBundle>
     */
    #[\Override]
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TmiAntiSpamBundle();
    }

    /**
     * A directory of its own, outside the package: in debug mode Symfony 8 writes
     * `config/reference.php` into the project directory, and the package is not an application.
     */
    #[\Override]
    public function getProjectDir(): string
    {
        return sys_get_temp_dir().'/tmi-anti-spam-test/'.spl_object_id($this);
    }

    #[\Override]
    public function getCacheDir(): string
    {
        return $this->getProjectDir().'/var/cache';
    }

    #[\Override]
    public function getLogDir(): string
    {
        return $this->getProjectDir().'/var/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret'                => 'test',
            'test'                  => true,
            'form'                  => ['enabled' => true],
            'http_method_override'  => false,
            'handle_all_throwables' => true,
            'php_errors'            => ['log' => true],
        ]);

        $container->services()
            ->set(WiringProbe::class)
            ->autowire()
            ->public();
    }
}
