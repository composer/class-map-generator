<?php declare(strict_types=1);

/*
 * This file is part of Composer.
 *
 * (c) Nils Adermann <naderman@naderman.de>
 *     Jordi Boggiano <j.boggiano@seld.be>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*
 * This file is copied from the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 */

namespace Composer\ClassMapGenerator;

use PHPUnit\Framework\TestCase;

class PhpFileParserTest extends TestCase
{
    /**
     * @dataProvider provideRawSourceFiles
     * @param list<string> $expected
     */
    public function testRawSourcePreservesClassExtraction(string $file, array $expected): void
    {
        self::assertSame($expected, PhpFileParser::findClasses(__DIR__ . '/Fixtures/raw-source/' . $file));
    }

    /**
     * @dataProvider provideRawSourceFiles
     * @param list<string> $expected
     */
    public function testCleanerFallbackFindsTheSameDeclarations(string $file, array $expected): void
    {
        $contents = (string) file_get_contents(__DIR__ . '/Fixtures/raw-source/' . $file);

        $regex = new \ReflectionMethod(PhpFileParser::class, 'matchDeclarations');
        $cleaner = new \ReflectionMethod(PhpFileParser::class, 'matchDeclarationsUsingCleaner');
        if (PHP_VERSION_ID < 80100) {
            $regex->setAccessible(true);
            $cleaner->setAccessible(true);
        }

        $regexMatches = $regex->invoke(null, $contents);
        $cleanerMatches = $cleaner->invoke(null, $contents, true);

        foreach (['type', 'name', 'ns'] as $group) {
            self::assertSame(self::matched($cleanerMatches, $group), self::matched($regexMatches, $group), $group);
        }
    }

    /**
     * @param mixed $matches
     * @return list<string>
     */
    private static function matched($matches, string $group): array
    {
        $result = [];
        if (\is_array($matches) && isset($matches[$group]) && \is_array($matches[$group])) {
            foreach ($matches[$group] as $value) {
                if (\is_string($value) && '' !== $value) {
                    $result[] = $value;
                }
            }
        }

        return $result;
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function provideRawSourceFiles(): array
    {
        return [
            'hash comments' => ['hash-comments.php', ['HashComments\Real']],
            'hash comment ending at a close tag' => ['hash-close-tag.php', ['HashClose\Real']],
            'slash comment ending at a close tag' => ['slash-close-tag.php', ['SlashClose\Real']],
            'attributes' => ['attributes.php', ['Attributes\Real']],
            'attribute on the same line as the class' => ['attribute-same-line.php', ['AttributeSameLine\Real', 'AttributeSameLine\Other']],
            // Invalid PHP, a comment cannot split a keyword
            'comment-spliced keyword' => ['comment-spliced-keyword.php', []],
            'multiple declarations with comments' => ['multi-declaration.php', ['Example\FirstType', 'Example\SecondType']],
            'docblock class names' => ['docblock.php', ['Docblock\Real']],
            'empty file' => ['empty.php', []],
            'hash inside a shell string' => ['shell-hash.php', ['ShellHash\Real']],
            'close tag inside a shell string' => ['shell-close-tag.php', ['ShellClose\Real']],
            'comments after the keyword' => ['comment-after-keyword.php', ['CommentAfterKeyword\Real', 'CommentAfterKeyword\RealInterface']],
            'only class with a comment after the keyword' => ['comment-after-keyword-only.php', ['CommentAfterKeywordOnly\Real']],
            'heredoc labels in a different case' => ['heredoc-label-case.php', ['HeredocLabelCase\Real']],
            'data after __halt_compiler()' => ['halt-compiler.php', ['HaltCompiler\Real']],
        ];
    }

    public function testFindClassesThrowsWhenFileDoesNotExist(): void
    {
        self::expectException('RuntimeException');
        self::expectExceptionMessage('does not exist');
        PhpFileParser::findClasses(__DIR__ . '/no-file');
    }
}
