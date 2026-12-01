<?php declare(strict_types=1);

namespace Torr\BundleHelpers\DependencyInjection;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

/**
 * Sets the index tag attribute on all services with the given tag, using the return value of a public static method.
 *
 * Replacement for the deprecated `defaultIndexMethod` of tagged locators / iterators.
 * All tagged services must extend / implement the given type. An index that is set explicitly
 * (as tag attribute or via `#[AsTaggedItem]`) must match the value returned by the method.
 */
final readonly class TagIndexFromStaticMethodPass implements CompilerPassInterface
{
	/**
	 * @param string       $tag       The tag of the services to update
	 * @param string       $attribute The tag attribute to set (the `indexAttribute` of the locator)
	 * @param class-string $type      The type all tagged services must extend / implement
	 * @param string       $method    The public static method on `$type` that returns the index
	 */
	public function __construct (
		private string $tag,
		private string $attribute,
		private string $type,
		private string $method,
	) {}

	/**
	 * @inheritDoc
	 */
	#[\Override]
	public function process (ContainerBuilder $container) : void
	{
		$this->ensureValidMethod();

		foreach ($container->findTaggedServiceIds($this->tag) as $serviceId => $tags)
		{
			$definition = $container->getDefinition($serviceId);

			if ($definition->isAbstract())
			{
				continue;
			}

			$class = $container->getParameterBag()->resolveValue($definition->getClass() ?? $serviceId);
			$reflection = \is_string($class) ? $container->getReflectionClass($class, false) : null;

			if (null === $reflection || $reflection->isAbstract() || !is_a($reflection->getName(), $this->type, true))
			{
				throw new InvalidArgumentException(\sprintf(
					"The service '%s' (tag '%s') must be a concrete class extending / implementing '%s'.",
					$serviceId,
					$this->tag,
					$this->type,
				));
			}

			// the method was already validated in `ensureValidMethod()`
			$method = [$reflection->getName(), $this->method];
			\assert(\is_callable($method));
			$value = $method();

			if (!\is_string($value) && !\is_int($value))
			{
				throw new InvalidArgumentException(\sprintf(
					"%s::%s() must return a string or int, but returned '%s'.",
					$reflection->getName(),
					$this->method,
					get_debug_type($value),
				));
			}

			$this->ensureNoMismatchingAsTaggedItem($definition, $reflection, $value);

			$definition->clearTag($this->tag);

			foreach ($tags as $attributes)
			{
				$explicit = $container->getParameterBag()->resolveValue($attributes[$this->attribute] ?? null);

				if (null !== $explicit && $explicit !== $value)
				{
					throw new InvalidArgumentException(\sprintf(
						"The service '%s' (tag '%s') has an explicit '%s' tag attribute '%s', which doesn't match the value '%s' returned by %s::%s().",
						$serviceId,
						$this->tag,
						$this->attribute,
						\is_scalar($explicit) ? $explicit : get_debug_type($explicit),
						$value,
						$reflection->getName(),
						$this->method,
					));
				}

				$attributes[$this->attribute] = $value;
				$definition->addTag($this->tag, $attributes);
			}
		}
	}

	/**
	 * Ensures that the configured method exists and is public + static
	 */
	private function ensureValidMethod () : void
	{
		if (!class_exists($this->type) && !interface_exists($this->type))
		{
			throw new InvalidArgumentException(\sprintf("Unknown type '%s'.", $this->type));
		}

		$method = method_exists($this->type, $this->method)
			? new \ReflectionMethod($this->type, $this->method)
			: null;

		if (null === $method || !$method->isPublic() || !$method->isStatic())
		{
			throw new InvalidArgumentException(\sprintf(
				"%s::%s() must exist and be public and static.",
				$this->type,
				$this->method,
			));
		}
	}

	/**
	 * Ensures that `#[AsTaggedItem]` doesn't define a different index, as it would otherwise silently be ignored.
	 *
	 * @param \ReflectionClass<object> $reflection
	 */
	private function ensureNoMismatchingAsTaggedItem (
		Definition $definition,
		\ReflectionClass $reflection,
		string|int $value,
	) : void
	{
		// Symfony only reads the attribute for autoconfigured services
		if (!$definition->isAutoconfigured() || $definition->hasTag("container.ignore_attributes"))
		{
			return;
		}

		foreach ($reflection->getAttributes(AsTaggedItem::class) as $attribute)
		{
			$index = $attribute->newInstance()->index;

			if (null !== $index && $index !== $value)
			{
				throw new InvalidArgumentException(\sprintf(
					"The class '%s' (tag '%s') defines #[AsTaggedItem(index: '%s')], which doesn't match the value '%s' returned by %s::%s().",
					$reflection->getName(),
					$this->tag,
					$index,
					$value,
					$reflection->getName(),
					$this->method,
				));
			}
		}
	}
}
