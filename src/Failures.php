<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\AssertHttp\Attributes\Status;
use EugeneErg\AssertHttp\Problems\Failure;
use LogicException;
use ReflectionClass;
use ReflectionFunctionAbstract;

/**
 * The failures an action answers with: the classes of @throws in its PHPDoc that are a Failure, by the names the
 * file of the action imports. Under the checked exceptions of PHPStan its @throws is complete, so the document is.
 */
final class Failures
{
    private const array TITLES = [
        400 => 'Bad Request', 401 => 'Unauthorized', 402 => 'Payment Required', 403 => 'Forbidden', 404 => 'Not Found',
        405 => 'Method Not Allowed', 406 => 'Not Acceptable', 408 => 'Request Timeout', 409 => 'Conflict', 410 => 'Gone',
        411 => 'Length Required', 412 => 'Precondition Failed', 413 => 'Content Too Large', 414 => 'URI Too Long',
        415 => 'Unsupported Media Type', 416 => 'Range Not Satisfiable', 417 => 'Expectation Failed',
        421 => 'Misdirected Request', 422 => 'Unprocessable Content', 423 => 'Locked', 424 => 'Failed Dependency',
        425 => 'Too Early', 426 => 'Upgrade Required', 428 => 'Precondition Required', 429 => 'Too Many Requests',
        431 => 'Request Header Fields Too Large', 451 => 'Unavailable For Legal Reasons', 500 => 'Internal Server Error',
        501 => 'Not Implemented', 502 => 'Bad Gateway', 503 => 'Service Unavailable', 504 => 'Gateway Timeout',
    ];

    /**
     * @return list<class-string<Failure>>
     */
    public static function of(ReflectionFunctionAbstract $action): array
    {
        $comment = $action->getDocComment();

        if ($comment === false || preg_match_all('{@throws\s+([\\\\\w|]+)}', $comment, $matches) === 0) {
            return [];
        }

        /** @var string $file an action of a PHPDoc is of a file */
        $file = $action->getFileName();
        $imports = Imports::of((string) file_get_contents($file), (int) $action->getStartLine());
        $failures = [];

        foreach ($matches[1] as $types) {
            foreach (explode('|', $types) as $name) {
                $class = $imports->resolve($name);

                if (is_a($class, Failure::class, true) && !\in_array($class, $failures, true)) {
                    $failures[] = $class;
                }
            }
        }

        return $failures;
    }

    /**
     * The status of a failure: the #[Status] of its class, from 400.
     *
     * @param class-string<Failure> $class
     *
     * @throws LogicException a class without #[Status], or of one below 400
     */
    public static function status(string $class): int
    {
        $attributes = (new ReflectionClass($class))->getAttributes(Status::class);
        $status = $attributes === [] ? null : $attributes[0]->newInstance()->code;

        if ($status === null || $status < 400) {
            throw new LogicException(\sprintf('The failure %s has the status it is answered with: #[Status(404)] on its class, from 400.', $class));
        }

        return $status;
    }

    /**
     * The reason phrase of a status, the title of its Problem.
     */
    public static function title(int $status): string
    {
        return self::TITLES[$status] ?? 'Error';
    }
}
