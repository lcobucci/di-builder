<?php
declare(strict_types=1);

namespace Lcobucci\DependencyInjection\Testing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class UsesReference
{
    public function __construct(
        #[Autowire('@my_testing_stuff')]
        public TestingReference $reference,
    ) {
    }
}
