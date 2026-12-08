<?php

use Src\Reconciliation\Domain\Services\TitleMatcher;

/*
| Data reconciliation (#61): the store and the legacy system share no codes, so a
| legacy item is paired with a store product by its title. The legacy descriptions
| below are the real ones from heredado/inventario.json.
*/

it('pairs a store title with its legacy description', function (string $storeName, string $legacyDescription) {
    expect((new TitleMatcher)->matches($storeName, $legacyDescription))->toBeTrue();
})->with([
    'binding suffix' => ['Cien años de soledad', 'CIEN ANOS SOLEDAD T/BLDA'],
    'author after a dash' => ['Mamita Yunai', 'MAMITA YUNAI - FALLAS'],
    'article and hard cover' => ['El principito', 'PRINCIPITO T/DURA'],
    'abbreviated word' => ['Breve historia del tiempo', 'BREVE HIST. DEL TIEMPO'],
    'abbreviation and author' => ['Arquitectura limpia', 'ARQ. LIMPIA R.MARTIN'],
    'author without a dash' => ['Pedro Páramo', 'PEDRO PARAMO J.RULFO'],
    'subtitle with a colon' => ['Sapiens: de animales a dioses', 'SAPIENS ANIMALES A DIOSES'],
    'accents' => ['El programador pragmático', 'PROGRAMADOR PRAGMATICO'],
]);

it('does not pair different books', function (string $storeName, string $legacyDescription) {
    expect((new TitleMatcher)->matches($storeName, $legacyDescription))->toBeFalse();
})->with([
    'unrelated titles' => ['Cenizas', 'COSMOS - SAGAN'],
    'one word missing' => ['Breve historia del tiempo', 'BREVE HIST. - HAWKING'],
    'abbreviation too short' => ['Rayuela', 'R. CORTAZAR'],
    'the author is not the title' => ['Sagan', 'COSMOS - SAGAN'],
]);

it('never pairs an empty title', function () {
    expect((new TitleMatcher)->matches('El', 'EL ALEPH - BORGES'))->toBeFalse();
});
