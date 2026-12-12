<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use Psr\Http\Message\UploadedFileInterface;
use LogicException;
use RuntimeException;
use SplFileInfo;
use finfo;

/**
 * A file to send: an SplFileInfo (an uploaded file of Symfony or Laravel) or an uploaded file of PSR-7.
 *
 * @internal
 */
final class Files
{
    public static function is(mixed $value): bool
    {
        // instanceof of an interface that is not installed is false, not an error
        return $value instanceof SplFileInfo || $value instanceof UploadedFileInterface;
    }

    /**
     * Whether a file is anywhere in the data.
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

        $name = method_exists($file, 'getClientOriginalName') && \is_string($original = $file->getClientOriginalName()) ? $original : $file->getFilename();
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());

        return [$name, $type === false ? 'application/octet-stream' : $type, (string) file_get_contents($file->getPathname())];
    }
}
