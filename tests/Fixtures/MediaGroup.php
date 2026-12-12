<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\Decoded;
use EugeneErg\AssertHttp\Attributes\Resolved;
use EugeneErg\AssertHttp\Decoders\Json;
use EugeneErg\AssertHttp\Resolvers\Attachments;

/**
 * sendMediaGroup of Telegram: a form, "media" a JSON in it, its files "attach://name" to parts of the form.
 */
#[A\Keys(A\KeyCase::Snake)]
final readonly class MediaGroup
{
    /**
     * @param list<Photo> $media
     */
    public function __construct(
        public int $chatId,
        #[Decoded(Json::class)]
        #[Resolved(Attachments::class)]
        #[A\Each(Photo::class)]
        #[A\Count(min: 2, max: 10)]
        public array $media,
        public bool $disableNotification = false,
    ) {}
}
