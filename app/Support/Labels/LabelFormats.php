<?php

declare(strict_types=1);

namespace App\Support\Labels;

/** The label formats of the configuration, in its order. */
final readonly class LabelFormats
{
    /** @param  array<string, LabelFormat>  $formats  by id */
    private function __construct(private array $formats) {}

    /** @param  array<mixed>  $config  config labels.formats: id => settings */
    public static function fromConfig(array $config): self
    {
        $formats = [];
        foreach ($config as $id => $settings) {
            $formats[(string) $id] = LabelFormat::fromConfig((string) $id, is_array($settings) ? $settings : []);
        }

        return new self($formats);
    }

    /** @return list<LabelFormat> */
    public function all(): array
    {
        return array_values($this->formats);
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->formats);
    }

    public function find(string $id): ?LabelFormat
    {
        return $this->formats[$id] ?? null;
    }
}
