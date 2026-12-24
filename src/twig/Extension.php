<?php

namespace urgesta\pagelock\twig;

use Twig\Extension\AbstractExtension;

class Extension extends AbstractExtension
{
    public function getTokenParsers(): array
    {
        return [new PageLockTokenParser()];
    }
}
