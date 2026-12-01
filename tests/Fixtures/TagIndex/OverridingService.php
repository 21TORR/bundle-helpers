<?php declare(strict_types=1);

namespace Tests\Torr\BundleHelpers\Fixtures\TagIndex;

final class OverridingService extends AbstractKeyedService
{
	/**
	 *
	 */
	#[\Override]
	public static function getKey () : string
	{
		return "overridden";
	}
}
