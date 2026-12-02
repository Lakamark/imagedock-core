<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Exception\Storage\UnsupportedMediaTypeException;
use InvalidArgumentException;

/**
 * Manages the configured media types and their file extensions.
 *
 * Each media type must be associated with a unique lowercase
 * alphanumeric extension.
 *
 * @internal
 */
#[Internal]
final readonly class MediaTypeRegistry
{
    private const string MEDIA_TYPE_PATTERN =
        '~\A[a-z0-9][a-z0-9!#$&^_.+-]{0,126}/[a-z0-9][a-z0-9!#$&^_.+-]{0,126}\z~i';

    /**
     * @param array<string, string> $extensionsByMediaType
     *     Supported media types mapped to their file extensions.
     *
     * @throws InvalidArgumentException If the extension mapping is invalid.
     */
    public function __construct(
        private array $extensionsByMediaType,
    ) {
        foreach ($extensionsByMediaType as $mediaType => $extension) {
            if (preg_match(self::MEDIA_TYPE_PATTERN, (string) $mediaType) !== 1) {
                throw new InvalidArgumentException(
                    "Invalid media type: $mediaType",
                );
            }

            if (preg_match('/\A[a-z0-9]+\z/', $extension) !== 1) {
                throw new InvalidArgumentException(
                    'File extensions must contain only lowercase letters and digits.',
                );
            }
        }

        if (count(array_unique($extensionsByMediaType)) !== count($extensionsByMediaType)) {
            throw new InvalidArgumentException(
                'Each media type must have a distinct file extension.',
            );
        }
    }

    /**
     * Determine whether a media type is supported.
     *
     * @param string $mediaType The media type to check.
     */
    public function supports(string $mediaType): bool
    {
        return isset($this->extensionsByMediaType[$mediaType]);
    }

    /**
     * Resolve the file extension associated with a media type.
     *
     * @param string $mediaType The media type to resolve.
     *
     * @return string The configured file extension.
     *
     * @throws UnsupportedMediaTypeException If the media type is unsupported.
     */
    public function extensionFor(string $mediaType): string
    {
        return $this->extensionsByMediaType[$mediaType]
            ?? throw new UnsupportedMediaTypeException($mediaType);
    }

    /**
     * Resolve the media type associated with a file extension.
     *
     * @param string $extension The file extension to resolve.
     *
     * @return string|null The associated media type, or null if unknown.
     */
    public function mediaTypeFor(string $extension): ?string
    {
        $mediaType = array_search(
            $extension,
            $this->extensionsByMediaType,
            true,
        );

        return $mediaType === false ? null : $mediaType;
    }

    /**
     * Return the configured media type and extension mapping.
     *
     * @return array<string, string>
     */
    public function extensions(): array
    {
        return $this->extensionsByMediaType;
    }
}
