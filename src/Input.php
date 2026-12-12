<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use EugeneErg\AssertHttp\Attributes\Body;
use EugeneErg\AssertHttp\Attributes\Decoded;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Location;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Resolved;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionAttribute;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface as ClientResponse;
use Throwable;

/**
 * What a request (or a response) says, apart from how a framework holds it: the segments of the path by name, the
 * query string, the headers, the cookies and the body. hydrate() builds an object of a class from it: a field with
 * #[Path], #[Query], #[Header] or #[Cookie] is read there, #[Body] takes the whole body, any other field is a key
 * of the body.
 */
final readonly class Input
{
    /** @var array<string, list<string>> the values of each header, by its name in small letters */
    public array $headers;

    /** @var list<array{string, string}> */
    private array $pairs;

    /**
     * @param array<string, string>                  $path    the segments of the path by the names of the route
     * @param string                                 $query   the query string, as it was sent: a name repeated is kept
     * @param array<array-key, array<string>|string> $headers by name, in any case
     * @param array<array-key, string>               $cookies
     * @param mixed                                  $body    the body, decoded already
     * @param bool                                   $textual whether the body is strings that stand for other types, as a form
     * @param array<array-key, mixed>                $files   the files sent with the body, by name
     */
    public function __construct(
        public array $path = [],
        public string $query = '',
        array $headers = [],
        public array $cookies = [],
        public mixed $body = null,
        public bool $textual = false,
        public array $files = [],
    ) {
        $normalized = [];

        foreach ($headers as $name => $values) {
            $normalized[strtolower((string) $name)] = \is_string($values) ? [$values] : array_values($values);
        }

        $this->headers = $normalized;
        $this->pairs = Parameters::pairs($query);
    }

    /**
     * A request of Symfony or Laravel. The path is the parameters of the route Symfony keeps in "_route_params";
     * give them for Laravel ($request->route()->originalParameters()).
     *
     * @param null|array<string, string> $path
     *
     * @throws UnreadableInput a body not in the format of its Content-Type
     */
    public static function of(Request $request, ?array $path = null, Decoders $decoders = new Decoders()): self
    {
        $type = $request->headers->get('Content-Type') ?? '';

        /** @var array<string, string> $route */
        $route = array_filter((array) $request->attributes->get('_route_params', []), \is_string(...));
        $files = $request->files->all();
        [$body, $textual] = self::form($type)
            ? [array_replace_recursive($request->request->all(), $files), true]
            : self::decoded($request->getContent(), $type, $decoders);

        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            $headers[$name] = array_filter($values, \is_string(...));
        }

        return new self(
            $path ?? $route,
            $request->server->getString('QUERY_STRING'),
            $headers,
            array_filter($request->cookies->all(), \is_string(...)),
            $body,
            $textual,
            $files,
        );
    }

    /**
     * A request of PSR-7, with the segments of its path by name, as the router found them.
     *
     * @param array<string, string> $path
     *
     * @throws UnreadableInput a body not in the format of its Content-Type
     */
    public static function ofPsr(ServerRequestInterface $request, array $path = [], Decoders $decoders = new Decoders()): self
    {
        $type = $request->getHeaderLine('Content-Type');
        $files = $request->getUploadedFiles();
        $parsed = $request->getParsedBody();
        [$body, $textual] = self::form($type)
            ? [array_replace_recursive(\is_array($parsed) ? $parsed : [], $files), true]
            : self::decoded((string) $request->getBody(), $type, $decoders);

        $cookies = array_filter($request->getCookieParams(), \is_string(...));

        return new self($path, $request->getUri()->getQuery(), $request->getHeaders(), $cookies, $body, $textual, $files);
    }

    /**
     * A response of PSR-7, of an API you call: its headers and its body.
     *
     * @throws UnreadableInput a body not in the format of its Content-Type
     */
    public static function ofPsrResponse(ResponseInterface $response, Decoders $decoders = new Decoders()): self
    {
        [$body, $textual] = self::decoded((string) $response->getBody(), $response->getHeaderLine('Content-Type'), $decoders);

        return new self(headers: $response->getHeaders(), body: $body, textual: $textual);
    }

    /**
     * A response of Symfony HttpClient: its headers and its body, whatever its status.
     *
     * @throws UnreadableInput             a body not in the format of its Content-Type
     * @throws TransportExceptionInterface the response did not come
     * @throws HttpExceptionInterface      never, as the status is not checked: the contracts declare it
     */
    public static function ofClient(ClientResponse $response, Decoders $decoders = new Decoders()): self
    {
        $headers = $response->getHeaders(false);
        [$body, $textual] = self::decoded($response->getContent(false), implode(',', $headers['content-type'] ?? []), $decoders);

        return new self(headers: $headers, body: $body, textual: $textual);
    }

    /**
     * An object of the class from the request, its fields checked by their attributes first. A violation says
     * where the value was: "query.page must be greater than 0", "header.X-Request-Id must be a UUID"; a key of
     * the body is named as it is.
     *
     * @template T of object
     * @template E of Throwable = ValidationException
     *
     * @param class-string<T>                                     $class
     * @param null|(Closure(non-empty-list<Violation>): E)|string $message what Assert::hydrate() takes
     *
     * @return T
     *
     * @throws E
     * @throws ValidationException without a closure of the message
     * @throws UnreadableInput     a field of #[Decoded] not in its format
     */
    public function hydrate(string $class, Closure|string|null $message = null): object
    {
        [$data, $places] = $this->read($class);

        return Assert::hydrate($class, $data, static function (array $violations) use ($places, $message): Throwable {
            $located = Places::locate($violations, $places);

            return $message instanceof Closure ? $message($located) : new ValidationException($located, $message);
        });
    }

    /**
     * The data of the class as Assert::hydrate() takes them: the value of each field at its key, typed.
     *
     * @param class-string $class
     *
     * @return array<array-key, mixed>
     *
     * @throws UnreadableInput a field of #[Decoded] not in its format
     */
    public function data(string $class): array
    {
        return $this->read($class)[0];
    }

    /**
     * @param class-string $class
     *
     * @return array{array<array-key, mixed>, array<array-key, list<string>>} the data, and where each key of them
     *                                                                        was, when not in the body
     *
     * @throws UnreadableInput
     */
    private function read(string $class): array
    {
        $data = [];
        $places = [];
        $body = \is_array($this->body) ? $this->body : [];

        foreach (Fields::of($class) as [$key, $member]) {
            $location = self::attribute($member, Location::class);
            $textual = $location !== null || $this->textual;

            if ($location !== null) {
                $name = $location->name ?? (string) $key;
                $places[$key] = [$location->in(), $name];
                $value = $this->parameter($location, $name, self::shape($member, $location));
            } elseif (self::attribute($member, Body::class) !== null) {
                $places[$key] = ['body'];
                $value = $this->body;

                if ($value === null) {
                    continue;
                }
            } else {
                $value = $body[$key] ?? null;

                if (!\array_key_exists($key, $body)) {
                    continue;
                }
            }

            if ($value === null && $location !== null) {
                continue;
            }

            $decoded = self::attribute($member, Decoded::class);

            if ($decoded !== null && \is_string($value)) {
                $decoder = new ($decoded->decoder)();
                $value = $decoder->decode($value);
                $textual = $decoder->textual();
            }

            $resolved = self::attribute($member, Resolved::class);
            $value = $resolved === null ? $value : (new ($resolved->resolver)())->resolve($value, $this);
            $data[$key] = $textual ? Fields::typed($value, $member) : $value;
        }

        return [$data, $places];
    }

    /**
     * @param Parameters::* $shape
     *
     * @return null|array<array-key, string>|string
     */
    private function parameter(Location $location, string $name, int $shape): array|string|null
    {
        if ($location instanceof Query) {
            return Parameters::query($this->pairs, $name, $location->style, $location->explode, $shape);
        }

        if ($location instanceof Path || $location instanceof Header) {
            $text = $location instanceof Path ? $this->path[$name] ?? null : $this->header($name);

            return $text === null ? null : Parameters::segment($text, $name, $location->style, $location->explode, $shape);
        }

        $cookie = $this->cookies[$name] ?? null;

        return $cookie === null ? null : Parameters::shaped($cookie, ',', $shape);
    }

    /**
     * The values of a header in one, as a list of them is written: "a, b".
     */
    private function header(string $name): ?string
    {
        $values = $this->headers[strtolower($name)] ?? null;

        return $values === null ? null : implode(',', array_map(trim(...), $values));
    }

    /**
     * Whether the field is a list, an object (a class of its own, or any array in the deepObject style) or one value.
     *
     * @return Parameters::*
     */
    private static function shape(ReflectionParameter|ReflectionProperty $member, Location $location): int
    {
        $names = Fields::names($member->getType());

        foreach ($names as $name) {
            if (Fields::buildable($name)) {
                return Parameters::MAP;
            }
        }

        if (array_intersect($names, ['array', 'iterable']) === []) {
            return Parameters::SCALAR;
        }

        return $location->style === Attributes\Style::DeepObject ? Parameters::MAP : Parameters::LIST;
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

    /**
     * Whether the body is a form PHP reads itself.
     */
    private static function form(string $type): bool
    {
        $type = strtolower($type);

        return str_starts_with($type, 'application/x-www-form-urlencoded') || str_starts_with($type, 'multipart/form-data');
    }

    /**
     * @return array{mixed, bool} the body, and whether it is strings that stand for other types
     *
     * @throws UnreadableInput
     */
    private static function decoded(string $content, string $type, Decoders $decoders): array
    {
        if ($content === '') {
            return [null, false];
        }

        $decoder = $decoders->of($type);

        // a body no decoder reads, text/plain: the text itself
        return $decoder === null ? [$content, true] : [$decoder->decode($content), $decoder->textual()];
    }
}
