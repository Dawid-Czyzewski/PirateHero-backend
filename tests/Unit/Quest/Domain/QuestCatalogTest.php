<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Domain;

use App\Quest\Domain\Model\QuestCatalog;
use App\Quest\Domain\Model\QuestCategory;
use App\Quest\Domain\Model\QuestLength;
use App\Quest\Domain\Model\QuestTemplate;
use PHPUnit\Framework\TestCase;

final class QuestCatalogTest extends TestCase
{
    private const REAL_BRANDS_AND_PEOPLE = ['ufc', 'ksw', 'fame', 'prime', 'high league', 'clout', 'mma-vip', 'pudzian', 'ronaldo', 'mcgregor', 'tyson', 'red bull', 'monster', 'youtube', 'tiktok', 'instagram', 'netflix'];

    public function testHasAtLeastTwelveTemplatesInFourCategories(): void
    {
        $templates = QuestCatalog::all();

        self::assertGreaterThanOrEqual(12, \count($templates));
        self::assertCount(4, QuestCategory::cases());
        self::assertSame(
            QuestCategory::cases(),
            array_values(array_filter(QuestCategory::cases(), static fn (QuestCategory $category): bool => \in_array($category, array_map(static fn (QuestTemplate $template): QuestCategory => $template->category, $templates), true))),
        );
    }

    public function testEveryCategoryOffersEveryLength(): void
    {
        foreach (QuestCategory::cases() as $category) {
            foreach (QuestLength::cases() as $length) {
                $matching = array_filter(QuestCatalog::all(), static fn (QuestTemplate $template): bool => $template->category === $category && $template->length === $length);
                self::assertNotEmpty($matching, \sprintf('%s has no %s quest.', $category->value, $length->value));
            }
        }
    }

    public function testKeysAndTitlesAreUnique(): void
    {
        $templates = QuestCatalog::all();

        self::assertCount(\count($templates), array_unique(array_map(static fn (QuestTemplate $template): string => $template->key, $templates)));
        self::assertCount(\count($templates), array_unique(array_map(static fn (QuestTemplate $template): string => $template->title, $templates)));
    }

    public function testTitlesAndDescriptionsNameNoRealBrandsOrPeople(): void
    {
        foreach (QuestCatalog::all() as $template) {
            self::assertNotSame('', trim($template->title));
            self::assertNotSame('', trim($template->description));
            foreach (self::REAL_BRANDS_AND_PEOPLE as $name) {
                self::assertStringNotContainsString($name, mb_strtolower($template->title.' '.$template->description), $template->key);
            }
        }
    }

    public function testLeavesOutUsedTemplates(): void
    {
        $long = QuestCatalog::ofLength(QuestLength::Long);

        self::assertEquals(\array_slice($long, 1), QuestCatalog::ofLengthWithout(QuestLength::Long, [$long[0]->key]));
    }

    public function testEveryLengthLeavesAChoiceForTheWholeBoard(): void
    {
        foreach (QuestLength::cases() as $length) {
            self::assertGreaterThanOrEqual(3, \count(QuestCatalog::ofLength($length)));
        }
    }

    public function testFiltersTemplatesByLength(): void
    {
        foreach (QuestLength::cases() as $length) {
            $templates = QuestCatalog::ofLength($length);
            self::assertNotEmpty($templates);
            self::assertSame([$length], array_values(array_unique(array_map(static fn (QuestTemplate $template): QuestLength => $template->length, $templates), \SORT_REGULAR)));
        }
    }
}
