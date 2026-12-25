<?php

namespace App\Support\Chatbot;

/**
 * A plain guess at the language of a visitor's message: Bangla (by its script), Banglish (Bangla typed in
 * Latin letters) or English, from common words. The model is told the result, because the English
 * instructions and product data otherwise pull it into English. Anything else, or a message too short to
 * tell ("iPhone", "ok"), gives null: the model decides.
 */
class VisitorLanguage
{
    public const LANGUAGES = ['Bangla', 'Banglish', 'English'];

    private const WORDS = [
        'English' => ['the', 'what', 'when', 'where', 'which', 'who', 'how', 'is', 'are', 'was', 'were', 'do', 'does', 'did', 'can', 'could',
            'about', 'in', 'from', 'with', 'for', 'and', 'or', 'any', 'there', 'please', 'try', 'again', 'tell', 'you', 'your', 'have', 'has',
            'will', 'much', 'many', 'long', 'cost', 'thanks', 'thank', 'hello', 'yes', 'no', 'more', 'give', 'find', 'buy', 'need', 'want',
            'show', 'best', 'cheap', 'under', 'it', 'this', 'that', 'my', 'i', 'a', 'to', 'of', 'not', 'looking'],
        'Banglish' => ['ki', 'koto', 'dam', 'daam', 'ache', 'ase', 'asey', 'achhe', 'nai', 'nei', 'lagbe', 'lagbo', 'chai', 'chi', 'kivabe',
            'kibhabe', 'kemne', 'kothay', 'kobe', 'kokhon', 'koy', 'koydin', 'din', 'dibo', 'diben', 'den', 'dao', 'dekhao', 'dekhan', 'pabo',
            'pawa', 'jabe', 'jay', 'hobe', 'hoy', 'korbo', 'korte', 'kinte', 'kinbo', 'amar', 'ami', 'amake', 'apnar', 'apnara', 'apnader',
            'bhai', 'vai', 'bhaiya', 'vaiya', 'apu', 'eta', 'ota', 'er', 'ar', 'bangla', 'taka', 'kom', 'beshi', 'valo', 'bhalo', 'naki', 'kono', 'theke'],
    ];

    public static function guess(string $message): ?string
    {
        if (preg_match('/\p{Bengali}/u', $message)) {
            return 'Bangla';
        }

        $words = preg_split('/[^\p{L}]+/u', mb_strtolower($message), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $score = array_map(fn ($known) => count(array_intersect($words, $known)), self::WORDS);

        return match ($score['English'] <=> $score['Banglish']) {
            1 => 'English',
            -1 => 'Banglish',
            default => null,
        };
    }
}
