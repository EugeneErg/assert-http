<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\AssertHttp\Attributes\Responds;
use EugeneErg\AssertHttp\Attributes\Status;
use LogicException;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * What an action answers with when it succeeds: the #[Responds] it declares, or else its return type — a class of
 * data is its body, of the status of the #[Status] of the class, else of the action, else 200; void is no body, 204
 * unless #[Status] says another. The type of PHP keeps the action so: no check is needed at run time.
 *
 *     #[Status(201)]
 *     public function store(StoreOrder $order): OrderView
 */
final class Answers
{
    /**
     * @param list<class-string> $replies what the framework answers with by itself, not data: Response, Responsable,
     *                                    Reply; an action of such a type declares its answers by #[Responds]
     *
     * @return list<Responds> none for an action that is not this library's: of no return type, of a scalar, of a
     *                        reply of the framework
     *
     * @throws LogicException a return type that may be null: null answers nothing to describe
     */
    public static function of(ReflectionFunctionAbstract $action, array $replies = []): array
    {
        $declared = Responds::of($action);
        $type = $action->getReturnType();

        if ($declared !== [] || $type === null) {
            return $declared;
        }

        $status = self::status($action->getAttributes(Status::class));

        if ($type instanceof ReflectionNamedType && $type->getName() === 'void') {
            return [new Responds(status: $status ?? 204)];
        }

        $answers = [];

        foreach (Fields::names($type) as $class) {
            if (!class_exists($class) || self::reply($class, $replies)) {
                return [];
            }

            $answers[] = new Responds($class, self::status((new ReflectionClass($class))->getAttributes(Status::class)) ?? $status ?? 200);
        }

        // an action of this library only: a nullable reply of the framework (?Response) is not refused
        if ($answers !== [] && $type->allowsNull()) {
            throw new LogicException(\sprintf(
                '%s may return null, which answers nothing: return a class, or void, or declare #[Responds].',
                self::name($action),
            ));
        }

        return $answers;
    }

    /**
     * @param list<class-string> $replies
     */
    private static function reply(string $class, array $replies): bool
    {
        foreach ($replies as $reply) {
            if (is_a($class, $reply, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<ReflectionAttribute<Status>> $attributes
     */
    private static function status(array $attributes): ?int
    {
        return $attributes === [] ? null : $attributes[0]->newInstance()->code;
    }

    private static function name(ReflectionFunctionAbstract $action): string
    {
        return $action instanceof ReflectionMethod ? $action->class . '::' . $action->name : 'A closure';
    }
}
