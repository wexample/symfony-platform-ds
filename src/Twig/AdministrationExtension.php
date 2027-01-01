<?php

namespace Wexample\SymfonyPlatformDs\Twig;

use Twig\TwigFunction;
use Wexample\SymfonyHelpers\Twig\AbstractExtension;
use Wexample\SymfonyPlatformDs\Service\AdministrationService;

class AdministrationExtension extends AbstractExtension
{
    public function __construct(
        private readonly AdministrationService $administration,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            // Where the administration is, for an account with something to do
            // there; null for anyone else.
            new TwigFunction('administration_url', $this->administration->getUrl(...)),
        ];
    }
}
