<?php

declare(strict_types=1);

namespace Vocapia\Voxsigma\Model;

/**
 * Builder for language list file: one language code per line, with an
 * optional weight (prior) after a space.
 *
 * @example
 * ```php
 * $languages = LanguageList::create()
 *     ->add('fre')
 *     ->add('eng-usa', 30)
 *     ->add('spa', 30);
 *
 * $languages = LanguageList::from(['und' => 5, 'eng' => 30, 'fre']);
 * ```
 */
final class LanguageList
{
    /** @var string[] */
    private array $languages = [];

    /** @var array<string, int|float|null> Weight by language, also prevents duplicates */
    private array $addedLanguages = [];

    public static function create(): self
    {
        return new self();
    }

    /**
     * Create from an array of language codes (duplicates are silently ignored).
     *
     * A string key gives a weighted language: ['eng' => 30, 'fre'].
     *
     * @param array<int|string, string|int|float> $languages
     */
    public static function from(array $languages): self
    {
        $list = new self();
        $list->addMany($languages);
        return $list;
    }

    /**
     * Add a language code (duplicates are silently ignored, first weight kept).
     *
     * @param string $language Language code (e.g., 'fre', 'eng-usa')
     * @param int|float|null $weight Optional weight (prior), written after the code
     */
    public function add(string $language, int|float|null $weight = null): self
    {
        if (array_key_exists($language, $this->addedLanguages)) {
            return $this;
        }

        if ($weight !== null && (!is_finite((float) $weight) || $weight < 0)) {
            throw new \InvalidArgumentException(sprintf('Invalid weight for %s: %s', $language, $weight));
        }

        $this->addedLanguages[$language] = $weight;
        $this->languages[] = $language;
        return $this;
    }

    /**
     * Add multiple language codes (duplicates are silently ignored).
     *
     * A string key gives a weighted language: ['eng' => 30, 'fre'].
     *
     * @param array<int|string, string|int|float> $languages
     */
    public function addMany(array $languages): self
    {
        foreach ($languages as $key => $value) {
            if (is_string($key)) {
                if (!is_int($value) && !is_float($value)) {
                    throw new \InvalidArgumentException(sprintf('Invalid weight for %s', $key));
                }
                $this->add($key, $value);
            } else {
                $this->add((string) $value);
            }
        }
        return $this;
    }

    /**
     * Get all language codes.
     *
     * @return string[]
     */
    public function all(): array
    {
        return $this->languages;
    }

    /**
     * Get the weights, by language code (null when no weight was given).
     *
     * @return array<string, int|float|null>
     */
    public function weights(): array
    {
        return $this->addedLanguages;
    }

    /**
     * Get language count.
     */
    public function count(): int
    {
        return count($this->languages);
    }

    /**
     * Check if list is empty.
     */
    public function isEmpty(): bool
    {
        return empty($this->languages);
    }

    /**
     * Convert to file content (one language per line, followed by its weight if any).
     */
    public function toFileContent(): string
    {
        $lines = [];
        foreach ($this->languages as $language) {
            $weight = $this->addedLanguages[$language];
            $lines[] = $weight === null ? $language : $language . ' ' . $weight;
        }
        return implode("\n", $lines) . "\n";
    }

    /**
     * Write to a file.
     *
     * @return string Path to the written file
     */
    public function writeToFile(string $path): string
    {
        file_put_contents($path, $this->toFileContent());
        return $path;
    }

    /**
     * Write to a temporary file with a deterministic name based on content hash.
     *
     * If the file already exists, it is not rewritten.
     *
     * @return string Path to the temporary file
     */
    public function writeToTempFile(string $tmpDir = '/tmp'): string
    {
        $content = $this->toFileContent();
        $hash = md5($content);
        $path = rtrim($tmpDir, '/') . '/llfile_' . $hash . '.lst';

        if (!file_exists($path)) {
            file_put_contents($path, $content);
        }

        return $path;
    }
}