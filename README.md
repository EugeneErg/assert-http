# eugene-erg/assert-http

The fields of a class read from an HTTP request by [eugene-erg/assert](https://github.com/EugeneErg/Assert): from the path, the query, the headers, the cookies and the body, in the styles of OpenAPI, checked by the attributes of the class and built into an object. And back: the same class written as a request to an API you call, or as your response. No framework is needed: Symfony or Laravel, PSR-7, Symfony HttpClient, or the parts of any other.

```bash
composer require eugene-erg/assert-http
```

## A request that becomes an object

```php
use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\{Cookie, Header, Path, Query};
use EugeneErg\AssertHttp\{Input, Output};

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

$input = Input::of($request);                        // Symfony; Laravel: Input::of($request, $request->route()->originalParameters())
$input = Input::ofPsr($request, $routeParameters);   // PSR-7
$input = new Input(path: ['customer' => '7'], query: 'page=2', headers: [...], body: [...]);

$orders = $input->hydrate(ShowOrders::class);
```

A field with `#[Path]`, `#[Query]`, `#[Header]` or `#[Cookie]` is read there, by its key or the name given. `#[Body]` takes the whole body (a list, a text). Any other field is a key of the body; `#[A\From]` and `#[A\Keys]` of Assert name the keys.

## The types of the fields

The path, the query, the headers, the cookies and a form are text. A field makes its string what it is: `"5"` an int, `"1.5"` a float, `"true"` and `"1"` true, `"false"` and `"0"` false, `""` null where null is taken, a value of a backed enum its int. A field that takes a string keeps it: `"007"` stays `"007"`. The elements of a list are made the type its `#[A\Each(new A\Type('int'))]` or `#[A\Each(Line::class)]` names; the fields of a class, their own types. JSON tells its types itself and is taken as it is.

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

A field is an object when its type is a class of yours, or an array in the deepObject style; a list when it is an array; one value otherwise. The query is read as it was sent, so a name repeated keeps every value.

## Writing a request or a response

The same attributes write an object: each field where it goes, in its style, a null left out.

```php
$output = Output::of(new ShowOrders(customer: 7, requestId: $id, page: 2, tags: ['a', 'b']));

$output->uri('/customers/{customer}/orders');   // /customers/7/orders?page=2&tags=a&tags=b
$output->headers();                              // X-Request-Id, Content-Type, Cookie
$output->content();                              // the body in JSON

// an API you call
$client->request('GET', $base . $output->uri('/customers/{customer}/orders'), $output->options());   // Symfony HttpClient
$request = $output->request($factory, $factory, 'GET', 'https://api.test/customers/{customer}/orders');   // PSR-17

// your response
return Output::of($order)->toSymfony(201);                     // Symfony or Laravel
return Output::of($order)->response($factory, $factory, 201);  // PSR-7
```

The body is JSON by default; give another encoder: `new Form()`, `new Multipart()` (with the files), `new Text()`, or your own `Encoder`. The answer of the API is read and checked as a request is:

```php
$answer = Input::ofClient($response)->hydrate(Customer::class);        // Symfony HttpClient, whatever the status
$answer = Input::ofPsrResponse($response)->hydrate(Customer::class);   // PSR-7
```

## Bodies and formats of your own

`Input::of()` and `Input::ofPsr()` decode the body by its `Content-Type`: JSON (and every `+json`), forms (`application/x-www-form-urlencoded`, `multipart/form-data` with their files), and the text itself for any other. A format of your own is a `Decoder`:

```php
final class Csv implements Decoder, Encoder
{
    public function decode(string $text): array { return str_getcsv($text); }
    public function textual(): bool { return true; }   // strings that stand for other types
    public function encode(mixed $data): string { return implode(',', $data); }
    public function type(): string { return 'text/csv'; }
}

$input = Input::of($request, decoders: (new Decoders())->with('text/csv', new Csv()));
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

A file of a form is an `SplFileInfo` (an uploaded file of Symfony or Laravel) or an uploaded file of PSR-7, checked by the rules of files of Assert: `#[A\FileSize(max: 5_000_000)]`, `#[A\MimeType('image/*')]`, `#[A\Extension('jpg', 'png')]`.

## Requirements

PHP 8.3+, eugene-erg/assert 0.18.1+. symfony/http-foundation for `Input::of()` and `toSymfony()`, psr/http-message for PSR-7, psr/http-factory for `request()` and `response()`, symfony/http-client-contracts for `Input::ofClient()`.
