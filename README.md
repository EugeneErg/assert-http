# eugene-erg/assert-http

The fields of a class read from an HTTP request by [eugene-erg/assert](https://github.com/EugeneErg/Assert): from the path, the query, the headers, the cookies and the body, in the styles of OpenAPI, checked by the attributes of the class and built into an object. And back: the same class written as a request to an API you call, or as your response.

The package knows no framework. It reads and writes PSR-7, and its interfaces `ReadsRequests`, `WritesResponses`, `WritesRequests` and `ReadsResponses` are what the adapters implement: [eugene-erg/assert-symfony](https://github.com/EugeneErg/assert-symfony) for Symfony and its HttpClient, [eugene-erg/assert-laravel](https://github.com/EugeneErg/assert-laravel) for Laravel.

```bash
composer require eugene-erg/assert-http
```

## A request that becomes an object

```php
use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\{Cookie, Header, Path, Query};
use EugeneErg\AssertHttp\{Input, Output, Psr};

final readonly class ShowOrders
{
    /** @param list<string> $tags */
    public function __construct(
        #[Path] #[A\Positive] public int $customer,             // /customers/{customer}/orders
        #[Header('X-Request-Id')] #[A\Uuid] public string $requestId,
        #[Query] #[A\Positive] public int $page = 1,              // ?page=2
        #[Query] #[A\Each(new A\Type('string'))] public array $tags = [],   // ?tags=a&tags=b
        #[Cookie] public ?string $session = null,
        public ?string $note = null,                              // a key of the body
    ) {}
}

$input = (new Psr\RequestReader())->read($request, $routeParameters);   // PSR-7; the adapters read theirs
$input = new Input(path: ['customer' => '7'], query: 'page=2', headers: [...], body: [...]);

$orders = $input->hydrate(ShowOrders::class);
```

A field with `#[Path]`, `#[Query]`, `#[Header]` or `#[Cookie]` is read there, by its key or the name given. `#[Body]` takes the whole body (a list, a text). Any other field is a key of the body; `#[A\From]` and `#[A\Keys]` of Assert name the keys.

A key of the body no field takes is let by. `#[A\Keys(extra: false)]` on the class refuses it, "prioritty must not exist": good for a request of your own clients, not for the answer of an API, which may add fields any day. It is about the body: a parameter of the query, a header or a cookie no field reads is never refused, nor is a body `#[Body]` takes whole. A form with fields of the framework in it (`_token`, `_method`) needs them in the class, or no `extra: false`.

A class marked `#[FromRequest]` is what a controller takes as it is: the adapters of the frameworks read and check it from the request the controller gets.

PHPStan knows these classes: with [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the [rule of Assert](https://github.com/EugeneErg/Assert#phpstan) reports in them a `list<Line>` only the PHPDoc names, whose elements would stay arrays without `#[A\Each(Line::class)]`. Without the installer, include `extension.neon` of this package after the one of eugene-erg/assert.

## The types of the fields

The path, the query, the headers, the cookies and a form are text. A field makes its string what it is: `"5"` an int, `"1.5"` a float, `"true"` and `"1"` true, `"false"` and `"0"` false, `""` null where null is taken, a value of a backed enum its int. A field that takes a string keeps it: `"007"` stays `"007"`. The elements of a list are made the type its `#[A\Each(new A\Type('int'))]` or `#[A\Each(Line::class)]` names; the fields of a class, their own types. A class a method with `#[A\FromData]` makes of one value is that value in a parameter, of the type the method takes: `?price=5+EUR`. JSON tells its types itself and is taken as it is.

Where a field may be of several classes, `Courier|Pickup`, its strings are made the types of the class with the least wrong for them; of equal ones, of the first.

A string that is not of the type stays a string, so the rules tell about it: `path.customer must be of type int, string given`.

## Where a value was

A violation of a field outside the body says where it was:

```
path.customer must be of type int, string given
header.X-Request-Id must be a UUID
query.page must be greater than 0
length of query.tags[0] must be less than or equal to 3
body[1].min must be greater than or equal to 0          (#[Body])
note must be of type string, int given                   (a key of the body)
```

`hydrate()` takes the message or the exception of `Assert::hydrate()`: `$input->hydrate(ShowOrders::class, fn (array $violations) => new BadRequest($violations))`. `data()` gives the typed data without building the object.

## The styles of OpenAPI

A list or an object is written as OpenAPI writes it; the style and `explode` take its defaults (`explode` for the form style only):

| Attribute | `[3, 4, 5]` | `{role: admin, firstName: Alex}` |
|---|---|---|
| `#[Path]` (simple) | `3,4,5` | `role,admin,firstName,Alex`; exploded `role=admin,firstName=Alex` |
| `#[Path(style: Style::Label)]` | `.3,4,5`; exploded `.3.4.5` | `.role,admin,firstName,Alex`; exploded `.role=admin.firstName=Alex` |
| `#[Path(style: Style::Matrix)]` | `;id=3,4,5`; exploded `;id=3;id=4;id=5` | `;id=role,admin,firstName,Alex`; exploded `;role=admin;firstName=Alex` |
| `#[Query]` (form, exploded) | `id=3&id=4&id=5` (and `id[]=3&id[]=4`) | `role=admin&firstName=Alex` |
| `#[Query(explode: false)]` | `id=3,4,5` | `id=role,admin,firstName,Alex` |
| `#[Query(style: Style::SpaceDelimited)]`, `PipeDelimited` | `id=3%204%205`, `id=3\|4\|5` | |
| `#[Query(style: Style::DeepObject)]` | | `id[role]=admin&id[firstName]=Alex` |
| `#[Header]` (simple) | `3,4,5` (or the header three times) | `role,admin,firstName,Alex` |
| `#[Cookie]` | `3,4,5` | `role,admin,firstName,Alex` |

A field is an object when its type is a class of yours and no method of `#[A\FromData]` reads it from one value, or an array in the deepObject style; a list when it is an array; one value otherwise. Each part takes the styles OpenAPI gives it — a path simple, label or matrix; a query form, spaceDelimited, pipeDelimited or deepObject; a header simple; a cookie form or cookie, a list or an object in one value (`explode` is false for a cookie, and a cookie list exploded is refused) — and a style that cannot write its field is a `LogicException` when the class is first read or written: deepObject of one value, spaceDelimited or pipeDelimited of one value or exploded, a list of objects in a query (send it in the body). The query is read as it was sent, so a name repeated keeps every value.

## Problems

An answer to a request that breaks the rules or cannot be read is a `Problems\Problem` (RFC 9457, `application/problem+json`): `title`, `status`, `type` (`about:blank`), `detail`, `instance`, and `errors` where fields broke rules — each a `Problems\Error` of `in` (body, query, path, header, cookie), a JSON Pointer within it, the code of the rule and its message:

```php
$input->hydrate(ShowOrders::class, fn (array $violations, Problem $problem) => new MyHttpException($problem));
// {"title": "Unprocessable Content", "status": 422, ..., "errors": [{"in": "query", "pointer": "/page", "code": "greaterThan", "detail": "query.page must be greater than 0"}]}
```

`Problem::unreadable($why)` is the 400 of a body not in its format, without errors. Its empty members are left out, not written as null (`#[OmitNulls]`, which any class of yours can take too). The adapters write it; being a class with attributes, its schema comes from it as any other.

## Responses a controller chooses

`#[Responds(OrderView::class, 201)]` on a method or a closure a route calls, as many as it gives (200 when only the class is named), `#[Responds(status: 204)]` for one without a body: what the document of the route says and what an adapter checks the controller returned against. The answers to a request that breaks the rules, cannot be read or is not let in are not declared. `Responds::of($reflection)` reads them off a controller, `Responds::check($declared, $data, $status, $name)` is the check the adapters run in debug.

## Answers in the type of an action

An action may answer with what it returns, with no `#[Responds]`: its return type is the class of the body, 200, and PHP keeps it so.

```php
public function show(ShowOrder $query): OrderView        // 200

#[Status(201)]
public function store(StoreOrder $order): OrderView      // 201: a class of data shared, the status on the action

public function queue(QueueOrder $order): Queued         // 202, as #[Status(202)] on the class Queued says

public function delete(DeleteOrder $order): void         // 204
```

The status of a class wins over that of the action; a return type that may be null is refused. `Answers::of($reflection, $replies)` reads them, with the classes the framework answers by itself (`Response`, `Reply`) left to `#[Responds]`.

## Failures

An error of the client is an exception of a status of its class, answered as a Problem; the `@throws` of an action tells which, and the document says them. Under the checked exceptions of PHPStan the `@throws` is complete.

```php
#[Status(404)]
final class OrderNotFound extends FailureException {}

/**
 * @throws OrderNotFound
 */
public function show(ShowOrder $query): OrderView
{
    throw new OrderNotFound('Order 7 is not found.');    // 404, {"title": "Not Found", "detail": "Order 7 is not found.", ...}
}
```

The message is the detail, the title the reason phrase of the status. An exception that extends another already implements `Failure` and its `problem()`. `Failures::of($reflection)` reads them by the names the file imports; `Failures::status($class)` refuses a class of no status or of one below 400.

## Writing a request or a response

The same attributes write an object: each field where it goes, in its style, a null left out.

```php
$output = Output::of(new ShowOrders(customer: 7, requestId: $id, page: 2, tags: ['a', 'b']));

$output->uri('/customers/{customer}/orders');   // /customers/7/orders?page=2&tags=a&tags=b
$output->requestHeaders();                       // X-Request-Id, Content-Type, Cookie
$output->responseHeaders();                      // X-Request-Id, Content-Type, Set-Cookie
$output->content();                              // the body in JSON

// PSR-7, by the factories of PSR-17
$request = (new Psr\RequestWriter($factory, $factory))->write($output, 'GET', 'https://api.test/customers/{customer}/orders');
$response = (new Psr\ResponseWriter($factory, $factory))->write(Output::of($order), 201);
```

The body is JSON by default; give the writer another encoder: `new Form()`, `new Multipart()` (with the files), `new Text()`, or your own `Encoder`. The answer of the API is read and checked as a request is, whatever its status:

```php
$answer = (new Psr\ResponseReader())->read($response)->hydrate(Customer::class);
```

A framework of your own is four small classes: a `ReadsRequests` of its request, a `WritesResponses` of its response, and for its client a `WritesRequests` and a `ReadsResponses`. `Decoders::read()` decodes a body by its Content-Type and `Decoders::parsed()` tells a form the server parsed itself; `Output` gives the headers and the content. For the document of its routes a `ReadsRequests` says the media types it `consumes()` (`Decoders::consumed()`), a `WritesResponses` the one it `produces()`; `Files::taken($class)` tells a request class whose body is multipart/form-data.

## Bodies and formats of your own

The readers decode the body by its `Content-Type`: JSON (and every `+json`), forms (`application/x-www-form-urlencoded`, `multipart/form-data` with their files), and the text itself for any other. A format of your own is a `Decoder`:

```php
final class Csv implements Decoder, Encoder
{
    public function decode(string $text): array { return str_getcsv($text); }
    public function textual(): bool { return true; }   // strings that stand for other types
    public function encode(mixed $data): string { return implode(',', $data); }
    public function type(): string { return 'text/csv'; }
}

$reader = new Psr\RequestReader((new Decoders())->with('text/csv', new Csv()));
```

A body not in its format throws `UnreadableInput`: a bad request, before any rule.

A field can be written in a format of its own inside the body, and point to other parts of it. Telegram's `sendMediaGroup` is a form whose `media` is JSON whose files are `attach://name`, other parts of the form:

```php
#[A\Keys(A\KeyCase::Snake)]
final readonly class MediaGroup
{
    /** @param list<Photo> $media */
    public function __construct(
        public int $chatId,
        #[Decoded(Json::class)]              // the string of the field is JSON
        #[Resolved(Attachments::class)]      // "attach://p1" is the file p1
        #[A\Each(Photo::class)]
        public array $media,
    ) {}
}
```

`Decoded` takes any `Decoder`, `Resolved` any `Resolver`. Back, `Output::of($group)` writes `media` in JSON with `attach://media_0_media` in place of each file and the files beside it, for `new Multipart()` to send.

## Files

A file of a form is an `SplFileInfo` or an uploaded file of PSR-7, checked by the rules of files of Assert: `#[A\FileSize(max: 5_000_000)]`, `#[A\MimeType('image/*')]`, `#[A\Extension('jpg', 'png')]`.

## Requirements

PHP 8.3+, eugene-erg/assert 0.24 or 1.x. psr/http-message for the readers of PSR-7, psr/http-factory for its writers.

## License

[MIT](LICENSE)
