<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\Assert\Assert;
use EugeneErg\AssertHttp\Attributes\Body;
use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Decoded;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Location;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Resolved;
use EugeneErg\AssertHttp\Formats\Json;
use LogicException;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use ReflectionAttribute;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * A request to send or a response to give, written from an object by the same attributes Input reads: a field with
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
     * The headers to send, with the Content-Type of the body and the cookies.
     *
     * @return array<string, list<string>>
     */
    public function headers(Encoder $encoder = new Json()): array
    {
        $headers = $this->headers;

        if ($this->body !== null) {
            $headers['Content-Type'] = [$encoder->type()];
        }

        if ($this->cookies !== []) {
            $headers['Cookie'] = [implode('; ', array_map(static fn(string $name, string $value): string => $name . '=' . rawurlencode($value), array_keys($this->cookies), $this->cookies))];
        }

        return $headers;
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
     * The options of a request of Symfony HttpClient, with uri() for its URL:
     * $client->request('POST', $base . $output->uri('/orders/{id}'), $output->options()).
     *
     * @return array{headers: array<string, list<string>>, body?: string}
     *
     * @throws LogicException data the format cannot hold
     */
    public function options(Encoder $encoder = new Json()): array
    {
        $content = $this->content($encoder);

        return ['headers' => $this->headers($encoder)] + ($content === null ? [] : ['body' => $content]);
    }

    /**
     * A request of PSR-7 to the route.
     *
     * @throws LogicException data the format cannot hold, a segment with no value
     */
    public function request(RequestFactoryInterface $requests, StreamFactoryInterface $streams, string $method, string $template, Encoder $encoder = new Json()): RequestInterface
    {
        $request = $requests->createRequest($method, $this->uri($template));

        foreach ($this->headers($encoder) as $name => $values) {
            $request = $request->withHeader($name, $values);
        }

        $content = $this->content($encoder);

        return $content === null ? $request : $request->withBody($streams->createStream($content));
    }

    /**
     * A response of PSR-7; the cookies are set by Set-Cookie.
     *
     * @throws LogicException data the format cannot hold
     */
    public function response(ResponseFactoryInterface $responses, StreamFactoryInterface $streams, int $status = 200, Encoder $encoder = new Json()): ResponseInterface
    {
        $response = $responses->createResponse($status);

        foreach ($this->replied($encoder) as $name => $values) {
            $response = $response->withHeader($name, $values);
        }

        $content = $this->content($encoder);

        return $content === null ? $response : $response->withBody($streams->createStream($content));
    }

    /**
     * A response of Symfony or Laravel.
     *
     * @throws LogicException data the format cannot hold
     */
    public function toSymfony(int $status = 200, Encoder $encoder = new Json()): Response
    {
        $headers = $this->headers;

        if ($this->body !== null) {
            $headers['Content-Type'] = [$encoder->type()];
        }

        $response = new Response($this->content($encoder) ?? '', $status, $headers);

        foreach ($this->cookies as $name => $value) {
            $response->headers->setCookie(SymfonyCookie::create($name, $value));
        }

        return $response;
    }

    /**
     * The headers of a response: the cookies as Set-Cookie.
     *
     * @return array<string, list<string>>
     */
    private function replied(Encoder $encoder): array
    {
        $headers = $this->headers;

        if ($this->body !== null) {
            $headers['Content-Type'] = [$encoder->type()];
        }

        if ($this->cookies !== []) {
            $headers['Set-Cookie'] = array_map(static fn(string $name, string $value): string => $name . '=' . rawurlencode($value), array_keys($this->cookies), $this->cookies);
        }

        return $headers;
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
