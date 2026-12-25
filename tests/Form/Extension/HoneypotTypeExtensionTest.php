<?php

declare(strict_types=1);

namespace Tmi\AntiSpam\Tests\Form\Extension;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Tmi\AntiSpam\Form\Extension\HoneypotTypeExtension;
use Tmi\AntiSpam\HoneypotFields;

/**
 * The form side of the package, as an application meets it: the option, the three fields and
 * their names. The names are a wire contract. Templates, the Stimulus controller's
 * `data-antispam-*-field-value` attributes and the controllers that read the signals back all
 * spell them, in every project that uses the package, and none of those places is checked by a
 * compiler.
 */
// Symfony's TypeTestCase builds its event dispatcher as a mock without expectations.
#[AllowMockObjectsWithoutExpectations]
#[CoversClass(HoneypotTypeExtension::class)]
final class HoneypotTypeExtensionTest extends TypeTestCase
{
    private const array SIGNAL_FIELDS = [HoneypotFields::WEBSITE, HoneypotFields::LOADED_AT, HoneypotFields::JS_TOKEN];

    public function testTheFieldNamesAreTheWireContract(): void
    {
        // Read through reflection: the whole set, and a renamed or added constant shows up here.
        self::assertSame(
            ['WEBSITE' => 'website', 'LOADED_AT' => '_loaded_at', 'JS_TOKEN' => '_js_token'],
            new \ReflectionClass(HoneypotFields::class)->getConstants(),
        );
    }

    public function testItExtendsEveryForm(): void
    {
        self::assertSame([FormType::class], [...HoneypotTypeExtension::getExtendedTypes()]);
    }

    public function testAFormThatDoesNotAskGetsNoFields(): void
    {
        $form = $this->factory->createBuilder()->add('name', TextType::class)->getForm();

        foreach (self::SIGNAL_FIELDS as $field) {
            self::assertFalse($form->has($field), $field);
        }
    }

    public function testHoneypotTrueAddsTheThreeSignalFields(): void
    {
        $form = $this->factory->createBuilder(FormType::class, null, ['honeypot' => true])
            ->add('name', TextType::class)
            ->getForm();

        foreach (self::SIGNAL_FIELDS as $field) {
            self::assertTrue($form->has($field), $field);
            $config = $form->get($field)->getConfig();
            self::assertFalse($config->getMapped(), $field.' must never reach the bound object');
            self::assertFalse($config->getRequired(), $field.' must not block a human whose browser left it empty');
        }
    }

    public function testTheFieldsOfAFormDoNotGetTheirOwnSignalFields(): void
    {
        $form = $this->factory->createBuilder(FormType::class, null, ['honeypot' => true])
            ->add('name', TextType::class)
            ->getForm();

        self::assertCount(0, $form->get('name'));
        self::assertCount(0, $form->get(HoneypotFields::WEBSITE));
    }

    public function testTheSignalsCanBeReadBackAndStayOutOfTheData(): void
    {
        $form = $this->factory->createBuilder(FormType::class, null, ['honeypot' => true])
            ->add('name', TextType::class)
            ->getForm();

        $form->submit([
            'name'                    => 'Ada',
            HoneypotFields::WEBSITE   => 'https://spam.example',
            HoneypotFields::LOADED_AT => '1766700000',
            HoneypotFields::JS_TOKEN  => 'contact_v1',
        ]);

        self::assertTrue($form->isSynchronized());
        self::assertSame(['name' => 'Ada'], $form->getData());
        self::assertSame('https://spam.example', $form->get(HoneypotFields::WEBSITE)->getData());
        self::assertSame('1766700000', $form->get(HoneypotFields::LOADED_AT)->getData());
        self::assertSame('contact_v1', $form->get(HoneypotFields::JS_TOKEN)->getData());
    }

    public function testAHumanSubmissionLeavesTheHoneypotEmpty(): void
    {
        $form = $this->factory->createBuilder(FormType::class, null, ['honeypot' => true])->getForm();

        $form->submit([HoneypotFields::LOADED_AT => '1766700000', HoneypotFields::JS_TOKEN => 'contact_v1']);

        // SpamGuard::detect() takes strings: the controller casts, and an untouched honeypot
        // (null from the text field) casts to the '' the detector reads as "left empty".
        self::assertContains($form->get(HoneypotFields::WEBSITE)->getData(), [null, '']);
    }

    public function testTheHoneypotInputIsKeptAwayFromPeople(): void
    {
        $view = $this->factory->createBuilder(FormType::class, null, ['honeypot' => true])->getForm()->createView();

        $attr = $view[HoneypotFields::WEBSITE]->vars['attr'];
        self::assertIsArray($attr);
        self::assertSame('-1', $attr['tabindex'], 'not reachable with the Tab key');
        self::assertSame('true', $attr['aria-hidden'], 'not announced by a screen reader');
        self::assertSame('off', $attr['autocomplete'], 'not filled by the browser, which would make a human look like a bot');
        self::assertFalse($view[HoneypotFields::WEBSITE]->vars['label']);
    }

    public function testTheOptionIsABool(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->factory->createBuilder(FormType::class, null, ['honeypot' => 'yes']);
    }

    #[\Override]
    protected function getTypeExtensions(): array
    {
        return [new HoneypotTypeExtension()];
    }
}
