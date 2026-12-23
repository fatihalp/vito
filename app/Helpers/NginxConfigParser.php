<?php

namespace App\Helpers;

class NginxConfigParser
{
    private const string TOKEN_PATTERN = <<<'REGEX'
        ~[ \t\r\n]++
        |\#[^\n]*+
        |(?<word>
            "(?:[^"\\]|\\.)*+"(?=[ \t\r\n;{)])
            |'(?:[^'\\]|\\.)*+'(?=[ \t\r\n;{)])
            |(?:\\.|\$\{[^ \t\r\n;{}"'\\$]*+\}|\$(?!\{)|[^ \t\r\n;{}"'\\$])++(?=[ \t\r\n;{])
        )
        |(?<mark>[;{}])~Asx
        REGEX;

    public static function parse(string $config): ?array
    {
        $statements = [];
        $openBlocks = [];
        $words = [];
        $offset = 0;
        $length = strlen($config);

        while ($offset < $length) {
            if (preg_match(self::TOKEN_PATTERN, $config, $token, PREG_UNMATCHED_AS_NULL, $offset) !== 1) {
                return null;
            }

            $offset += strlen($token[0]);

            if ($token['word'] !== null) {
                $words[] = $token['word'];
            }

            if ($token['mark'] === null) {
                continue;
            }

            if (($token['mark'] === '}') !== ($words === [])) {
                return null;
            }

            if ($token['mark'] === '}') {
                if (array_pop($openBlocks) === null) {
                    return null;
                }

                continue;
            }

            $statements[] = [
                'name' => $words[0],
                'arguments' => array_slice($words, 1),
                'is_block' => $token['mark'] === '{',
                'parent' => array_last($openBlocks),
            ];
            $words = [];

            if ($token['mark'] === '{') {
                $openBlocks[] = array_key_last($statements);
            }
        }

        return $words === [] && $openBlocks === [] ? $statements : null;
    }
}
