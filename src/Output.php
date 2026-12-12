<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\Assert\Assert;
use EugeneErg\AssertHttp\Attributes\Body;
use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Decoded;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Location;
use EugeneErg\AssertHttp\Attributes\OmitNulls;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Resolved;
use EugeneErg\AssertHttp\Formats\Json;
use LogicException;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionParameter;
use ReflectionProperty;

/**
 * A request to send or a response to give, written from an object by the same attributes Input reads. A
 * WritesRequests or a WritesResponses makes a message of it: Psr\RequestWriter and Psr\ResponseWriter for PSR-7, the
 * adapters of the frameworks for theirs: a field with
 * #[Path], #[Query], #[Header] or #[Cookie] goes there in its style, #[Body] is the whole body, any other field is
 * a key of the body. A null is left out of the parameters.
 */
final readonly class Output
{
    /**
     * @param array<string, string>       $path    each segment by its name in the route, written in its style
     * @param string                      $query   the query string, encoded
     * @param array<string, list<string>> $headers by the names of the attributes
     * @param array<string, string>       $cookies
     * @param mixed                       $body    the data of the body, files among them; null for none
     */
    public function __construct(
        public array $path = [],
        public string $query = '',
        public array $headers = [],
        public array $cookies = [],
        public mixed $body = null,
    ) {}

    /**
     * @throws LogicException a field #[Body] beside keys of the body, a value no parameter can hold, a field of
     *                        #[Decoded] whose format cannot be written
     */
    public static function of(object $object): self
    {
        $data = Assert::extract($object);
        $path = [];
        $query = [];
        $headers = [];
        $cookies = [];
        $body = [];
        $whole = null;
        $omitNulls = (new ReflectionClass($object))->getAttributes(OmitNulls::class) !== [];

        foreach (Fields::of($object::class) as [$key, $member]) {
            if (!\array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            $location = self::attribute($member, Location::class);

            if ($location !== null) {
                if ($value === null) {
                    continue;
                }

                $name = $location->name ?? (string) $key;
                // a style that cannot write the field is refused here as it is when read
                Parameters::shape($member, $location);

                match (true) {
                    $location instanceof Path => $path[$name] = Writing::segment($name, $location->style, $location->explode, $value),
                    $location instanceof Header => $headers[$name] = [Writing::header($value, $location->explode)],
                    $location instanceof Cookie => $cookies[$name] = Writing::cookie($value),
                    default => array_push($query, ...Writing::query($name, $location->style, $location->explode, $value)),
                };

                continue;
            }

            [$value, $files] = self::written($member, $value, (string) $key);

            if (self::attribute($member, Body::class) !== null) {
                $whole = [$value];

                continue;
            }

            if ($value === null && $omitNulls) {
                continue;
            }

            $body = [...$body, $key => $value, ...$files];
        }

        if ($whole !== null && $body !== []) {
            throw new LogicException(\sprintf('%s has a field #[Body] and keys of the body beside it: the body is one or the other.', $object::class));
        }

        return new self($path, implode('&', $query), $headers, $cookies, $whole === null ? ($body === [] ? null : $body) : $whole[0]);
    }

    /**
     * The path of a route with its segments in place, and the query: "/customers/{customer}/orders" is
     * "/customers/7/orders?page=2".
     *
     * @throws LogicException a segment with no value
     */
    public function uri(string $template): string
    {
        preg_match_all('/\{([^}]+)\}/', $template, $matches);
        $segments = [];

        foreach ($matches[1] as $name) {
            $segments['{' . $name . '}'] = $this->path[$name] ?? throw new LogicException(\sprintf('No value for {%s} of "%s".', $name, $template));
        }

        $uri = strtr($template, $segments);

        return $this->query === '' ? $uri : $uri . (str_contains($uri, '?') ? '&' : '?') . $this->query;
    }

    /**
     * The headers of a request: the Content-Type of the body, and the cookies in Cookie.
     *
     * @return array<string, list<string>>
     */
    public function requestHeaders(Encoder $encoder = new Json()): array
    {
        return $this->typed($encoder) + ($this->cookies === [] ? [] : ['Cookie' => [implode('; ', $this->cookieList())]]);
    }

    /**
     * The headers of a response: the Content-Type of the body, and each cookie in a Set-Cookie.
     *
     * @return array<string, list<string>>
     */
    public function responseHeaders(Encoder $encoder = new Json()): array
    {
        return $this->typed($encoder) + ($this->cookies === [] ? [] : ['Set-Cookie' => $this->cookieList()]);
    }

    /**
     * The body written by the encoder; null for none.
     *
     * @throws LogicException data the format cannot hold
     */
    public function content(Encoder $encoder = new Json()): ?string
    {
        return $this->body === null ? null : $encoder->encode($this->body);
    }

    /**
     * @return array<string, list<string>>
     */
    private function typed(Encoder $encoder): array
    {
        return $this->headers + ($this->body === null ? [] : ['Content-Type' => [$encoder->type()]]);
    }

    /**
     * @return list<string> "name=value", the value encoded
     */
    private function cookieList(): array
    {
        return array_map(static fn(string $name, string $value): string => $name . '=' . rawurlencode($value), array_keys($this->cookies), $this->cookies);
    }

    /**
     * A field of the body as it is written: its references in place, in its own format.
     *
     * @return array{mixed, array<string, mixed>} the value, and the parts it refers to
     *
     * @throws LogicException a format that cannot be written
     */
    private static function written(ReflectionParameter|ReflectionProperty $member, mixed $value, string $key): array
    {
        $files = [];
        $resolved = self::attribute($member, Resolved::class);

        if ($resolved !== null) {
            [$value, $files] = (new ($resolved->resolver)())->refer($value, $key);
        }

        $decoded = self::attribute($member, Decoded::class);

        if ($decoded !== null) {
            $format = new ($decoded->decoder)();

            if (!$format instanceof Encoder) {
                throw new LogicException(\sprintf('%s reads %s but does not write it: it is no Encoder.', $decoded->decoder, $key));
            }

            $value = $format->encode($value);
        }

        return [$value, $files];
    }

    /**
     * @template A of object
     *
     * @param class-string<A> $class
     *
     * @return null|A
     */
    private static function attribute(ReflectionParameter|ReflectionProperty $member, string $class): ?object
    {
        foreach ($member->getAttributes($class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }
}
