<?php

namespace Src\Reconciliation\Domain\Services;

/**
 * Decides whether a legacy item and a store product are the same book (#61).
 *
 * The two systems share no codes (LIB-00005 in the legacy system, LIB-MAM-01 in the
 * store), so the title is the only link. The legacy system writes titles its own way:
 * uppercase, no accents, abbreviations ("HIST."), the author after a dash and the
 * binding ("T/BLDA"). The rule: every word of the store title must appear in the legacy
 * description, whole or abbreviated with at least three letters.
 *
 * It is a fixed rule on purpose: predictable, testable offline and easy to explain.
 * It cannot see synonyms; a pair it misses shows up in the report for a person to check.
 */
final class TitleMatcher
{
    /** Shortest abbreviation accepted: "HIST" may stand for "HISTORIA", "R" may not stand for "RAYUELA". */
    private const MIN_ABBREVIATION = 3;

    /** Words that do not tell one title from another. */
    private const STOP_WORDS = ['EL', 'LA', 'LOS', 'LAS', 'LO', 'UN', 'UNA', 'DE', 'DEL', 'Y', 'E', 'A', 'AL', 'EN'];

    public function matches(string $storeName, string $legacyDescription): bool
    {
        $titleWords = $this->words($storeName);
        $legacyWords = $this->words($this->withoutLegacyExtras($legacyDescription));

        if ($titleWords === []) {
            return false;
        }

        foreach ($titleWords as $word) {
            if (! $this->appearsIn($word, $legacyWords)) {
                return false;
            }
        }

        return true;
    }

    /** @param  list<string>  $legacyWords */
    private function appearsIn(string $word, array $legacyWords): bool
    {
        foreach ($legacyWords as $legacyWord) {
            if ($legacyWord === $word
                || (strlen($legacyWord) >= self::MIN_ABBREVIATION && str_starts_with($word, $legacyWord))) {
                return true;
            }
        }

        return false;
    }

    /** Drops what is not title: the author after " - " and the binding ("T/BLDA", "T/DURA"). */
    private function withoutLegacyExtras(string $description): string
    {
        $description = preg_replace('/\s+-\s+.*$/u', '', $description) ?? $description;

        return preg_replace('#\bT/\S+#u', '', $description) ?? $description;
    }

    /**
     * Uppercase words without accents or punctuation, and without stop words.
     *
     * @return list<string>
     */
    private function words(string $text): array
    {
        $plain = strtr(mb_strtoupper($text, 'UTF-8'), [
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        ]);
        $words = preg_split('/[^A-Z0-9]+/', $plain, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_diff($words, self::STOP_WORDS));
    }
}
