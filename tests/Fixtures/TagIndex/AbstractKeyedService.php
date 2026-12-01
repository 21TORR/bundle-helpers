<?php declare(strict_types=1);

namespace Tests\Torr\BundleHelpers\Fixtures\TagIndex;

abstract class AbstractKeyedService implements KeyedInterface
{
	/**
	 *
	 */
	public static function getKey () : string
	{
		return "service_key";
	}

	/**
	 *
	 */
	public function getInstanceKey () : string
	{
		return "instance";
	}

	/**
	 *
	 */
	public static function getInvalidKey () : mixed
	{
		return ["invalid"];
	}

	/**
	 *
	 */
	protected static function getProtectedKey () : string
	{
		return "protected";
	}
}
