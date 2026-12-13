<?php

declare(strict_types=1);

namespace App\Quest\Infrastructure\Persistence\Doctrine\Schema;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;

#[AsDoctrineListener(event: ToolEvents::postGenerateSchema)]
final class QuestBoardOwnerForeignKey
{
    public const NAME = 'fk_quest_boards_character_id';

    public function postGenerateSchema(GenerateSchemaEventArgs $args): void
    {
        $schema = $args->getSchema();

        if (!$schema->hasTable('quest_boards') || !$schema->hasTable('characters')) {
            return;
        }

        $foreignKey = ForeignKeyConstraint::editor()
            ->setUnquotedName(self::NAME)
            ->setUnquotedReferencingColumnNames('id')
            ->setUnquotedReferencedTableName('characters')
            ->setUnquotedReferencedColumnNames('id')
            ->setOnDeleteAction(ReferentialAction::CASCADE)
            ->create();

        $args->setSchema(
            $schema->edit()
                ->modifyTableByUnquotedName('quest_boards', static function (TableEditor $table) use ($foreignKey): void {
                    $table->addForeignKeyConstraint($foreignKey);
                })
                ->create(),
        );
    }
}
