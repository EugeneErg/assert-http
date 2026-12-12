<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Resolvers;

use EugeneErg\AssertHttp\Files;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Resolver;
use Override;

/**
 * "attach://name", as Telegram writes it, at any depth: the file or the part of the body of that name. A name the
 * request does not have is left as it is, for the rules to tell. Back, a file is "attach://media_0_photo", named by
 * the field and the keys it is at, and sent as a part of that name.
 */
final readonly class Attachments implements Resolver
{
    private const string PREFIX = 'attach://';

    #[Override]
    public function resolve(mixed $value, Input $input): mixed
    {
        if (\is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->resolve($item, $input), $value);
        }

        if (!\is_string($value) || !str_starts_with($value, self::PREFIX)) {
            return $value;
        }

        $name = substr($value, \strlen(self::PREFIX));
        $body = \is_array($input->body) ? $input->body : [];

        return $input->files[$name] ?? $body[$name] ?? $value;
    }

    #[Override]
    public function refer(mixed $value, string $name): array
    {
        if (Files::is($value)) {
            return [self::PREFIX . $name, [$name => $value]];
        }

        if (!\is_array($value)) {
            return [$value, []];
        }

        $files = [];

        foreach ($value as $key => $item) {
            [$value[$key], $found] = $this->refer($item, $name . '_' . $key);
            $files += $found;
        }

        return [$value, $files];
    }
}
