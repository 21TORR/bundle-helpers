<?php declare(strict_types=1);

namespace Tests\Torr\BundleHelpers\Fixtures\TagIndex;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: "other")]
final class MismatchingAttributeService extends AbstractKeyedService
{
}
