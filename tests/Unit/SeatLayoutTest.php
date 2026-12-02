<?php

use App\Models\TicketClass;
use App\Models\TicketSection;
use App\Support\SeatLayout;

function section(array $attributes): TicketSection
{
    $section = new TicketSection([
        'name' => 'Hall', 'prefix' => 'H', 'rows' => 2, 'blocks' => [3, 3],
        'numbering' => 'serpentine', 'row_labels' => 'numbers', 'first_row' => 1, 'ticket_class_id' => 1,
        ...$attributes,
    ]);
    $section->setRelation('ticketClass', new TicketClass(['price' => 1000]));

    return $section;
}

function numbersInRow(SeatLayout $layout, int $row): array
{
    return array_merge(...array_map(fn ($block) => array_column($block, 'number'), $layout->sections()[0]['rows'][$row]['blocks']));
}

test('serpentine numbering goes back and forth like the printed seat map', function () {
    $layout = new SeatLayout(collect([section(['rows' => 3])]));

    expect(numbersInRow($layout, 0))->toBe([1, 2, 3, 4, 5, 6])
        ->and(numbersInRow($layout, 1))->toBe([12, 11, 10, 9, 8, 7])
        ->and(numbersInRow($layout, 2))->toBe([13, 14, 15, 16, 17, 18])
        ->and($layout->seats()->keys()->take(3)->all())->toBe(['H-1', 'H-2', 'H-3']);
});

test('continuous numbering runs left to right on every row', function () {
    $layout = new SeatLayout(collect([section(['numbering' => 'continuous'])]));

    expect(numbersInRow($layout, 1))->toBe([7, 8, 9, 10, 11, 12]);
});

test('per-row numbering restarts each row and puts the row in the code', function () {
    $layout = new SeatLayout(collect([section(['numbering' => 'per_row', 'row_labels' => 'letters', 'first_row' => 8])]));

    expect(numbersInRow($layout, 1))->toBe([1, 2, 3, 4, 5, 6])
        ->and($layout->seats()->keys()->first())->toBe('H-H-1')
        ->and($layout->seats()->keys()->last())->toBe('H-J-6');
});

test('row letters skip I and O and continue with double letters', function () {
    expect(SeatLayout::rowLabel(8, 'letters'))->toBe('H')
        ->and(SeatLayout::rowLabel(9, 'letters'))->toBe('J')
        ->and(SeatLayout::rowLabel(24, 'letters'))->toBe('Z')
        ->and(SeatLayout::rowLabel(25, 'letters'))->toBe('AA')
        ->and(SeatLayout::rowLabel(3, 'numbers'))->toBe('03');
});

test('blocked seats stay on the map but are not for sale, hidden seats leave a gap', function () {
    $layout = new SeatLayout(collect([section([])]), blocked: ['H-2'], hidden: ['H-3']);

    expect($layout->seats())->toHaveCount(10)
        ->and($layout->allSeats()->get('H-2')['state'])->toBe('blocked')
        ->and($layout->allSeats()->get('H-3')['state'])->toBe('hidden')
        ->and($layout->existingCodes())->toContain('H-2')->not->toContain('H-3');
});

test('two sections with the same prefix are reported as duplicate codes', function () {
    $layout = new SeatLayout(collect([section([]), section([])]));

    expect($layout->duplicateCodes())->toHaveCount(12);
});
