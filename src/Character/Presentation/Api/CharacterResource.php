<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Character\Application\Query\GetMyCharacter\CharacterView;
use App\Character\Presentation\Api\Output\CharacterAppearance;
use App\Character\Presentation\Api\Output\CharacterEquipment;
use App\Character\Presentation\Api\Output\CharacterExperience;
use App\Character\Presentation\Api\Output\CharacterPool;
use App\Character\Presentation\Api\Output\CharacterStatBreakdown;
use App\Character\Presentation\Api\Output\CharacterWallet;
use App\Character\Presentation\Api\Output\ItemOutput;
use App\Character\Presentation\Api\State\BuyItemProcessor;
use App\Character\Presentation\Api\State\CreateCharacterProcessor;
use App\Character\Presentation\Api\State\EquipItemProcessor;
use App\Character\Presentation\Api\State\MoveBackpackItemProcessor;
use App\Character\Presentation\Api\State\MyCharacterProvider;
use App\Character\Presentation\Api\State\TrainStatProcessor;
use App\Character\Presentation\Api\State\UnequipItemProcessor;

#[ApiResource(
    shortName: 'Character',
    operations: [
        new Post(
            uriTemplate: '/characters',
            status: 201,
            description: 'Creates the character of the authenticated player.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '409' => new OpenApiResponse('Character already exists.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: CreateCharacterInput::class,
            processor: CreateCharacterProcessor::class,
        ),
        new Get(
            uriTemplate: '/me/character',
            description: 'Returns the character of the authenticated player.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found.'),
            ]),
            security: "is_granted('ROLE_USER')",
            provider: MyCharacterProvider::class,
        ),
        new Post(
            uriTemplate: '/me/character/training',
            status: 200,
            description: 'Trains one stat of the authenticated player for 10 stamina and returns the updated character.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found.'),
                '409' => new OpenApiResponse('Not enough stamina.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: TrainStatInput::class,
            processor: TrainStatProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/shop/purchases',
            status: 200,
            description: 'Buys an item for onions. Target {"type": "backpack", "index": 0-5} puts it in that backpack place (no index: first free place), {"type": "slot", "slot": ...} wears it and sends the worn item to the first free backpack place.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character or item not found.'),
                '409' => new OpenApiResponse('Not enough onions, the backpack is full or the chosen backpack place is taken.'),
                '422' => new OpenApiResponse('Invalid body or the item does not fit the target slot.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: PurchaseInput::class,
            processor: BuyItemProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/equipment/equip',
            status: 200,
            description: 'Wears the item from the given backpack place; the item worn in its slot goes back to that same place.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found or the backpack place is empty.'),
                '409' => new OpenApiResponse('Level too low for the item.'),
                '422' => new OpenApiResponse('Invalid backpack place.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: EquipInput::class,
            processor: EquipItemProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/equipment/unequip',
            status: 200,
            description: 'Moves the item worn in a slot to the given backpack place (default: first free place); an item of the same slot waiting there is worn instead.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found.'),
                '409' => new OpenApiResponse('The slot is empty, the backpack is full or the place holds an item of another slot.'),
                '422' => new OpenApiResponse('Invalid slot or backpack place.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: UnequipInput::class,
            processor: UnequipItemProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/backpack/moves',
            status: 200,
            description: 'Moves an item between backpack places; an item in the target place swaps with it.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found or the source place is empty.'),
                '422' => new OpenApiResponse('Invalid backpack place.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: BackpackMoveInput::class,
            processor: MoveBackpackItemProcessor::class,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
)]
final class CharacterResource
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $nick,
        public int $level,
        public int $maxHp,
        public CharacterExperience $experience,
        public CharacterPool $stamina,
        public CharacterPool $fightPoints,
        public CharacterPool $questEnergy,
        public CharacterStatBreakdown $stats,
        public CharacterWallet $wallet,
        public CharacterAppearance $appearance,
        public CharacterEquipment $equipment,
        /** @var list<ItemOutput|null> */
        public array $backpack,
    ) {
    }

    public static function fromView(CharacterView $view): self
    {
        return new self(
            $view->id,
            $view->nick,
            $view->level,
            $view->maxHp,
            new CharacterExperience(...$view->experience),
            new CharacterPool(...$view->stamina),
            new CharacterPool(...$view->fightPoints),
            new CharacterPool(...$view->questEnergy),
            CharacterStatBreakdown::fromView($view->stats),
            new CharacterWallet(...$view->wallet),
            new CharacterAppearance(...$view->appearance),
            CharacterEquipment::fromViews($view->equipment),
            array_map(ItemOutput::fromNullableView(...), $view->backpack),
        );
    }
}
