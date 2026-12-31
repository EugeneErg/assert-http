<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use Psr\Http\Message\UploadedFileInterface;
use LogicException;
use RuntimeException;
use EugeneErg\Assert\Attributes\Each;
use ReflectionParameter;
use ReflectionProperty;
use SplFileInfo;
use finfo;

/**
 * A file to send: an SplFileInfo or an uploaded file of PSR-7. taken() is for others to tell how a request is sent, as
 * the packages for frameworks do; the rest is the package's own.
 */
final class Files
{
    /**
     * @internal
     */
    public static function is(mixed $value): bool
    {
        // instanceof of an interface that is not installed is false, not an error
        return $value instanceof SplFileInfo || $value instanceof UploadedFileInterface;
    }

    /**
     * Whether a class takes a file anywhere in its fields, in a class it holds or a list of them: its body is then
     * multipart/form-data.
     *
     * @param class-string $class
     */
    public static function taken(string $class): bool
    {
        return self::holds($class, []);
    }

    /**
     * @param class-string       $class
     * @param list<class-string> $seen  the classes on the way to it, for a class that holds itself
     */
    private static function holds(string $class, array $seen): bool
    {
        foreach (Fields::of($class) as [, $member]) {
            foreach ([...Fields::names($member->getType()), ...self::each($member)] as $name) {
                if (is_a($name, SplFileInfo::class, true) || is_a($name, UploadedFileInterface::class, true)) {
                    return true;
                }

                if (Fields::buildable($name) && !\in_array($name, [$class, ...$seen], true) && self::holds($name, [$class, ...$seen])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The classes #[Each] names on a member: a list of files is #[Each(UploadedFileInterface::class)].
     *
     * @return list<string>
     */
    private static function each(ReflectionParameter|ReflectionProperty $member): array
    {
        $names = [];

        foreach ($member->getAttributes(Each::class) as $attribute) {
            foreach ($attribute->newInstance()->rules as $rule) {
                if (\is_string($rule)) {
                    $names[] = $rule;
                }
            }
        }

        return $names;
    }

    /**
     * Whether a file is anywhere in the data.
     *
     * @internal
     */
    public static function within(mixed $data): bool
    {
        if (self::is($data)) {
            return true;
        }

        foreach (\is_array($data) ? $data : [] as $item) {
            if (self::within($item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The name, the media type and the content of a file.
     *
     * @return array{string, string, string}
     *
     * @throws LogicException an uploaded file moved already
     *
     * @internal
     */
    public static function part(SplFileInfo|UploadedFileInterface $file): array
    {
        if ($file instanceof UploadedFileInterface) {
            try {
                $content = (string) $file->getStream();
            } catch (RuntimeException $exception) {
                throw new LogicException('An uploaded file moved already cannot be sent.', 0, $exception);
            }

            return [$file->getClientFilename() ?? 'file', $file->getClientMediaType() ?? 'application/octet-stream', $content];
        }

        $name = $file->getFilename();
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());

        return [$name, $type === false ? 'application/octet-stream' : $type, (string) file_get_contents($file->getPathname())];
    }
}
