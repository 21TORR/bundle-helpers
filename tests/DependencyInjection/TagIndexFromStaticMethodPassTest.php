<?php declare(strict_types=1);

namespace Tests\Torr\BundleHelpers\DependencyInjection;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Tests\Torr\BundleHelpers\Fixtures\TagIndex\AbstractKeyedService;
use Tests\Torr\BundleHelpers\Fixtures\TagIndex\KeyedInterface;
use Tests\Torr\BundleHelpers\Fixtures\TagIndex\MatchingAttributeService;
use Tests\Torr\BundleHelpers\Fixtures\TagIndex\MismatchingAttributeService;
use Tests\Torr\BundleHelpers\Fixtures\TagIndex\OverridingService;
use Tests\Torr\BundleHelpers\Fixtures\TagIndex\PlainService;
use Torr\BundleHelpers\DependencyInjection\TagIndexFromStaticMethodPass;

/**
 * @internal
 */
final class TagIndexFromStaticMethodPassTest extends TestCase
{
	private const string TAG = "test.tag";

	/**
	 *
	 */
	public function testSetsAttributeFromMethod () : void
	{
		$container = $this->process(new Definition(PlainService::class)->addTag(self::TAG));

		self::assertSame([["key" => "service_key"]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testCallsMethodOnConcreteClass () : void
	{
		$container = $this->process(new Definition(OverridingService::class)->addTag(self::TAG));

		self::assertSame([["key" => "overridden"]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testSupportsInterfaceAsType () : void
	{
		$container = $this->process(
			new Definition(PlainService::class)->addTag(self::TAG),
			type: KeyedInterface::class,
		);

		self::assertSame([["key" => "service_key"]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testSetsAttributeOnAllTags () : void
	{
		$container = $this->process(
			new Definition(PlainService::class)
				->addTag(self::TAG, ["priority" => 1])
				->addTag(self::TAG, ["priority" => 2]),
		);

		self::assertSame(
			[
				["priority" => 1, "key" => "service_key"],
				["priority" => 2, "key" => "service_key"],
			],
			$container->getDefinition("service")->getTag(self::TAG),
		);
	}

	/**
	 *
	 */
	public function testKeepsMatchingExplicitAttribute () : void
	{
		$container = $this->process(
			new Definition(PlainService::class)->addTag(self::TAG, ["key" => "service_key", "priority" => 5]),
		);

		self::assertSame([["key" => "service_key", "priority" => 5]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testResolvesParametersInExplicitAttribute () : void
	{
		$container = $this->process(
			new Definition(PlainService::class)->addTag(self::TAG, ["key" => "%service.key%"]),
			parameters: ["service.key" => "service_key"],
		);

		self::assertSame([["key" => "service_key"]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testThrowsOnMismatchingExplicitAttribute () : void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage("explicit 'key' tag attribute 'other'");

		$this->process(new Definition(PlainService::class)->addTag(self::TAG, ["key" => "other"]));
	}

	/**
	 *
	 */
	public function testAcceptsMatchingAsTaggedItem () : void
	{
		$container = $this->process(
			new Definition(MatchingAttributeService::class)
				->setAutoconfigured(true)
				->addTag(self::TAG),
		);

		self::assertSame([["key" => "service_key"]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testThrowsOnMismatchingAsTaggedItem () : void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage("#[AsTaggedItem(index: 'other')]");

		$this->process(
			new Definition(MismatchingAttributeService::class)
				->setAutoconfigured(true)
				->addTag(self::TAG),
		);
	}

	/**
	 *
	 */
	public function testIgnoresAsTaggedItemIfNotAutoconfigured () : void
	{
		$container = $this->process(new Definition(MismatchingAttributeService::class)->addTag(self::TAG));

		self::assertSame([["key" => "service_key"]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testIgnoresAsTaggedItemIfAttributesAreIgnored () : void
	{
		$container = $this->process(
			new Definition(MismatchingAttributeService::class)
				->setAutoconfigured(true)
				->addTag("container.ignore_attributes")
				->addTag(self::TAG),
		);

		self::assertSame([["key" => "service_key"]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testSkipsAbstractDefinitions () : void
	{
		$container = $this->process(
			new Definition(AbstractKeyedService::class)
				->setAbstract(true)
				->addTag(self::TAG),
		);

		self::assertSame([[]], $container->getDefinition("service")->getTag(self::TAG));
	}

	/**
	 *
	 */
	public function testThrowsOnInvalidType () : void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage("must be a concrete class extending / implementing");

		$this->process(new Definition(\stdClass::class)->addTag(self::TAG));
	}

	/**
	 *
	 */
	public function testThrowsOnAbstractClass () : void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage("must be a concrete class extending / implementing");

		$this->process(new Definition(AbstractKeyedService::class)->addTag(self::TAG));
	}

	/**
	 *
	 */
	public function testThrowsOnUnknownClass () : void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage("must be a concrete class extending / implementing");

		$this->process(new Definition("Tests\\Torr\\BundleHelpers\\Fixtures\\TagIndex\\Missing")->addTag(self::TAG));
	}

	/**
	 *
	 */
	public function testThrowsOnUnknownType () : void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage("Unknown type");

		// @phpstan-ignore argument.type (intentionally invalid)
		$this->process(new Definition(PlainService::class), type: "Tests\\Torr\\BundleHelpers\\Fixtures\\TagIndex\\Missing");
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function provideThrowsOnInvalidMethod () : iterable
	{
		yield "missing" => ["getMissingKey"];
		yield "non-static" => ["getInstanceKey"];
		yield "protected" => ["getProtectedKey"];
	}

	/**
	 *
	 */
	#[DataProvider("provideThrowsOnInvalidMethod")]
	public function testThrowsOnInvalidMethod (string $method) : void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage("must exist and be public and static");

		$this->process(new Definition(PlainService::class), method: $method);
	}

	/**
	 *
	 */
	public function testThrowsOnInvalidReturnValue () : void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage("must return a string or int, but returned 'array'");

		$this->process(new Definition(PlainService::class)->addTag(self::TAG), method: "getInvalidKey");
	}

	/**
	 * @param class-string         $type
	 * @param array<string, mixed> $parameters
	 */
	private function process (
		Definition $definition,
		string $type = AbstractKeyedService::class,
		string $method = "getKey",
		array $parameters = [],
	) : ContainerBuilder
	{
		$container = new ContainerBuilder();
		$container->setDefinition("service", $definition);

		foreach ($parameters as $name => $value)
		{
			$container->setParameter($name, $value);
		}

		new TagIndexFromStaticMethodPass(self::TAG, "key", $type, $method)->process($container);

		return $container;
	}
}
