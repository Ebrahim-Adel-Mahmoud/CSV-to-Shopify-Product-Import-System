<?php

declare(strict_types=1);

namespace App\DTOs;

use InvalidArgumentException;

final readonly class ProductData
{
    public function __construct(
    public string $handle,
    public string $title,
    public ?string $bodyHtml = null,
    public ?string $vendor = null,
    public ?string $productType = null,
    public ?string $tags = null,
    public bool $published = true,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $handle = trim(
            (string) ($data['handle'] ?? '')
        );

        $title = trim(
            (string) ($data['title'] ?? '')
        );

        if ($handle === '') {
            throw new InvalidArgumentException(
                'Product handle is required.'
            );
        }

        if ($title === '') {
            throw new InvalidArgumentException(
                'Product title is required.'
            );
        }

        return new self(
            handle: $handle,
            title: $title,
            bodyHtml: self::nullableString(
                $data['body_html'] ?? null
            ),
            vendor: self::nullableString(
                $data['vendor'] ?? null
            ),
            productType: self::nullableString(
                $data['product_type'] ?? null
            ),
            tags: self::nullableString(
                $data['tags'] ?? null
            ),
            published: self::toBoolean(
                $data['published'] ?? false
            ),
        );
    }

    public function toArray(): array
    {
        return [
            'handle' => $this->handle,
            'title' => $this->title,
            'body_html' => $this->bodyHtml,
            'vendor' => $this->vendor,
            'product_type' => $this->productType,
            'tags' => $this->tags,
            'published' => $this->published,
        ];
    }

    private static function nullableString(
        mixed $value
    ): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim(
            (string) $value
        );

        return $value !== ''
            ? $value
            : null;
    }

    private static function toBoolean(
        mixed $value
    ): bool {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        );
    }
}