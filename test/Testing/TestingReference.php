<?php
declare(strict_types=1);

namespace Lcobucci\DependencyInjection\Testing;

use stdClass;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class TestingReference
{
    public function __construct(
        #[Autowire('@testing1')]
        public stdClass $testing1,
        #[Autowire('@testing2')]
        public stdClass $testing2,
    ) {
    }
}
