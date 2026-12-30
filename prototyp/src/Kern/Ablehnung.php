<?php
declare(strict_types=1);
namespace Vits\Kern;

/** Eine Eingabe passt nicht. $rueckfrage: geht trotzdem, wenn die Person ausdrücklich zustimmt. */
final class Ablehnung extends \RuntimeException
{
    public function __construct(
        public readonly string $kennung,
        public readonly string $de,
        public readonly string $en,
        public readonly int $http = 422,
        public readonly bool $rueckfrage = false,
    ) {
        parent::__construct($de);
    }
}
